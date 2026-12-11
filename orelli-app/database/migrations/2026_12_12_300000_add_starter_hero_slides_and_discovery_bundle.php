<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Starter content the client can edit from the admin panel:
 *  - three hero banner slides (only when no slide has been set up yet)
 *  - a "Discovery Bundle" made of every active single blend (only when it does not exist yet)
 * Nothing that already exists is overwritten.
 */
return new class extends Migration
{
    private const BUNDLE_SLUG = 'orelli-discovery-bundle';

    public function up(): void
    {
        $this->addHeroSlides();
        $this->addDiscoveryBundle();
    }

    public function down(): void
    {
        DB::table('blends')->where('slug', self::BUNDLE_SLUG)->delete();
    }

    private function addHeroSlides(): void
    {
        $setting = DB::table('site_settings')->where('key', 'hero_slides_json')->first();
        if (! $setting) {
            return;
        }
        $current = json_decode((string) $setting->value, true);
        if (is_array($current) && count($current) > 0) {
            return; // Admin already has slides.
        }

        $img = fn (int $n, string $kind): string => "/images/hero/orelli-hero-{$n}-{$kind}.jpg";
        $slides = [
            [
                'desktop_image' => $img(1, 'desktop'), 'mobile_image' => $img(1, 'mobile'),
                'title' => 'Your 11 AM café break,', 'title_italic' => 'at home.',
                'subtitle' => 'Specialty coffee in 100% recyclable aluminium capsules for Nespresso® Original machines. Ready in 30 seconds.',
                'button_label' => 'Shop Capsules', 'button_link' => '/blends',
                'alt' => 'A fresh cup of Orelli coffee with colourful coffee capsules',
                'text_position' => 'left', 'text_theme' => 'light', 'active' => true,
            ],
            [
                'desktop_image' => $img(2, 'desktop'), 'mobile_image' => $img(2, 'mobile'),
                'title' => 'Build your own', 'title_italic' => 'custom pack.',
                'subtitle' => 'Mix any of our 5 blends in one box and save up to 15%.',
                'button_label' => 'Build Custom Pack', 'button_link' => '/custom-pack',
                'alt' => 'A box of mixed Orelli coffee capsules',
                'text_position' => 'left', 'text_theme' => 'dark', 'active' => true,
            ],
            [
                'desktop_image' => $img(3, 'desktop'), 'mobile_image' => $img(3, 'mobile'),
                'title' => 'Subscribe & save', 'title_italic' => 'up to 15%.',
                'subtitle' => 'Fresh capsules delivered every 2, 4 or 8 weeks. Skip or cancel anytime.',
                'button_label' => 'Choose Your Blend', 'button_link' => '/blends',
                'alt' => 'Orelli coffee capsules arranged in a circle',
                'text_position' => 'left', 'text_theme' => 'light', 'active' => true,
            ],
        ];

        DB::table('site_settings')->where('key', 'hero_slides_json')->update([
            'value' => json_encode($slides, JSON_UNESCAPED_UNICODE),
            'updated_at' => now(),
        ]);
    }

    private function addDiscoveryBundle(): void
    {
        if (DB::table('blends')->where('slug', self::BUNDLE_SLUG)->exists()) {
            return;
        }

        $singles = DB::table('blends')
            ->whereNull('deleted_at')
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('product_type')->orWhere('product_type', 'single'))
            ->orderBy('sort_order')->orderBy('id')
            ->get();
        if ($singles->count() < 2) {
            return; // Not enough products to make a meaningful bundle.
        }

        $items = [];
        $separateTotal = 0;
        $intensity = 0;
        foreach ($singles as $b) {
            $pieces = max(1, (int) ($b->pieces_count ?: 10));
            $items[] = ['blend_id' => (int) $b->id, 'name' => (string) $b->name, 'qty' => $pieces];
            $separateTotal += (int) $b->price;
            $intensity += (int) $b->intensity;
        }
        $totalPieces = array_sum(array_column($items, 'qty'));
        // About 12% below buying each pack separately, ending in 9 (e.g. 2,279).
        $price = max(50, (int) (floor(($separateTotal * 0.88) / 10) * 10) - 1);
        $names = implode(', ', array_column($items, 'name'));
        $now = now();

        DB::table('blends')->insert([
            'slug' => self::BUNDLE_SLUG,
            'name' => 'Discovery Bundle',
            'product_type' => 'bundle',
            'color' => '#5A3A22',
            'price' => $price,
            'mrp' => $separateTotal > $price ? $separateTotal : null,
            'pieces_count' => $totalPieces,
            'bundle_items' => json_encode($items, JSON_UNESCAPED_UNICODE),
            'pack_sizes' => null,
            'intensity' => max(1, min(13, (int) round($intensity / $singles->count()))),
            'roast' => 'Mixed Roast',
            'tasting_notes' => 'Every signature blend • '.$totalPieces.' capsules',
            'description' => 'Can\'t pick a favourite? The Discovery Bundle brings one pack of every Orelli signature blend ('.$names.') in a single box, so you can taste them all side by side and find the one you love. Priced lower than buying each pack separately.',
            'in_stock' => true,
            'tag' => 'Best for First Order',
            'bg_class' => 'img-box1',
            'image_url' => null,
            'gallery_images' => json_encode([]),
            'serve_labels' => json_encode(['Espresso (40ml)', 'With Milk / Cappuccino', 'Latte']),
            'serve_icons' => json_encode(['espresso', 'milk', 'latte']),
            'quiz_key' => null,
            'quiz_badge' => null,
            'quiz_notes' => null,
            'quiz_desc' => null,
            'sort_order' => (int) DB::table('blends')->max('sort_order') + 1,
            'is_active' => true,
            'allow_in_builder' => false,
            'allow_subscription' => true,
            'sub_plans' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
};
