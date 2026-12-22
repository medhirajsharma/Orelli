<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Coffee beans products (sold by weight with a grind size) and the "Shop" header menu
 * with its two sub-links: capsules and coffee beans.
 */
return new class extends Migration
{
    private const SHOP_CHILDREN = [
        ['label' => 'Nespresso® Compatible Capsules', 'href' => '/blends', 'visible' => true],
        ['label' => 'Coffee Beans', 'href' => '/coffee-beans', 'visible' => true],
    ];

    public function up(): void
    {
        $order = (int) DB::table('site_settings')->where('key', 'variant_3_subtitle')->value('sort_order');
        $rows = [
            'beans_title' => ['Coffee Beans Section Title', 'text', 'Coffee Beans', null],
            'beans_subtitle' => ['Coffee Beans Section Subtitle', 'textarea', 'Freshly roasted coffee in 250g, 500g and 1kg packs, ground the way you brew.', null],
            'grind_sizes' => ['Coffee Beans Grind Sizes', 'textarea', "Whole Beans\nEspresso\nMoka Pot\nPour Over\nFrench Press", 'One grind size per line. Shoppers pick one of these on every coffee beans product.'],
        ];
        $now = now();
        foreach ($rows as $key => [$label, $type, $value, $description]) {
            if (DB::table('site_settings')->where('key', $key)->exists()) {
                continue;
            }
            DB::table('site_settings')->insert([
                'key' => $key,
                'value' => $value,
                'type' => $type,
                'group' => 'sections',
                'label' => $label,
                'description' => $description,
                'sort_order' => $order,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $this->updateMenu(function (array $item): array {
            if (in_array($item['href'] ?? '', ['/blends', '#series'], true) && empty($item['children'])) {
                $item['label'] = 'Shop';
                $item['children'] = self::SHOP_CHILDREN;
            }

            return $item;
        });
    }

    public function down(): void
    {
        DB::table('site_settings')->whereIn('key', ['beans_title', 'beans_subtitle', 'grind_sizes'])->delete();

        $this->updateMenu(function (array $item): array {
            if (in_array($item['href'] ?? '', ['/blends', '#series'], true) && isset($item['children'])) {
                $item['label'] = 'Coffee Blends';
                unset($item['children']);
            }

            return $item;
        });
    }

    /**
     * @param  callable(array<string, mixed>): array<string, mixed>  $change
     */
    private function updateMenu(callable $change): void
    {
        $menu = json_decode((string) DB::table('site_settings')->where('key', 'header_menu_json')->value('value'), true);
        if (! is_array($menu) || $menu === []) {
            return;
        }

        DB::table('site_settings')->where('key', 'header_menu_json')->update([
            'value' => json_encode(array_map(fn ($item) => is_array($item) ? $change($item) : $item, $menu), JSON_UNESCAPED_UNICODE),
        ]);
    }
};
