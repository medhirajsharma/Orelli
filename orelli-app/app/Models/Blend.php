<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $slug
 * @property string $product_type
 * @property string $name
 * @property string $color
 * @property int $price
 * @property int $pieces_count
 * @property int|null $mrp
 * @property int $intensity
 * @property string $roast
 * @property string $tasting_notes
 * @property string $description
 * @property bool $in_stock
 * @property string $tag
 * @property string $bg_class
 * @property string|null $image_url
 * @property array<int, string>|null $gallery_images
 * @property array<int, string> $serve_labels
 * @property array<int, string> $serve_icons
 * @property string|null $quiz_key
 * @property string|null $quiz_badge
 * @property string|null $quiz_notes
 * @property string|null $quiz_desc
 * @property int $sort_order
 * @property bool $is_active
 * @property bool $allow_in_builder
 * @property bool $allow_subscription
 * @property array<int, array<string, mixed>>|null $bundle_items
 * @property array<int, array<string, mixed>>|null $sub_plans
 * @property array<int, array<string, mixed>>|null $pack_sizes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Blend extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'slug',
        'product_type',
        'name',
        'color',
        'price',
        'pieces_count',
        'mrp',
        'pack_sizes',
        'intensity',
        'roast',
        'tasting_notes',
        'description',
        'in_stock',
        'tag',
        'bg_class',
        'image_url',
        'gallery_images',
        'serve_labels',
        'serve_icons',
        'quiz_key',
        'quiz_badge',
        'quiz_notes',
        'quiz_desc',
        'sort_order',
        'is_active',
        'allow_in_builder',
        'allow_subscription',
        'bundle_items',
        'sub_plans',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'pieces_count' => 'integer',
            'mrp' => 'integer',
            'pack_sizes' => 'array',
            'intensity' => 'integer',
            'in_stock' => 'boolean',
            'is_active' => 'boolean',
            'allow_in_builder' => 'boolean',
            'allow_subscription' => 'boolean',
            'sort_order' => 'integer',
            'serve_labels' => 'array',
            'serve_icons' => 'array',
            'gallery_images' => 'array',
            'bundle_items' => 'array',
            'sub_plans' => 'array',
        ];
    }

    /**
     * @return array<int, array{label: string, discount_percent: int, active: bool}>
     */
    public static function defaultSubPlans(): array
    {
        return [
            ['label' => 'Every 2 weeks', 'discount_percent' => 15, 'active' => true],
            ['label' => 'Every 4 weeks', 'discount_percent' => 10, 'active' => true],
            ['label' => 'Every 8 weeks', 'discount_percent' => 5, 'active' => true],
        ];
    }

    /**
     * Every purchasable pack of this product: the base pack first, then the extra
     * pack sizes, sorted by capsule count. Bundles only have their base pack.
     *
     * @return array<int, array{pieces: int, price: int, mrp: int|null}>
     */
    public function packList(): array
    {
        $base = [
            'pieces' => max(1, (int) ($this->pieces_count ?: 10)),
            'price' => (int) $this->price,
            'mrp' => $this->mrp !== null ? (int) $this->mrp : null,
        ];
        $packs = [$base['pieces'] => $base];

        if ($this->product_type !== 'bundle' && is_array($this->pack_sizes)) {
            foreach ($this->pack_sizes as $row) {
                $pieces = (int) ($row['pieces'] ?? 0);
                $price = (int) ($row['price'] ?? 0);
                if ($pieces < 1 || $price < 1 || isset($packs[$pieces])) {
                    continue;
                }
                $mrp = isset($row['mrp']) && $row['mrp'] !== '' && $row['mrp'] !== null ? (int) $row['mrp'] : null;
                $packs[$pieces] = ['pieces' => $pieces, 'price' => $price, 'mrp' => $mrp];
            }
        }

        $extra = array_values(array_filter($packs, fn (array $p): bool => $p['pieces'] !== $base['pieces']));
        usort($extra, fn (array $a, array $b): int => $a['pieces'] <=> $b['pieces']);

        return array_merge([$base], $extra);
    }

    /**
     * @return array{pieces: int, price: int, mrp: int|null}|null
     */
    public function findPack(int $pieces): ?array
    {
        foreach ($this->packList() as $pack) {
            if ($pack['pieces'] === $pieces) {
                return $pack;
            }
        }

        return null;
    }

    public function resolveSubDiscountPercent(?string $freq, int $fallbackPct): int
    {
        $plans = $this->sub_plans;
        if (! is_array($plans) || $plans === []) {
            return $fallbackPct;
        }

        $needle = mb_strtolower(trim((string) $freq));
        foreach ($plans as $plan) {
            if (! ($plan['active'] ?? true)) {
                continue;
            }
            $label = mb_strtolower(trim((string) ($plan['label'] ?? '')));
            if ($needle !== '' && $label !== '' && str_contains($needle, $label)) {
                return max(0, min(90, (int) ($plan['discount_percent'] ?? $fallbackPct)));
            }
        }

        return $fallbackPct;
    }

    /**
     * Format blend data into storefront JS object shape.
     *
     * @return array<string, mixed>
     */
    public function toStorefrontArray(): array
    {
        return [
            'db_id' => $this->id,
            'id' => $this->slug,
            'productType' => $this->product_type ?: 'single',
            'n' => $this->name,
            'c' => $this->color,
            'p' => $this->price,
            'pieces' => $this->pieces_count ?: 10,
            'mrp' => $this->mrp,
            'packs' => array_map(fn (array $p): array => ['n' => $p['pieces'], 'p' => $p['price'], 'mrp' => $p['mrp']], $this->packList()),
            'bundleItems' => $this->bundle_items ?? [],
            'subPlans' => is_array($this->sub_plans) && $this->sub_plans !== [] ? $this->sub_plans : [],
            'i' => $this->intensity,
            'r' => $this->roast,
            't' => $this->tasting_notes,
            'desc' => $this->description,
            's' => $this->in_stock,
            'allowBuilder' => (bool) ($this->allow_in_builder ?? true),
            'allowSub' => (bool) ($this->allow_subscription ?? true),
            'tag' => $this->tag,
            'bgClass' => $this->bg_class,
            'imageUrl' => $this->displayImage(),
            'galleryImages' => $this->gallery_images ?? [],
            'serve' => $this->serve_labels,
            'serveIcons' => $this->serve_icons,
            'quizKey' => $this->quiz_key,
            'quizBadge' => $this->quiz_badge ?: $this->tag,
            'quizNotes' => $this->quiz_notes ?: $this->tasting_notes,
            'quizDesc' => $this->quiz_desc ?: $this->description,
        ];
    }

    /**
     * The main photo, or the first gallery photo when no main photo was uploaded.
     */
    public function displayImage(): ?string
    {
        foreach ([$this->image_url, ...($this->gallery_images ?? [])] as $url) {
            if (trim((string) $url) !== '') {
                return $url;
            }
        }

        return null;
    }

    /**
     * Coffee beans are sold by weight: pieces_count and every pack size are grams.
     */
    public function isBeans(): bool
    {
        return $this->product_type === 'beans';
    }

    /**
     * Grind size choices for coffee beans, one per line in the "grind_sizes" setting.
     *
     * @return list<string>
     */
    public static function grindSizeOptions(?string $raw = null): array
    {
        $raw ??= (string) SiteSetting::query()->where('key', 'grind_sizes')->value('value');

        $options = [];
        foreach (preg_split('/\r\n|\r|\n/', $raw) ?: [] as $line) {
            $label = self::cleanGrindLabel($line);
            if ($label !== '' && ! in_array($label, $options, true)) {
                $options[] = $label;
            }
        }

        return array_slice($options, 0, 20);
    }

    /**
     * The cart line reads "500g • <grind> (One-time)", so brackets and bullets are removed from a grind label.
     */
    public static function cleanGrindLabel(string $label): string
    {
        $clean = preg_replace('/\s+/u', ' ', str_replace(['(', ')', '•'], ' ', $label)) ?? '';

        return mb_substr(trim($clean), 0, 60);
    }
}
