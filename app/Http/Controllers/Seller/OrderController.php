<?php

namespace App\Http\Controllers\Seller;

use App\Models\Order;
use App\Models\OrderSellerQueue;
use App\Models\OrdersExport;
use App\Models\ProductStock;
use App\Models\SellerProduct;
use App\Models\User;
use App\Utility\EmailUtility;
use App\Utility\NotificationUtility;
use Auth;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource to seller.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $payment_status = null;
        $delivery_status = null;
        $sort_search = null;
        $orders = DB::table('orders')
            ->orderBy('id', 'desc')
            ->where('seller_id', Auth::user()->id)
            ->select('orders.id')
            ->distinct();

        if ($request->payment_status != null) {
            $orders = $orders->where('payment_status', $request->payment_status);
            $payment_status = $request->payment_status;
        }
        if ($request->delivery_status != null) {
            $orders = $orders->where('delivery_status', $request->delivery_status);
            $delivery_status = $request->delivery_status;
        }
        if ($request->has('search')) {
            $sort_search = $request->search;
            $orders = $orders->where('code', 'like', '%' . $sort_search . '%');
        }

        $orders = $orders->paginate(15);

        foreach ($orders as $key => $value) {
            $order = Order::find($value->id);
            $order->viewed = 1;
            $order->save();
        }

        return view('seller.orders.index', compact('orders', 'payment_status', 'delivery_status', 'sort_search'));
    }

    public function show($id)
    {
        $order = Order::findOrFail(decrypt($id));
        $order_shipping_address = json_decode($order->shipping_address);
        $delivery_boys = User::where('city', $order_shipping_address->city)
            ->where('user_type', 'delivery_boy')
            ->get();

        $order->viewed = 1;
        $order->save();
        return view('seller.orders.show', compact('order', 'delivery_boys'));
    }


    // Update Delivery Status
    public function update_delivery_status(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'status' => 'required|in:pending,confirmed,picked_up,on_the_way,delivered,cancelled'
        ]);

        $authUser = Auth::user();


        try {

            DB::transaction(function () use ($request, $authUser) {

                $order = Order::where('id', $request->order_id)
                    ->where('seller_id', $authUser->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $orderDetails = $order->orderDetails()
                    ->where('seller_id', $authUser->id)
                    ->lockForUpdate()
                    ->get();

                // Deduct stock only when delivered
                // if ($request->status == 'delivered') {

                //     foreach ($orderDetails as $detail) {

                //         // Prevent duplicate stock deduction
                //         if ($detail->delivery_status == 'delivered') {
                //             continue;
                //         }

                //         $sellerProduct = SellerProduct::where('product_id', $detail->product_id)
                //             ->where('seller_id', $authUser->id)
                //             ->lockForUpdate()
                //             ->first();

                //         if (!$sellerProduct) {
                //             throw new \Exception(
                //                 "Seller product not found: " . $detail->product_id
                //             );
                //         }

                //         $sellerProduct->decrement('stock', $detail->quantity);
                //     }
                // }

                $order->delivery_viewed = '0';
                $order->delivery_status = $request->status;

                if ($request->status == 'delivered') {
                    $order->delivered_date = now();
                }

                $order->save();

                foreach ($orderDetails as $detail) {

                    $detail->delivery_status = $request->status;
                    $detail->save();

                    if ($request->status == 'cancelled') {
                        product_restock($detail);
                    }
                }
            });

            $order = Order::findOrFail($request->order_id);

            EmailUtility::order_email($order, $request->status);

            NotificationUtility::sendNotification($order, $request->status);

            return 1;
        } catch (\Throwable $e) {

            \Log::error('Delivery Status Update Error', [
                'order_id' => $request->order_id,
                'error' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to update delivery status.'
            ], 500);
        }
    }

    public function uploadPayment(Request $request)
    {
        $request->validate([
            'order_id'       => 'required|exists:orders,id',
            'payment_method' => 'required|string|max:50',
            'payment_proof'  => 'required_unless:payment_method,cash|nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'payment_proof.required_unless' => 'Please upload payment proof.',
            'payment_proof.image'    => 'Only image files are allowed.',
            'payment_proof.mimes'    => 'Only JPG, JPEG, PNG and WEBP images are allowed.',
            'payment_proof.max'      => 'Image size must not exceed 2MB.',
        ]);

        $orderId = $request->order_id;

        $order = DB::table('orders')
            ->where('id', $orderId)
            ->where('seller_id', auth()->id())
            ->first();

        if (!$order) {
            return back()->with('error', 'Order not found or unauthorized access.');
        }

        // Upload image with random filename if provided
        $filename = null;
        if ($request->hasFile('payment_proof')) {
            $file = $request->file('payment_proof');
            $filename = Str::random(40) . '.' . $file->extension();
            $file->move(public_path('uploads/payment_proof'), $filename);
        }

        // Payment submitted for admin approval
        DB::table('orders')
            ->where('id', $orderId)
            ->where('seller_id', auth()->id())
            ->update([
                'payment_type'   => $request->payment_method,
                'payment_proof'  => $filename,
                'payment_status' => 'paid',
                'updated_at'     => now()
            ]);

        DB::table('order_details')
            ->where('order_id', $orderId)
            ->where('seller_id', auth()->id())
            ->update([
                'payment_status' => 'paid',
                'updated_at'     => now()
            ]);

        flash(translate('Payment proof uploaded successfully.'))->success();

        return redirect()->route('seller.orders.show', encrypt($orderId));
    }


    public function update_payment_status(Request $request)
    {
        $request->validate([
            'order_id' => 'required|integer',
            'status' => 'required|in:paid,unpaid',
        ]);

        // Verify order ownership
        $order = Order::where('id', $request->order_id)
            ->where('seller_id', Auth::id())
            ->firstOrFail();

        $order->payment_status_viewed = '0';
        $order->save();

        // Update only authenticated seller's order details
        foreach ($order->orderDetails()->where('seller_id', Auth::id())->get() as $orderDetail) {
            $orderDetail->payment_status = $request->status;
            $orderDetail->save();
        }

        // Recalculate overall payment status
        $status = 'paid';

        foreach ($order->orderDetails as $orderDetail) {
            if ($orderDetail->payment_status != 'paid') {
                $status = 'unpaid';
                break;
            }
        }

        $order->payment_status = $status;
        $order->save();

        // Payment notification
        if ($request->status == 'paid') {
            EmailUtility::order_email($order, $request->status);
        }

        NotificationUtility::sendNotification($order, $request->status);

        return 1;
    }


    public function orderBulkExport(Request $request)
    {
        if ($request->id) {
            return Excel::download(new OrdersExport($request->id), 'orders.xlsx');
        }
        return back();
    }

    public function rejectOrder(Request $request)
    {
        DB::beginTransaction();

        try {

            $order = Order::lockForUpdate()->findOrFail($request->order_id);

            if ($order->seller_id != Auth::id()) {
                DB::rollBack();
                return back();
            }

            OrderSellerQueue::where('order_id', $order->id)
                ->where('seller_id', Auth::id())
                ->update(['status' => 'rejected']);

            $nextSeller = OrderSellerQueue::where('order_id', $order->id)
                ->where('status', 'pending')
                ->orderBy('priority')
                ->first();

            if ($nextSeller) {
                $order->seller_id = $nextSeller->seller_id;
                $order->status = 'pending_acceptance';
                $order->save();


                $nextSeller->assigned_at = now();
                $nextSeller->save();

                $order->orderDetails()->update([
                    'seller_id' => $nextSeller->seller_id
                ]);
            } else {
                $order->status = 'failed';
                $order->seller_id = null;
                $order->save();
            }

            DB::commit();

            return back()->with('success', 'Order rejected successfully');
        } catch (\Exception $e) {
            DB::rollBack();

            \Log::error('Reject Order Error: ' . $e->getMessage());

            return back()->with('error', 'Something went wrong');
        }
    }

    public function acceptOrder(Request $request)
    {
        $request->validate([
            'order_id' => 'required|integer|exists:orders,id',
        ]);

        $sellerId = Auth::id();

        try {

            $result = DB::transaction(function () use ($request, $sellerId) {

                $order = Order::where('id', $request->order_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $order->seller_id !== (int) $sellerId) {
                    throw new \Exception('You are not authorized to accept this order.');
                }

                // Prevent accepting an already processed order
                if ($order->status !== 'pending_acceptance') {
                    throw new \Exception('This order is no longer available for acceptance.');
                }

                $orderDetails = $order->orderDetails()
                    ->where('seller_id', $sellerId)
                    ->lockForUpdate()
                    ->get();

                if ($orderDetails->isEmpty()) {
                    throw new \Exception('No order products found.');
                }

                $requiredProducts = $orderDetails
                    ->groupBy('product_id')
                    ->map(function ($items) {
                        return $items->sum('quantity');
                    });

                $sellerProducts = [];

                foreach ($requiredProducts as $productId => $quantity) {

                    $sellerProduct = SellerProduct::where('product_id', $productId)
                        ->where('seller_id', $sellerId)
                        ->lockForUpdate()
                        ->first();

                    if (!$sellerProduct || $sellerProduct->stock < $quantity) {
                        OrderSellerQueue::where('order_id', $order->id)
                            ->where('seller_id', $sellerId)
                            ->where('status', 'pending')
                            ->update(['status' => 'rejected']);

                        // Find next eligible seller
                        $nextQueues = OrderSellerQueue::where('order_id', $order->id)
                            ->where('status', 'pending')
                            ->orderBy('priority')
                            ->lockForUpdate()
                            ->get();

                        $nextSellerId = null;

                        foreach ($nextQueues as $queue) {

                            $hasAllStock = true;

                            foreach ($requiredProducts as $nextProductId => $requiredQty) {

                                $nextProduct = SellerProduct::where('product_id', $nextProductId)
                                    ->where('seller_id', $queue->seller_id)
                                    ->lockForUpdate()
                                    ->first();

                                if (!$nextProduct || $nextProduct->stock < $requiredQty) {
                                    $hasAllStock = false;
                                    break;
                                }
                            }

                            if ($hasAllStock) {
                                $nextSellerId = $queue->seller_id;
                                break;
                            }

                            // Skip seller who cannot fulfill all products
                            $queue->status = 'skipped';
                            $queue->save();
                        }

                        if ($nextSellerId) {

                            $order->seller_id = $nextSellerId;
                            $order->status = 'pending_acceptance';
                            $order->save();

                            OrderSellerQueue::where('order_id', $order->id)
                                ->where('seller_id', $nextSellerId)
                                ->update(['assigned_at' => now()]);

                            // Update order detail ownership
                            $order->orderDetails()->update([
                                'seller_id' => $nextSellerId
                            ]);

                            return 'reassigned';
                        }

                        // No seller has sufficient stock
                        $order->seller_id = null;
                        $order->status = 'failed';
                        $order->save();

                        return 'failed';
                    }

                    $sellerProducts[$productId] = $sellerProduct;
                }

                foreach ($requiredProducts as $productId => $quantity) {
                    $sellerProducts[$productId]->decrement('stock', $quantity);
                }

                $order->status = 'confirmed';
                $order->save();

                OrderSellerQueue::where('order_id', $order->id)
                    ->where('seller_id', $sellerId)
                    ->update(['status' => 'accepted']);

                OrderSellerQueue::where('order_id', $order->id)
                    ->where('seller_id', '!=', $sellerId)
                    ->where('status', 'pending')
                    ->update(['status' => 'skipped']);

                return 'accepted';
            });

            if ($result === 'accepted') {
                flash('Order accepted successfully.')->success();
            } elseif ($result === 'reassigned') {
                flash('Insufficient stock. Order assigned to the next eligible seller.')->warning();
            } else {
                flash('Insufficient stock. No eligible seller found. Order marked as failed.')->error();
            }

            return back();
        } catch (\Throwable $e) {

            \Log::error('Accept Order Error', [
                'order_id' => $request->order_id,
                'seller_id' => $sellerId,
                'error' => $e->getMessage(),
            ]);

            flash('Unable to accept order. Please try again.')->error();

            return back();
        }
    }


    public function getOrderProducts($id)
    {

        // check if the order belongs to the authenticated seller
        $order = Order::where('id', $id)
            ->where('seller_id', Auth::id())
            ->firstOrFail();

        if (!$order) {
            flash(translate('You are not authorized to view this order.'))->error();
            return back();
        }

        $order = Order::findOrFail($id);

        $html = '';

        foreach ($order->orderDetails->where('seller_id', Auth::id())->where('delivery_status', 'pending') as $detail) {

            $html .= '
        <div class="card mb-2 shadow-sm border-0">
            <div class="card-body d-flex align-items-center justify-content-between">

                <div class="form-check d-flex align-items-center">
                    <input class="form-check-input me-3" type="checkbox" 
                        name="order_detail_ids[]" value="' . $detail->id . '" 
                        id="product_' . $detail->id . '">

                    <label class="form-check-label fw-semibold" for="product_' . $detail->id . '">
                        ' . $detail->product->name . '
                    </label>
                </div>

                <span class="badge bg-primary text-white px-3 py-2">
                    Qty: ' . $detail->quantity . '
                </span>

            </div>
        </div>
        ';
        }

        return $html;
    }

    public function acceptPartialOrderSimple(Request $request)
    {
        $selectedDetailIds = $request->order_detail_ids ?? [];

        if (empty($selectedDetailIds)) {
            flash('Select at least one product')->error();
            return back();
        }

        DB::beginTransaction();

        try {
            $order = Order::lockForUpdate()->findOrFail($request->order_id);

            if ((int) $order->seller_id !== (int) Auth::id()) {
                DB::rollBack();
                return back();
            }

            $queueRows = OrderSellerQueue::where('order_id', $order->id)
                ->orderBy('priority')
                ->lockForUpdate()
                ->get();

            $pendingQueueRows = $queueRows->where('status', 'pending')->values();

            $currentSellerQueue = $pendingQueueRows->firstWhere('seller_id', Auth::id());

            if (!$currentSellerQueue) {
                DB::rollBack();
                flash('This order is not pending for you')->error();
                return back();
            }

            $orderDetails = $order->orderDetails()
                ->where('seller_id', Auth::id())
                ->where('delivery_status', 'pending')
                ->get();

            $acceptedTotal = 0;
            $remainingTotal = 0;
            $remainingDetails = [];

            foreach ($orderDetails as $detail) {
                if (in_array($detail->id, $selectedDetailIds)) {

                    $sellerProduct = SellerProduct::where('product_id', $detail->product_id)
                        ->where('seller_id', Auth::id())
                        ->lockForUpdate()
                        ->first();

                    if ($sellerProduct) {
                        $sellerProduct->decrement('stock', $detail->quantity);
                    }

                    $detail->delivery_status = 'confirmed';
                    $detail->save();

                    $acceptedTotal += $detail->price;
                } else {
                    $remainingDetails[] = $detail;
                    $remainingTotal += $detail->price;
                }
            }


            $order->grand_total = $acceptedTotal;
            $order->seller_id = Auth::id();
            $order->status = 'confirmed';
            $order->delivery_status = 'confirmed';
            $order->save();


            OrderSellerQueue::where('order_id', $order->id)
                ->where('seller_id', Auth::id())
                ->update(['status' => 'accepted']);

            OrderSellerQueue::where('order_id', $order->id)
                ->where('seller_id', '!=', Auth::id())
                ->update(['status' => 'skipped']);


            if (!empty($remainingDetails)) {

                $nextQueueRows = $pendingQueueRows
                    ->filter(function ($row) {
                        return (int) $row->seller_id !== (int) Auth::id();
                    })
                    ->values();


                $newOrder = $order->replicate();
                $newOrder->seller_id = null;
                $newOrder->status = 'pending_acceptance';
                $newOrder->delivery_status = 'pending';
                $newOrder->grand_total = $remainingTotal;
                $newOrder->code = date('Ymd-His') . rand(10, 99);
                $newOrder->save();

                $validQueue = [];

                foreach ($nextQueueRows as $queueRow) {

                    $hasAnyStock = false;

                    foreach ($remainingDetails as $detail) {

                        $sellerProduct = SellerProduct::where('product_id', $detail->product_id)
                            ->where('seller_id', $queueRow->seller_id)
                            ->where('stock', '>', 0)
                            ->first();

                        if ($sellerProduct && $sellerProduct->stock >= $detail->quantity) {
                            $hasAnyStock = true;
                            break;
                        }
                    }

                    if ($hasAnyStock) {
                        $validQueue[] = $queueRow->seller_id;
                    }
                }

                foreach ($validQueue as $index => $sellerId) {
                    OrderSellerQueue::create([
                        'order_id' => $newOrder->id,
                        'seller_id' => $sellerId,
                        'priority' => $index + 1,
                        'status' => 'pending'
                    ]);
                }

                $newSellerId = $validQueue[0] ?? null;

                if ($newSellerId !== null) {
                    $newOrder->seller_id = $newSellerId;
                    $newOrder->save();
                } else {
                    $newOrder->status = 'failed';
                    $newOrder->save();
                }

                foreach ($remainingDetails as $detail) {
                    $detail->order_id = $newOrder->id;
                    $detail->seller_id = $newSellerId;
                    $detail->delivery_status = 'pending';
                    $detail->save();
                }
            }

            DB::commit();
            return back();
        } catch (\Exception $e) {
            DB::rollBack();
            flash($e->getMessage())->error();
            return back();
        }
    }
}
