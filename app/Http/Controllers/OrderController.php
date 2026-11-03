<?php

namespace App\Http\Controllers;

use App\Http\Controllers\AffiliateController;
use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Cart;
use App\Models\Address;
use App\Models\Product;
use App\Models\SellerProduct;
use App\Models\OrderDetail;
use App\Models\CouponUsage;
use App\Models\Coupon;
use App\Models\User;
use App\Models\CombinedOrder;
use App\Models\SmsTemplate;
use Auth;
use Mail;
use App\Mail\InvoiceEmailManager;
use App\Models\OrderSellerQueue;
use App\Models\OrdersExport;
use App\Models\OutOfStockRequest;
use App\Models\Shop;
use App\Utility\NotificationUtility;
use CoreComponentRepository;
use App\Utility\SmsUtility;
use Illuminate\Support\Facades\Route;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Notification;
use App\Notifications\OrderNotification;
use App\Utility\EmailUtility;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;

class OrderController extends Controller
{

    public function __construct()
    {
        // Staff Permission Check
        $this->middleware(['permission:view_all_orders|view_inhouse_orders|view_seller_orders|view_pickup_point_orders|view_all_offline_payment_orders'])->only('all_orders');
        $this->middleware(['permission:view_order_details'])->only('show');
        $this->middleware(['permission:delete_order'])->only('destroy', 'bulk_order_delete');
    }

    // All Orders
    public function all_orders(Request $request)
    {
        CoreComponentRepository::instantiateShopRepository();

        $date = $request->date;
        $sort_search = null;
        $delivery_status = null;
        $payment_status = '';
        $order_type = '';

        $orders = Order::orderBy('id', 'desc');
        $admin_user_id = get_admin()->id;

        if (Route::currentRouteName() == 'inhouse_orders.index' && Auth::user()->can('view_inhouse_orders')) {
            $orders = $orders->where('orders.seller_id', '=', $admin_user_id);
        } elseif (Route::currentRouteName() == 'seller_orders.index' && Auth::user()->can('view_seller_orders')) {
            $orders = $orders->where('orders.seller_id', '!=', $admin_user_id);
        } elseif (Route::currentRouteName() == 'pick_up_point.index' && Auth::user()->can('view_pickup_point_orders')) {
            if (get_setting('vendor_system_activation') != 1) {
                $orders = $orders->where('orders.seller_id', '=', $admin_user_id);
            }
            $orders->where('shipping_type', 'pickup_point')->orderBy('code', 'desc');
            if (
                Auth::user()->user_type == 'staff' &&
                Auth::user()->staff->pick_up_point != null
            ) {
                $orders->where('shipping_type', 'pickup_point')
                    ->where('pickup_point_id', Auth::user()->staff->pick_up_point->id);
            }
        } elseif (Route::currentRouteName() == 'all_orders.index' && Auth::user()->can('view_all_orders')) {
            if (get_setting('vendor_system_activation') != 1) {
                $orders = $orders->where('orders.seller_id', '=', $admin_user_id);
            }
        } elseif (Route::currentRouteName() == 'offline_payment_orders.index' && Auth::user()->can('view_all_offline_payment_orders')) {
            $orders = $orders->where('orders.manual_payment', 1);
            if ($request->order_type != null) {
                $order_type = $request->order_type;
                $orders = $order_type == 'inhouse_orders' ?
                    $orders->where('orders.seller_id', '=', $admin_user_id) :
                    $orders->where('orders.seller_id', '!=', $admin_user_id);
            }
        } elseif (Route::currentRouteName() == 'unpaid_orders.index' && Auth::user()->can('view_all_unpaid_orders')) {
            $orders = $orders->where('orders.payment_status', 'unpaid');
        } else {
            abort(403);
        }
        
               // show only customers order
           $orders = $orders->where('order_from','web');

        if ($request->search) {
            $sort_search = $request->search;
            $orders = $orders->where('code', 'like', '%' . $sort_search . '%');
        }
        if ($request->payment_status != null) {
            $orders = $orders->where('payment_status', $request->payment_status);
            $payment_status = $request->payment_status;
        }
        if ($request->delivery_status != null) {
            $orders = $orders->where('delivery_status', $request->delivery_status);
            $delivery_status = $request->delivery_status;
        }
        if ($date != null) {
            $orders = $orders->where('created_at', '>=', date('Y-m-d', strtotime(explode(" to ", $date)[0])) . '  00:00:00')
                ->where('created_at', '<=', date('Y-m-d', strtotime(explode(" to ", $date)[1])) . '  23:59:59');
        }
        $orders = $orders->paginate(15);
        $unpaid_order_payment_notification = get_notification_type('complete_unpaid_order_payment', 'type');
        return view('backend.sales.index', compact('orders', 'sort_search', 'order_type', 'payment_status', 'delivery_status', 'date', 'unpaid_order_payment_notification'));
    }

