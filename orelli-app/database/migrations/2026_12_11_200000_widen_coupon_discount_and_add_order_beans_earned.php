<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fixed-amount coupons store the rupee amount in discount_percent (up to 50,000),
        // which overflows the original unsignedTinyInteger column (max 255).
        Schema::table('coupons', function (Blueprint $table) {
            $table->unsignedInteger('discount_percent')->default(10)->change();
        });

        // Track loyalty beans actually awarded for an order so cancellations can reverse them exactly.
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('beans_earned')->default(0)->after('beans_redeemed');
        });

        // Failed OTP verification attempts (OTP is invalidated after too many wrong tries).
        Schema::table('customers', function (Blueprint $table) {
            $table->unsignedTinyInteger('otp_attempts')->default(0)->after('otp_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('otp_attempts');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('beans_earned');
        });

        Schema::table('coupons', function (Blueprint $table) {
            $table->unsignedTinyInteger('discount_percent')->default(10)->change();
        });
    }
};
