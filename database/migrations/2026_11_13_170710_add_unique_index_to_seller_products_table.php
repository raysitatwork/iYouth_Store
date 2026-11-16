<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('seller_products', function (Blueprint $table) {

            $table->unique(
                ['seller_id', 'product_id'],
                'seller_products_seller_product_unique'
            );
        });
    }

    public function down()
    {
        Schema::table('seller_products', function (Blueprint $table) {

            $table->dropUnique('seller_products_seller_product_unique');
        });
    }
};
