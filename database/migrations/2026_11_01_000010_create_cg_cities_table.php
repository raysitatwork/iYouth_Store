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
        if (!Schema::hasTable('cg_cities')) {
            Schema::create('cg_cities', function (Blueprint $table) {
                $table->increments('id');
                $table->integer('district_id')->nullable();
                $table->string('district_name', 100)->nullable();
                $table->string('city', 100)->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cg_cities');
    }
};
