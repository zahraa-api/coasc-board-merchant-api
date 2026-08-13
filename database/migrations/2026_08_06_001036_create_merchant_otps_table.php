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
        Schema::create('merchant_otps', function (Blueprint $table) {
            $table->id();
            $table->string('identifier')->index();
            $table->string('otp_code');
            $table->string('action_type')->default('login');
            $table->integer('attempts_count')->default(0);
            $table->integer('max_attempts')->default(5);
            $table->boolean('is_used')->default(false)->index();
            $table->timestamp('expires_at')->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('merchant_otps');
    }
};
