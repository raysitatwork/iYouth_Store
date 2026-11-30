
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        // Add timed_out to existing ENUM values
        DB::statement("
            ALTER TABLE order_seller_queue
            MODIFY COLUMN status
            ENUM('pending', 'accepted', 'rejected', 'skipped', 'timed_out')
            NOT NULL DEFAULT 'pending'
        ");

        // Add assigned_at column
        if (!Schema::hasColumn('order_seller_queue', 'assigned_at')) {
            Schema::table('order_seller_queue', function (Blueprint $table) {
                $table->timestamp('assigned_at')->nullable()->after('status');
            });
        }
    }

    public function down()
    {
        // Remove assigned_at column
        Schema::table('order_seller_queue', function (Blueprint $table) {
            $table->dropColumn('assigned_at');
        });

        // Revert ENUM values
        DB::statement("
            ALTER TABLE order_seller_queue
            MODIFY COLUMN status
            ENUM('pending', 'accepted', 'rejected', 'skipped')
            NOT NULL DEFAULT 'pending'
        ");
    }
};
