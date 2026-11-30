<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('order_seller_queue')) {
            Schema::create('order_seller_queue', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->bigInteger('order_id');
                $table->bigInteger('seller_id');
                $table->integer('priority');
                $table->enum('status', ['pending', 'accepted', 'rejected', 'skipped'])->default('pending');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_seller_queue');
    }
};
