<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->json('addresses_json')->nullable()->after('pincode');
            $table->json('subscriptions_json')->nullable()->after('addresses_json');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['addresses_json', 'subscriptions_json']);
        });
    }
};
