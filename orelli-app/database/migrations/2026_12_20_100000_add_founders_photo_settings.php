<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Photos for the founders card on the Our Story page, uploaded in Admin > Website CMS > Brand Story.
 */
return new class extends Migration
{
    private const KEYS = [
        'founders_photo_url' => 'Founders Photo (both together, or the first founder)',
        'founders_photo_2_url' => 'Second Founder Photo (optional)',
    ];

    public function up(): void
    {
        // Same position as the card title, so the photos are listed right next to it.
        $order = (int) DB::table('site_settings')->where('key', 'founders_title')->value('sort_order');
        $now = now();
        foreach (self::KEYS as $key => $label) {
            if (DB::table('site_settings')->where('key', $key)->exists()) {
                continue;
            }
            DB::table('site_settings')->insert([
                'key' => $key,
                'value' => '',
                'type' => 'text',
                'group' => 'story',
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
