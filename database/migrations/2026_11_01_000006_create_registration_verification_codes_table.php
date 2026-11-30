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
        if (!Schema::hasTable('registration_verification_codes')) {
            Schema::create('registration_verification_codes', function (Blueprint $table) {
                $table->increments('id');
                $table->string('email', 191)->nullable()->unique();
                $table->string('phone', 20)->nullable()->unique();
                $table->text('code');
                $table->tinyInteger('is_verified')->default(0);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('registration_verification_codes');
    }
};
