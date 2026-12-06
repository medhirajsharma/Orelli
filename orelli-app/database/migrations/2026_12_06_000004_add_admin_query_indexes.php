<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index('status', 'orders_status_idx');
            $table->index('payment_method', 'orders_payment_method_idx');
            $table->index('payment_status', 'orders_payment_status_idx');
            $table->index('customer_phone', 'orders_customer_phone_idx');
            $table->index('created_at', 'orders_created_at_idx');
        });

        Schema::table('inquiries', function (Blueprint $table) {
            $table->index('type', 'inquiries_type_idx');
            $table->index('status', 'inquiries_status_idx');
            $table->index('created_at', 'inquiries_created_at_idx');
        });

        Schema::table('blends', function (Blueprint $table) {
            $table->index(['is_active', 'sort_order'], 'blends_active_sort_idx');
            $table->index('in_stock', 'blends_in_stock_idx');
        });

        Schema::table('origins', function (Blueprint $table) {
            $table->index(['is_active', 'sort_order'], 'origins_active_sort_idx');
        });

        Schema::table('faqs', function (Blueprint $table) {
            $table->index(['category', 'is_active', 'sort_order'], 'faqs_cat_active_sort_idx');
        });

        Schema::table('coupons', function (Blueprint $table) {
            $table->index('is_active', 'coupons_active_idx');
        });

        Schema::table('quiz_questions', function (Blueprint $table) {
            $table->index(['is_active', 'sort_order'], 'quiz_active_sort_idx');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('orders_status_idx');
            $table->dropIndex('orders_payment_method_idx');
            $table->dropIndex('orders_payment_status_idx');
            $table->dropIndex('orders_customer_phone_idx');
            $table->dropIndex('orders_created_at_idx');
        });

        Schema::table('inquiries', function (Blueprint $table) {
            $table->dropIndex('inquiries_type_idx');
            $table->dropIndex('inquiries_status_idx');
            $table->dropIndex('inquiries_created_at_idx');
        });

        Schema::table('blends', function (Blueprint $table) {
            $table->dropIndex('blends_active_sort_idx');
            $table->dropIndex('blends_in_stock_idx');
        });

        Schema::table('origins', function (Blueprint $table) {
            $table->dropIndex('origins_active_sort_idx');
        });

        Schema::table('faqs', function (Blueprint $table) {
            $table->dropIndex('faqs_cat_active_sort_idx');
        });

        Schema::table('coupons', function (Blueprint $table) {
            $table->dropIndex('coupons_active_idx');
        });

        Schema::table('quiz_questions', function (Blueprint $table) {
            $table->dropIndex('quiz_active_sort_idx');
        });
    }
};
