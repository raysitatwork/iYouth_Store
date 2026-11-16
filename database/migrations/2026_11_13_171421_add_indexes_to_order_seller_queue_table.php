<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('order_seller_queue', function (Blueprint $table) {

            $table->index(
                ['order_id', 'status', 'priority'],
                'osq_order_status_priority_idx'
            );

            $table->index(
                ['status', 'assigned_at'],
                'osq_status_assigned_at_idx'
            );
        });
    }

    public function down()
    {
        Schema::table('order_seller_queue', function (Blueprint $table) {

            $table->dropIndex('osq_order_status_priority_idx');

            $table->dropIndex('osq_status_assigned_at_idx');
        });
    }
};
