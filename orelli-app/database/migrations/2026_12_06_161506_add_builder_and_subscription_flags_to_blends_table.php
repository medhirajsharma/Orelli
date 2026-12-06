<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blends', function (Blueprint $table): void {
            $table->boolean('allow_in_builder')->default(true)->after('is_active');
            $table->boolean('allow_subscription')->default(true)->after('allow_in_builder');
        });
    }

    public function down(): void
    {
        Schema::table('blends', function (Blueprint $table): void {
            $table->dropColumn(['allow_in_builder', 'allow_subscription']);
        });
    }
};
