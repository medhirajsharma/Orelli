<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blends', function (Blueprint $table) {
            $table->string('product_type', 16)->default('single')->after('slug');
            $table->unsignedInteger('pieces_count')->default(10)->after('price');
            $table->unsignedInteger('mrp')->nullable()->after('pieces_count');
            $table->json('bundle_items')->nullable()->after('allow_subscription');
            $table->json('sub_plans')->nullable()->after('bundle_items');
        });
    }

    public function down(): void
    {
        Schema::table('blends', function (Blueprint $table) {
            $table->dropColumn([
                'product_type',
                'pieces_count',
                'mrp',
                'bundle_items',
                'sub_plans',
            ]);
        });
    }
};
