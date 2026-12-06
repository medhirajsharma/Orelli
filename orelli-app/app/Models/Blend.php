<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string $color
 * @property int $price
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
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Blend extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'slug',
        'name',
        'color',
        'price',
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
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'intensity' => 'integer',
            'in_stock' => 'boolean',
            'is_active' => 'boolean',
            'allow_in_builder' => 'boolean',
            'allow_subscription' => 'boolean',
            'sort_order' => 'integer',
            'serve_labels' => 'array',
            'serve_icons' => 'array',
            'gallery_images' => 'array',
        ];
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
            'n' => $this->name,
            'c' => $this->color,
            'p' => $this->price,
            'i' => $this->intensity,
            'r' => $this->roast,
            't' => $this->tasting_notes,
            'desc' => $this->description,
            's' => $this->in_stock,
            'allowBuilder' => (bool) ($this->allow_in_builder ?? true),
            'allowSub' => (bool) ($this->allow_subscription ?? true),
            'tag' => $this->tag,
            'bgClass' => $this->bg_class,
            'imageUrl' => $this->image_url,
            'galleryImages' => $this->gallery_images ?? [],
            'serve' => $this->serve_labels,
            'serveIcons' => $this->serve_icons,
            'quizKey' => $this->quiz_key,
            'quizBadge' => $this->quiz_badge ?: $this->tag,
            'quizNotes' => $this->quiz_notes ?: $this->tasting_notes,
            'quizDesc' => $this->quiz_desc ?: $this->description,
        ];
    }
}
