<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Adds the hero banner slider settings to sites that were seeded before they existed.
     * The seeder only runs on an empty database, so existing installs need these rows here.
     */
    public function up(): void
    {
        $firstHeroOrder = DB::table('site_settings')->where('group', 'hero')->min('sort_order');
        $base = is_numeric($firstHeroOrder) ? (int) $firstHeroOrder - 2 : 0;
        $now = now();

        $rows = [
            ['key' => 'hero_slides_json', 'value' => '[]', 'type' => 'json', 'label' => 'Hero Banner Slider (Full Width)', 'sort_order' => $base],
            ['key' => 'hero_slide_interval', 'value' => '5', 'type' => 'number', 'label' => 'Slider Auto-Play Speed (seconds)', 'sort_order' => $base + 1],
        ];

        foreach ($rows as $row) {
            if (DB::table('site_settings')->where('key', $row['key'])->exists()) {
                continue;
            }
            DB::table('site_settings')->insert($row + [
                'group' => 'hero',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('site_settings')->whereIn('key', ['hero_slides_json', 'hero_slide_interval'])->delete();
    }
};
