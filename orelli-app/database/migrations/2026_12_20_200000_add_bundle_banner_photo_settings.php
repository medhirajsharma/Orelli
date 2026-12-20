<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Photos for the Build Your Own Bundle home banner, uploaded in Admin > Website CMS > Catalog & Section Copy.
 */
return new class extends Migration
{
    private const KEYS = [
        'build_promo_image_url' => 'Custom Pack Banner Photo (Desktop)',
        'build_promo_image_mobile_url' => 'Custom Pack Banner Photo (Mobile)',
    ];

    public function up(): void
    {
        // Same position as the banner badge, so the photos are listed right next to it.
        $order = (int) DB::table('site_settings')->where('key', 'build_promo_badge')->value('sort_order');
        $now = now();
        foreach (self::KEYS as $key => $label) {
            if (DB::table('site_settings')->where('key', $key)->exists()) {
                continue;
            }
            DB::table('site_settings')->insert([
                'key' => $key,
                'value' => '',
                'type' => 'text',
                'group' => 'sections',
                'label' => $label,
                'sort_order' => $order,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('site_settings')->whereIn('key', array_keys(self::KEYS))->delete();
    }
};
