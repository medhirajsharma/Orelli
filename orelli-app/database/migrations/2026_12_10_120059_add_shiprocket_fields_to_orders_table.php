<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('shiprocket_order_id', 64)->nullable()->after('razorpay_signature');
            $table->string('shiprocket_shipment_id', 64)->nullable()->after('shiprocket_order_id');
            $table->string('shiprocket_awb', 64)->nullable()->after('shiprocket_shipment_id');
            $table->string('shiprocket_courier', 100)->nullable()->after('shiprocket_awb');
            $table->string('shiprocket_status', 64)->nullable()->after('shiprocket_courier');
            $table->json('shiprocket_payload')->nullable()->after('shiprocket_status');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'shiprocket_order_id',
                'shiprocket_shipment_id',
                'shiprocket_awb',
                'shiprocket_courier',
                'shiprocket_status',
                'shiprocket_payload',
            ]);
        });
    }
};
