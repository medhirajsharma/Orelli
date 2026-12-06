<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->longText('value')->nullable();
            $table->string('type')->default('text'); // text, textarea, number, boolean, json, color
            $table->string('group')->default('general');
            $table->string('label');
            $table->string('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('blends', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('color')->default('#154734');
            $table->integer('price')->default(499);
            $table->unsignedTinyInteger('intensity')->default(8);
            $table->string('roast')->default('Medium Roast');
            $table->string('tasting_notes');
            $table->text('description');
            $table->boolean('in_stock')->default(true);
            $table->string('tag')->default('Signature');
            $table->string('bg_class')->default('img-box1');
            $table->string('image_url')->nullable();
            $table->json('serve_labels');
            $table->json('serve_icons');
            $table->string('quiz_key')->nullable();
            $table->string('quiz_badge')->nullable();
            $table->string('quiz_notes')->nullable();
            $table->text('quiz_desc')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('origins', function (Blueprint $table) {
            $table->id();
            $table->string('country');
            $table->string('flag')->default('🌍');
            $table->string('region');
            $table->string('elevation');
            $table->string('soil');
            $table->text('character');
            $table->string('blends_used');
            $table->string('badge');
            $table->integer('pin_x')->default(500);
            $table->integer('pin_y')->default(250);
            $table->string('pin_label')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question');
            $table->text('answer');
            $table->string('category')->default('coffee'); // coffee, orders, subs
            $table->boolean('show_on_home')->default(false);
            $table->boolean('is_default_open')->default(false);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->unsignedTinyInteger('discount_percent')->default(10);
            $table->integer('min_order_amount')->default(0);
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('quiz_questions', function (Blueprint $table) {
            $table->id();
            $table->string('question_key')->unique(); // q1..q5
            $table->string('topic');
            $table->string('category_label');
            $table->string('question_text');
            $table->json('options_json');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->string('customer_email')->nullable();
            $table->text('shipping_address');
            $table->string('city');
            $table->string('pincode');
            $table->string('payment_method')->default('UPI / Cards / COD');
            $table->integer('subtotal')->default(0);
            $table->integer('discount_amount')->default(0);
            $table->string('coupon_code')->nullable();
            $table->integer('shipping_fee')->default(0);
            $table->integer('total_amount')->default(0);
            $table->string('status')->default('Processing (Express 1-2 Days)');
            $table->json('items_json');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('type')->default('contact'); // contact, corporate, notify, newsletter
            $table->string('ticket_no')->nullable();
            $table->string('name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('company')->nullable();
            $table->string('monthly_requirement')->nullable();
            $table->string('blend_name')->nullable();
            $table->text('message')->nullable();
            $table->string('status')->default('New');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiries');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('quiz_questions');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('origins');
        Schema::dropIfExists('blends');
        Schema::dropIfExists('site_settings');
    }
};
