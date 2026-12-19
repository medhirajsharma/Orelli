<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The "Our 5 Signature Blends" home section was removed, so its admin text fields no longer do anything.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('site_settings')->whereIn('key', ['series_title', 'series_subtitle'])->delete();
    }

    public function down(): void
    {
        // Nothing to restore: the storefront has a default for both texts.
    }
};
