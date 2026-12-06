<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('subscription_key', 100)->unique();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('source_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('source_order_number', 40)->nullable()->index();
            $table->string('customer_name');
            $table->string('customer_phone', 30)->index();
            $table->string('customer_email')->nullable();
            $table->text('shipping_address');
            $table->string('city', 100);
            $table->string('pincode', 20);
            $table->string('title');
            $table->string('variant')->default('');
            $table->string('color', 30)->nullable();
            $table->integer('qty')->default(1);
            $table->integer('unit_price')->default(499);
            $table->string('frequency', 100)->default('Every 4 weeks (Most Popular)');
            $table->integer('interval_days')->default(28);
            $table->string('status', 30)->default('Active')->index();
            $table->date('started_at');
            $table->date('last_dispatched_at')->nullable();
            $table->date('next_dispatch_date')->index();
            $table->integer('total_dispatches')->default(1);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['status', 'next_dispatch_date'], 'subs_status_next_dispatch_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
