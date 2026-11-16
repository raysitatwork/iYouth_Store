<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('shops', function (Blueprint $table) {

            $table->index(
                ['registration_approval', 'verification_status'],
                'shops_approval_verification_idx'
            );

            $table->index(
                ['latitude', 'longitude'],
                'shops_latitude_longitude_idx'
            );
        });
    }

    public function down()
    {
        Schema::table('shops', function (Blueprint $table) {

            $table->dropIndex('shops_approval_verification_idx');

            $table->dropIndex('shops_latitude_longitude_idx');
        });
    }
};
