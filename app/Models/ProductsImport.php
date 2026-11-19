<?php

namespace App\Models;

use App\Models\Product;
use App\Models\ProductStock;
use App\Models\User;
use App\Models\ProductCategory;
use App\Models\Upload;
use App\Traits\PreventDemoModeChanges;

use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\ToCollection;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;

use Auth;
use Carbon\Carbon;
use Storage;

class ProductsImport implements ToCollection, WithHeadingRow, ToModel
{
    use PreventDemoModeChanges;

    private $rows = 0;

    public function collection(Collection $rows)
    {
        $canImport = true;

        $user = Auth::user();

        if (!$user) {
            flash(translate('Unauthorized access.'))->error();
            return;
        }

        if (
            $user->user_type == 'seller' &&
            addon_is_activated('seller_subscription')
        ) {
            if (
                (count($rows) + $user->products()->count()) > $user->shop->product_upload_limit
                || $user->shop->package_invalid_at == null
                || Carbon::now()->diffInDays(
                    Carbon::parse($user->shop->package_invalid_at),
                    false
                ) < 0
            ) {
                $canImport = false;

                flash(
                    translate('Please upgrade your package.')
                )->warning();
            }
        }

        if (!$canImport) {
            return;
        }

        $successCount = 0;
        $failedCount = 0;
        $errors = [];

        foreach ($rows as $index => $row) {

            $rowNumber = $index + 2;
            $validator = Validator::make($row->toArray(), [

                'product_id' => 'nullable|integer|exists:products,id',

                'name' => 'required|string|max:255',

                'category_id' => 'nullable|integer|exists:categories,id',

                'brand_id' => 'nullable|integer|exists:brands,id',

                'unit_price' => 'required|numeric|min:0',

                'seller_price' => 'nullable|numeric|min:0',

                'seller_selling_price' => 'nullable|numeric|min:0',

                'current_stock' => 'nullable|integer|min:0',

                'discount' => 'nullable|numeric|min:0',

                'est_shipping_days' => 'nullable|integer|min:0',

            ]);

            if ($validator->fails()) {

                $failedCount++;

                foreach ($validator->errors()->all() as $error) {
                    $errors[] = "Row {$rowNumber}: {$error}";
                }

                continue;
            }

            try {

                $productId = !empty($row['product_id'])
                    ? (int) $row['product_id']
                    : null;

                if ($productId) {

                    $product = Product::find($productId);

                    if (!$product) {

                        $failedCount++;

                        $errors[] = "Row {$rowNumber}: Product ID {$productId} not found.";

                        continue;
                    }

                } else {

                    $approved = 1;

                    if (
                        $user->user_type == 'seller' &&
                        get_setting('product_approve_by_admin') == 1
                    ) {
                        $approved = 0;
                    }

                    $product = new Product();

                    $product->added_by =
                        $user->user_type == 'seller'
                        ? 'seller'
                        : 'admin';

                    $product->user_id =
                        $user->user_type == 'seller'
                        ? $user->id
                        : User::where('user_type', 'admin')->first()->id;

                    $product->approved = $approved;

                    // Default JSON fields
                    $product->attributes = '[]';
                    $product->choice_options = '[]';
                    $product->colors = '[]';
                    $product->variations = '[]';
                }

                if (
                    isset($row['name']) &&
                    trim($row['name']) !== ''
                ) {
                    $product->name = trim($row['name']);
                }

                if (isset($row['description'])) {
                    $product->description = $row['description'];
                }

                if (
                    isset($row['category_id']) &&
                    $row['category_id'] !== ''
                ) {
                    $product->category_id = (int) $row['category_id'];
                }

                if (
                    isset($row['brand_id']) &&
                    $row['brand_id'] !== ''
                ) {
                    $product->brand_id = (int) $row['brand_id'];
                }

                if (isset($row['video_provider'])) {
                    $product->video_provider = $row['video_provider'];
                }

                if (isset($row['video_link'])) {
                    $product->video_link = $row['video_link'];
                }

                if (isset($row['tags'])) {
                    $product->tags = $row['tags'];
                }

                if (
                    isset($row['unit_price']) &&
                    $row['unit_price'] !== ''
                ) {
                    $product->unit_price = (float) $row['unit_price'];
                }

                if (
                    isset($row['seller_price']) &&
                    $row['seller_price'] !== ''
                ) {
                    $product->seller_price = (float) $row['seller_price'];
                }

                if (
                    isset($row['seller_selling_price']) &&
                    $row['seller_selling_price'] !== ''
                ) {
                    $product->seller_selling_price = (float) $row['seller_selling_price'];
                }

                if (isset($row['unit'])) {
                    $product->unit = $row['unit'];
                }

                if (
                    isset($row['discount']) &&
                    $row['discount'] !== ''
                ) {
                    $product->discount = (float) $row['discount'];
                }

                if (isset($row['discount_type'])) {
                    $product->discount_type = $row['discount_type'];
                }

                if (isset($row['meta_title'])) {
                    $product->meta_title = $row['meta_title'];
                }

                if (isset($row['meta_description'])) {
                    $product->meta_description = $row['meta_description'];
                }

                if (
                    isset($row['est_shipping_days']) &&
                    $row['est_shipping_days'] !== ''
                ) {
                    $product->est_shipping_days =
                        (int) $row['est_shipping_days'];
                }

                if (!empty($row['slug'])) {

                    $slug = Str::slug($row['slug']);

                } elseif (!empty($row['name'])) {

                    $slug = Str::slug($row['name']);

                } else {

                    $slug = 'product-' . time();
                }

                // Make slug unique for NEW products
                if (!$product->exists) {

                    $originalSlug = $slug;
                    $counter = 1;

                    while (
                        Product::where('slug', $slug)->exists()
                    ) {
                        $slug = $originalSlug . '-' . $counter;
                        $counter++;
                    }
                }

                $product->slug = $slug;

                if (!$product->exists) {

                    $product->attributes = '[]';
                    $product->choice_options = '[]';
                    $product->colors = '[]';
                    $product->variations = '[]';
                }

                if (
                    isset($row['thumbnail_img']) &&
                    trim($row['thumbnail_img']) !== ''
                ) {

                    $product->thumbnail_img =
                        $this->downloadThumbnail(
                            $row['thumbnail_img']
                        );
                }

                if (
                    isset($row['photos']) &&
                    trim($row['photos']) !== ''
                ) {

                    $product->photos =
                        $this->downloadGalleryImages(
                            $row['photos']
                        );
                }

                if (
                    isset($row['current_stock']) &&
                    $row['current_stock'] !== ''
                ) {

                    $product->current_stock =
                        (int) $row['current_stock'];
                }

                $product->save();

                $qty =
                    isset($row['current_stock']) &&
                    $row['current_stock'] !== ''
                    ? (float) $row['current_stock']
                    : ($product->current_stock ?? 0);

                $price =
                    isset($row['unit_price']) &&
                    $row['unit_price'] !== ''
                    ? (float) $row['unit_price']
                    : ($product->unit_price ?? 0);

                $sku = isset($row['sku'])
                    ? trim($row['sku'])
                    : '';

                $stock = ProductStock::where(
                    'product_id',
                    $product->id
                )
                    ->where('variant', '')
                    ->first();

                if ($stock) {

                    // UPDATE STOCK
                    $stock->update([
                        'qty' => $qty,
                        'price' => $price,
                        'sku' => $sku,
                        'variant' => '',
                    ]);

                } else {

                    // CREATE STOCK
                    ProductStock::create([
                        'product_id' => $product->id,
                        'qty' => $qty,
                        'price' => $price,
                        'sku' => $sku,
                        'variant' => '',
                    ]);
                }

                if (
                    isset($row['multi_categories']) &&
                    trim($row['multi_categories']) !== ''
                ) {

                    ProductCategory::where(
                        'product_id',
                        $product->id
                    )->delete();

                    $categoryIds = explode(
                        ',',
                        $row['multi_categories']
                    );

                    foreach ($categoryIds as $categoryId) {

                        $categoryId = trim($categoryId);

                        if ($categoryId === '') {
                            continue;
                        }

                        ProductCategory::updateOrCreate(
                            [
                                'product_id' => $product->id,
                                'category_id' => (int) $categoryId,
                            ],
                            [
                                'product_id' => $product->id,
                                'category_id' => (int) $categoryId,
                            ]
                        );
                    }
                }

                $successCount++;

            } catch (\Exception $e) {

                $failedCount++;

                $errors[] = "Row {$rowNumber}: " . $e->getMessage();

                \Log::error('Product Import Error', [
                    'row' => $rowNumber,
                    'error' => $e->getMessage(),
                ]);

                continue;
            }
        }

        if ($failedCount > 0) {

            \Log::warning('Product Import Summary', [
                'success' => $successCount,
                'failed' => $failedCount,
                'errors' => $errors,
            ]);

            flash(
                "Imported: {$successCount} | Failed: {$failedCount}. Check logs for row errors."
            )->warning();

        } else {

            flash(
                "Successfully imported {$successCount} products."
            )->success();
        }
    }

    public function model(array $row)
    {
        ++$this->rows;
    }

    public function getRowCount(): int
    {
        return $this->rows;
    }

    public function downloadThumbnail($url)
    {
        try {

            $upload = new Upload;

            $upload->external_link = $url;
            $upload->type = 'image';
            $upload->save();

            return $upload->id;

        } catch (\Exception $e) {

            \Log::error('Thumbnail Import Error', [
                'url' => $url,
                'error' => $e->getMessage(),
            ]);
        }

        return null;
    }

    public function downloadGalleryImages($urls)
    {
        $data = [];

        foreach (explode(',', str_replace(' ', '', $urls)) as $url) {

            if (empty($url)) {
                continue;
            }

            $data[] = $this->downloadThumbnail($url);
        }

        return implode(',', array_filter($data));
    }
}
