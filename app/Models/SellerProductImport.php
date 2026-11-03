<?php

namespace App\Models;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SellerProductImport implements ToCollection, WithHeadingRow
{
    protected $sellerId;

    public function __construct($sellerId)
    {
        $this->sellerId = $sellerId;
    }

    public function collection(Collection $rows)
    {       

        if ($rows->isEmpty()) {
            throw new \Exception('Excel/CSV file is empty.');
        }        

        $productQuantities = [];

        foreach ($rows as $index => $row) {

            $productId = $row['product_id'] ?? null;
            $quantity  = $row['assign_quantity'] ?? null;
         

            if ($productId === null || $productId === '') {
                throw new \Exception(
                    'Product ID missing at Excel row ' . ($index + 2)
                );
            }
           

            if (!is_numeric($productId)) {
                throw new \Exception(
                    'Invalid Product ID "' . $productId .
                    '" at Excel row ' . ($index + 2)
                );
            }

            $productId = (int) $productId;

            if ($productId <= 0) {
                throw new \Exception(
                    'Invalid Product ID: ' . $productId .
                    ' at Excel row ' . ($index + 2)
                );
            }            

            if (
                $quantity === null ||
                $quantity === '' ||
                trim((string) $quantity) === ''
            ) {
                continue;
            }

            if (!is_numeric($quantity)) {
                throw new \Exception(
                    'Invalid assign quantity "' . $quantity .
                    '" for Product ID ' . $productId .
                    ' at Excel row ' . ($index + 2)
                );
            }

            $quantity = (int) $quantity;
           

            if ($quantity <= 0) {
                continue;
            }
            

            if (!isset($productQuantities[$productId])) {
                $productQuantities[$productId] = 0;
            }

            $productQuantities[$productId] += $quantity;
        }

        
        if (empty($productQuantities)) {
            throw new \Exception(
                'Excel में किसी भी product के लिए assign_quantity नहीं भरी गई है.'
            );
        }

        
        DB::beginTransaction();

        try {

          
            $validatedProducts = [];

            foreach ($productQuantities as $productId => $quantity) {

               
                $product = Product::lockForUpdate()
                    ->find($productId);

                if (!$product) {
                    throw new \Exception(
                        'Product ID ' . $productId . ' not found.'
                    );
                }

               
                $availableStock = (float) ($product->current_stock ?? 0);

                if ($quantity > $availableStock) {

                    throw new \Exception(
                        'Product "' . $product->name .
                        '" has only ' . $availableStock .
                        ' stock available, but seller requires ' .
                        $quantity . '.'
                    );
                }

              
                $minQuantity = (int) (
                    $product->seller_min_purchase_limit ?? 1
                );

                if ($quantity < $minQuantity) {

                    throw new \Exception(
                        'Product "' . $product->name .
                        '" minimum quantity is ' . $minQuantity .
                        '. Seller requires only ' . $quantity . '.'
                    );
                }

                
                $maxQuantity = (int) (
                    $product->seller_purchase_limit ?? 999999999
                );

                if ($quantity > $maxQuantity) {

                    throw new \Exception(
                        'Product "' . $product->name .
                        '" maximum quantity is ' . $maxQuantity .
                        '. Seller requires ' . $quantity . '.'
                    );
                }

                
                $productStock = ProductStock::where(
                    'product_id',
                    $productId
                )
                    ->where('variant', '')
                    ->lockForUpdate()
                    ->first();

                if (!$productStock) {

                    throw new \Exception(
                        'Stock record not found for product "' .
                        $product->name . '".'
                    );
                }

               
                $stockQty = (float) ($productStock->qty ?? 0);

                if ($quantity > $stockQty) {

                    throw new \Exception(
                        'Product "' . $product->name .
                        '" ProductStock has only ' . $stockQty .
                        ' quantity available, but seller requires ' .
                        $quantity . '.'
                    );
                }

               
                $validatedProducts[] = [
                    'product'       => $product,
                    'product_stock' => $productStock,
                    'quantity'      => $quantity,
                ];
            }

           
            foreach ($validatedProducts as $item) {

                $product      = $item['product'];
                $productStock = $item['product_stock'];
                $quantity     = $item['quantity'];

              
                $product->current_stock =
                    (float) $product->current_stock - $quantity;

                $product->save();

               
                $productStock->qty =
                    (float) $productStock->qty - $quantity;

                $productStock->save();

               
                $sellerProduct = SellerProduct::firstOrNew([
                    'seller_id'  => $this->sellerId,
                    'product_id' => $product->id,
                ]);

                $sellerProduct->stock =
                    (float) ($sellerProduct->stock ?? 0) + $quantity;

                $sellerProduct->save();

             
                SellerProductAssignment::create([
                    'seller_id'  => $this->sellerId,
                    'product_id' => $product->id,
                    'quantity'   => $quantity,
                ]);
            }

            
            DB::commit();

        } catch (\Throwable $e) {

          
            DB::rollBack();

            throw $e;
        }
    }
}


