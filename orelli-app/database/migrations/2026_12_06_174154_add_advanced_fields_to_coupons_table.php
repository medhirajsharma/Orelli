<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->string('discount_type', 16)->default('percent')->after('code');
            $table->unsignedInteger('max_discount_amount')->nullable()->after('discount_percent');
            $table->unsignedInteger('usage_limit')->nullable()->after('min_order_amount');
            $table->unsignedInteger('used_count')->default(0)->after('usage_limit');
            $table->timestamp('expires_at')->nullable()->after('used_count');
        });
    }

    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn([
                'discount_type',
                'max_discount_amount',
                'usage_limit',
                'used_count',
                'expires_at',
            ]);
        });
    }
};
