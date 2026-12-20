<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * WhatsApp order updates through WbJet: the admin settings and a log that stops repeats.
 */
return new class extends Migration
{
    private const SETTINGS = [
        ['wa_orders_enabled', '1', 'boolean', 'Send Order Messages on WhatsApp', 'Main switch for all messages below. Uses the WbJet API Token from the WhatsApp OTP tab.'],
        ['wa_orders_language', 'en', 'text', 'Template Language Code', 'The language you chose for these templates in WbJet: en or en_US.'],
        ['wa_team_phones', '', 'text', 'Team Mobile Numbers', 'Who gets the new order alert. 10-digit numbers, separated by commas.'],
        ['wa_order_confirmed_enabled', '1', 'boolean', 'Order Confirmed', 'When the payment succeeds or a COD order is placed.'],
        ['wa_order_confirmed_template', 'orelli_order_confirmed', 'text', 'Order Confirmed: Template Name', null],
        ['wa_order_shipped_enabled', '1', 'boolean', 'Order Shipped', 'When the courier picks up the parcel or you set the order to Shipped.'],
        ['wa_order_shipped_template', 'orelli_order_shipped', 'text', 'Order Shipped: Template Name', null],
        ['wa_order_out_for_delivery_enabled', '1', 'boolean', 'Out for Delivery', 'When Shiprocket reports that the parcel is out for delivery.'],
        ['wa_order_out_for_delivery_template', 'orelli_out_for_delivery', 'text', 'Out for Delivery: Template Name', null],
        ['wa_order_delivered_enabled', '1', 'boolean', 'Order Delivered', 'When Shiprocket reports delivery or you set the order to Delivered.'],
        ['wa_order_delivered_template', 'orelli_order_delivered', 'text', 'Order Delivered: Template Name', null],
        ['wa_order_cancelled_enabled', '1', 'boolean', 'Order Cancelled', 'When you or the customer cancel a confirmed order.'],
        ['wa_order_cancelled_template', 'orelli_order_cancelled', 'text', 'Order Cancelled: Template Name', null],
        ['wa_order_team_alert_enabled', '1', 'boolean', 'New Order Alert to Your Team', 'Goes to the Team Mobile Numbers above for every confirmed order.'],
        ['wa_order_team_alert_template', 'orelli_new_order_alert', 'text', 'New Order Alert: Template Name', null],
    ];

    public function up(): void
    {
        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('event', 40);
            $table->string('status', 20);
            $table->text('error')->nullable();
            $table->timestamps();
            $table->unique(['order_id', 'event']);
        });

        $now = now();
        foreach (self::SETTINGS as $i => [$key, $value, $type, $label, $description]) {
            if (DB::table('site_settings')->where('key', $key)->exists()) {
                continue;
            }
            DB::table('site_settings')->insert([
                'key' => $key,
                'value' => $value,
                'type' => $type,
                'group' => 'whatsapp_orders',
                'label' => $label,
                'description' => $description,
                'sort_order' => 860 + $i,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
        DB::table('site_settings')->whereIn('key', array_column(self::SETTINGS, 0))->delete();
    }
};
