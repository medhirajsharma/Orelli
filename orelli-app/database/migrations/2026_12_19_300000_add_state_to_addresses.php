<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['orders', 'customers', 'subscriptions'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                // Nullable: addresses saved before this change have no state.
                $table->string('state', 60)->nullable()->after('city');
            });
        }

        // Refresh the help text already stored in Admin Settings.
        DB::table('site_settings')->where('key', 'shiprocket_webhook_token')->update([
            'description' => 'Required. In Shiprocket Settings -> API -> Webhooks add the URL https://YOUR-DOMAIN/webhooks/courier and paste this same secret as the security token (x-api-key).',
        ]);
        DB::table('site_settings')->where('key', 'shiprocket_default_state')->update([
            'description' => 'Only used for old orders that have no state saved. Leave empty to choose the state yourself when shipping such an order.',
        ]);
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropColumn('state');
            });
        }
    }
};
