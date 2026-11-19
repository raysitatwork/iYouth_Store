<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\ProductEnquiry;
use Auth;
use Illuminate\Http\Request;

class ProductEnquiryController extends Controller
{
    public function create()
    {
        $user = Auth::user();
        $addresses = $user->addresses;

        return view('seller.productEnquiry.create', compact('user', 'addresses'));
    }

    public function index()
    {
        $enquiry = ProductEnquiry::where('seller_id', Auth::id())
            ->latest()
            ->get();

        return view('seller.productEnquiry.index', compact('enquiry'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'product' => 'required|string|max:255',
            'stock'   => 'required|integer|min:0',
            'price'   => 'required|numeric|min:0|max:99999999.99',
            'photo'   => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'remark'  => 'nullable|string|max:1000',
        ]);

        $enquiry = new ProductEnquiry();

        $enquiry->seller_id = Auth::id();
        $enquiry->product = $validated['product'];
        $enquiry->stock = $validated['stock'];
        $enquiry->price = $validated['price'];
        $enquiry->remark = $validated['remark'] ?? null;

        // Save uploaded image
        if ($request->hasFile('photo')) {
            $enquiry->image = $request->file('photo')
                ->store('uploads/product-enquiries', 'public');
        }

        $enquiry->save();

        flash(translate('Your Enquiry has been submitted successfully!'))->success();

        return back();
    }


    public function destroy($id)
    {
        $enquiry = ProductEnquiry::where('seller_id', Auth::id())
            ->findOrFail($id);

        $enquiry->delete();

        flash(translate('Your Enquiry has been deleted successfully!'))->success();

        return back();
    }
}