    public function show($id)
    {
        $order = Order::findOrFail(decrypt($id));

        $order_shipping_address = json_decode($order->shipping_address);

        return view('backend.sales.show', compact('order'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    
    
    public function store(Request $request)
    {
        DB::beginTransaction();
    
        try {
            // Get active cart items
            $carts = Cart::where('user_id', Auth::id())
                ->active()
                ->get();
    
            if ($carts->isEmpty()) {
                DB::rollBack();
                flash('Cart is empty')->warning();
                return back();
            }
    
            // Get delivery address
            $address = Address::find($carts->first()->address_id);
    
            if (!$address) {
                DB::rollBack();
                flash('Address not found')->warning();
                return back();
            }
    
            // Get customer delivery location
            if (
                session()->has('user_latitude') &&
                session()->has('user_longitude')
            ) {
                $lat = session('user_latitude');
                $lng = session('user_longitude');
            } else {
                DB::rollBack();
                flash('Please select your delivery location')->warning();
                return back();
            }
    
            // Find verified shops within 20 km
            $nearbySellers = Shop::selectRaw("
                shops.*,
                (
                    6371 * acos(
                        LEAST(1, GREATEST(-1,
                            cos(radians(?)) *
                            cos(radians(latitude)) *
                            cos(radians(longitude) - radians(?)) +
                            sin(radians(?)) *
                            sin(radians(latitude))
                        ))
                    )
                ) AS distance
            ", [$lat, $lng, $lat])
                ->where('registration_approval', 1)
                ->where('verification_status', 1)
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->having('distance', '<=', 20)
                ->orderBy('distance', 'asc')
                ->get();
    
           
                 $validSellers = [];
                $invalidSellers = [];
                
                foreach ($nearbySellers as $seller) {
                
                    $hasAllStock = true;
                
                    foreach ($carts as $cartItem) {
                
                        $sellerProduct = SellerProduct::where(
                            'product_id',
                            $cartItem->product_id
                        )
                            ->where('seller_id', $seller->user_id)
                            ->first();
                
                        if (
                            !$sellerProduct ||
                            $sellerProduct->stock < $cartItem->quantity
                        ) {
                            $hasAllStock = false;
                            break;
                        }
                    }
                
                    if ($hasAllStock) {
                        $validSellers[] = $seller->user_id;
                    } else {
                        $invalidSellers[] = $seller->user_id;
                    }
                }
    
            // If no nearby seller then assign the entire order to admin.
    
            $adminFallback = empty($validSellers);
    
            if ($adminFallback) {
                $validSellers = [get_admin()->id];
    
                // Save unavailable product requests for tracking
                $invalidSellers = array_slice(
                    array_values(array_unique($invalidSellers)),
                    0,
                    3
                );
    
                foreach ($carts as $cartItem) {
                    OutOfStockRequest::create([
                        'user_id'    => Auth::id(),
                        'product_id' => $cartItem->product_id,
                        'quantity'   => $cartItem->quantity,
                        'lat'        => round((float) $lat, 4),
                        'lng'        => round((float) $lng, 4),
                        'seller_ids' => $invalidSellers,
                    ]);
                }
            } else {
                // Retain existing maximum of 3 seller queue entries
                $validSellers = array_slice($validSellers, 0, 3);
            }
    
            // Create combined order
            $combined_order = new CombinedOrder();
            $combined_order->user_id = Auth::id();
    
            $combined_order->shipping_address = json_encode([
                'name'        => Auth::user()->name,
                'email'       => Auth::user()->email,
                'address'     => $address->address,
                'city'        => $address->city->name ?? '',
                'state'       => $address->state->name ?? '',
                'country'     => $address->country->name ?? '',
                'postal_code' => $address->postal_code,
                'phone'       => $address->phone,
                'lat'         => $lat,
                'lng'         => $lng,
            ]);
    
            $combined_order->grand_total = 0;
            $combined_order->save();
    
            // Create order
            $order = new Order();
            $order->combined_order_id = $combined_order->id;
            $order->user_id = Auth::id();
            $order->seller_id = null;
            $order->status = 'pending_acceptance';
            $order->shipping_address = $combined_order->shipping_address;
            $order->payment_type = $request->payment_option;
            $order->delivery_viewed = 0;
            $order->payment_status_viewed = 0;
            $order->code = date('Ymd-His') . rand(10, 99);
            $order->date = time();
            $order->save();
    
            // Create seller priority queue
            foreach ($validSellers as $index => $sellerId) {
                OrderSellerQueue::create([
                    'order_id'  => $order->id,
                    'seller_id' => $sellerId,
                    'priority'  => $index + 1,
                    'status'    => 'pending',
                  'assigned_at' => $index == 0 ? now() : null,
                ]);
            }
    
            // Assign first seller in priority queue
            // If no eligible seller exists, this will be admin.
            $firstSeller = OrderSellerQueue::where(
                'order_id',
                $order->id
            )
                ->orderBy('priority')
                ->first();
    
            if ($firstSeller) {
                $order->seller_id = $firstSeller->seller_id;
                $order->save();
            }
            
            $total = 0;
    
            foreach ($carts as $cartItem) {
                $product = Product::find($cartItem->product_id);
    
                if (!$product) {
                    throw new \RuntimeException(
                        'Product not found: ' . $cartItem->product_id
                    );
                }
    
                $price = cart_product_price(
                    $cartItem,
                    $product,
                    false,
                    false
                ) * $cartItem->quantity;
    
                $orderDetail = new OrderDetail();
                $orderDetail->order_id = $order->id;
                $orderDetail->seller_id = $order->seller_id;
                $orderDetail->product_id = $product->id;
                $orderDetail->quantity = $cartItem->quantity;
                $orderDetail->price = $price;
                $orderDetail->save();
    
                $total += $price;
            }
    
            $order->grand_total = $total;
            $order->save();
    
            $combined_order->grand_total = $total;
            $combined_order->save();
    
            $request->session()->put(
                'combined_order_id',
                $combined_order->id
            );
    
            Cart::where('user_id', Auth::id())->active()->delete();
    
            DB::commit();
    
            flash('Order placed successfully')->success();
    
            return redirect()->route('order_confirmed');
    
        } catch (\Throwable $e) {
            DB::rollBack();
    
            \Log::error('Order placement failed', [
                'user_id' => Auth::id(),
                'error'   => $e->getMessage(),
            ]);
    
            flash('Unable to place order. Please try again.')->error();
    
            return back();
        }
    }


    /**
     * Display the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */


    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $result = $this->single_order_delete($id);
        if ($result) {
            flash(translate('Order has been deleted successfully'))->success();
        } else {
            flash(translate('Something went wrong'))->error();
        }
        return back();
    }

    public function single_order_delete($id)
    {
        $order = Order::findOrFail($id);
        if ($order != null) {
            $order->commissionHistory()->delete();
            foreach ($order->orderDetails as $key => $orderDetail) {
                try {
                    product_restock($orderDetail);
                } catch (\Exception $e) {
                }

                $orderDetail->delete();
            }
            $order->delete();
            return 1;
        } else {
            return 0;
        }
    }

    public function bulk_order_delete(Request $request)
    {
        if ($request->id) {
            foreach ($request->id as $order_id) {
                $this->single_order_delete($order_id);
            }
        }

        return 1;
    }

    public function order_details(Request $request)
    {
        $order = Order::findOrFail($request->order_id);
        $order->save();
        return view('seller.order_details_seller', compact('order'));
    }

    public function update_delivery_status(Request $request)
    {
        $order = Order::findOrFail($request->order_id);
        $order->delivery_viewed = '0';
        $order->delivery_status = $request->status;
        $order->save();

        if ($request->status == 'delivered') {
            $order->delivered_date = date("Y-m-d H:i:s");
            $order->save();
        }

        if ($request->status == 'cancelled' && $order->payment_type == 'wallet') {
            $user = User::where('id', $order->user_id)->first();
            $user->balance += $order->grand_total;
            $user->save();
        }

        // If the order is cancelled and the seller commission is calculated, deduct seller earning
        if ($request->status == 'cancelled' && $order->user->user_type == 'seller' && $order->payment_status == 'paid' && $order->commission_calculated == 1) {
            $sellerEarning = $order->commissionHistory->seller_earning;
            $shop = $order->shop;
            $shop->admin_to_pay -= $sellerEarning;
            $shop->save();
        }

        if (Auth::user()->user_type == 'seller') {
            foreach ($order->orderDetails->where('seller_id', Auth::user()->id) as $key => $orderDetail) {
                $orderDetail->delivery_status = $request->status;
                $orderDetail->save();

                if ($request->status == 'cancelled') {
                    product_restock($orderDetail);
                }
            }
        } else {
            foreach ($order->orderDetails as $key => $orderDetail) {

                $orderDetail->delivery_status = $request->status;
                $orderDetail->save();

                if ($request->status == 'cancelled') {
                    product_restock($orderDetail);
                }
            }
        }
        // Delivery Status change email notification to Admin, seller, Customer
        EmailUtility::order_email($order, $request->status);

        //Send web Notifications to user
        NotificationUtility::sendNotification($order, $request->status);

        return 1;
    }

    public function update_tracking_code(Request $request)
    {
        $order = Order::findOrFail($request->order_id);
        $order->tracking_code = $request->tracking_code;
        $order->save();

        return 1;
    }

    public function update_payment_status(Request $request)
    {
        $order = Order::findOrFail($request->order_id);
        $order->payment_status_viewed = '0';
        $order->save();

        if (Auth::user()->user_type == 'seller') {
            foreach ($order->orderDetails->where('seller_id', Auth::user()->id) as $key => $orderDetail) {
                $orderDetail->payment_status = $request->status;
                $orderDetail->save();
            }
        } else {
            foreach ($order->orderDetails as $key => $orderDetail) {
                $orderDetail->payment_status = $request->status;
                $orderDetail->save();
            }
        }

        $status = 'paid';
        foreach ($order->orderDetails as $key => $orderDetail) {
            if ($orderDetail->payment_status != 'paid') {
                $status = 'unpaid';
            }
        }
        $order->payment_status = $status;
        $order->save();


        if (
            $order->payment_status == 'paid' &&
            $order->commission_calculated == 0
        ) {
            calculateCommissionAffilationClubPoint($order);
        }

        // Payment Status change email notification to Admin, seller, Customer
        if ($request->status == 'paid') {
            EmailUtility::order_email($order, $request->status);
        }

        //Sends Web Notifications to Admin, seller, Customer
        NotificationUtility::sendNotification($order, $request->status);

        //Sends Firebase Notifications to Admin, seller, Customer
        if (get_setting('google_firebase') == 1 && $order->user->device_token != null) {
            $request->device_token = $order->user->device_token;
            $request->title = "Order updated !";
            $status = str_replace("_", "", $order->payment_status);
            $request->text = " Your order {$order->code} has been {$status}";

            $request->type = "order";
            $request->id = $order->id;
            $request->user_id = $order->user->id;

            NotificationUtility::sendFirebaseNotification($request);
        }


        if (addon_is_activated('otp_system') && SmsTemplate::where('identifier', 'payment_status_change')->first()->status == 1) {
            try {
                SmsUtility::payment_status_change(json_decode($order->shipping_address)->phone, $order);
            } catch (\Exception $e) {
            }
        }
        return 1;
    }

    public function assign_delivery_boy(Request $request)
    {
        if (addon_is_activated('delivery_boy')) {

            $order = Order::findOrFail($request->order_id);
            $order->assign_delivery_boy = $request->delivery_boy;
            $order->delivery_history_date = date("Y-m-d H:i:s");
            $order->save();

            $delivery_history = \App\Models\DeliveryHistory::where('order_id', $order->id)
                ->where('delivery_status', $order->delivery_status)
                ->first();

            if (empty($delivery_history)) {
                $delivery_history = new \App\Models\DeliveryHistory;

                $delivery_history->order_id = $order->id;
                $delivery_history->delivery_status = $order->delivery_status;
                $delivery_history->payment_type = $order->payment_type;
            }
            $delivery_history->delivery_boy_id = $request->delivery_boy;

            $delivery_history->save();

            if (env('MAIL_USERNAME') != null && get_setting('delivery_boy_mail_notification') == '1') {
                $array['view'] = 'emails.invoice';
                $array['subject'] = translate('You are assigned to delivery an order. Order code') . ' - ' . $order->code;
                $array['from'] = env('MAIL_FROM_ADDRESS');
                $array['order'] = $order;

                try {
                    Mail::to($order->delivery_boy->email)->queue(new InvoiceEmailManager($array));
                } catch (\Exception $e) {
                }
            }

            if (addon_is_activated('otp_system') && SmsTemplate::where('identifier', 'assign_delivery_boy')->first()->status == 1) {
                try {
                    SmsUtility::assign_delivery_boy($order->delivery_boy->phone, $order->code);
                } catch (\Exception $e) {
                }
            }
        }

        return 1;
    }

    public function orderBulkExport(Request $request)
    {
        if ($request->id) {
            return Excel::download(new OrdersExport($request->id), 'orders.xlsx');
        }
        return back();
    }

    public function unpaid_order_payment_notification_send(Request $request)
    {
        if ($request->order_ids != null) {
            $notificationType = get_notification_type('complete_unpaid_order_payment', 'type');
            foreach (explode(",", $request->order_ids) as $order_id) {
                $order = Order::where('id', $order_id)->first();
                $user = $order->user;
                if ($notificationType->status == 1 && $order->payment_status == 'unpaid') {
                    $order_notification['order_id']     = $order->id;
                    $order_notification['order_code']   = $order->code;
                    $order_notification['user_id']      = $order->user_id;
                    $order_notification['seller_id']    = $order->seller_id;
                    $order_notification['status']       = $order->payment_status;
                    $order_notification['notification_type_id'] = $notificationType->id;
                    Notification::send($user, new OrderNotification($order_notification));
                }
            }
            flash(translate('Notification Sent Successfully.'))->success();
        } else {
            flash(translate('Something went wrong!.'))->warning();
        }
        return back();
    }
}
