<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string|null $excerpt
 * @property string|null $content
 * @property string|null $cover_image
 * @property string|null $cover_alt
 * @property string|null $category
 * @property string|null $author
 * @property string|null $seo_title
 * @property string|null $seo_keywords
 * @property string $status
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class BlogPost extends Model
{
    public const DRAFT = 'draft';

    public const PUBLISHED = 'published';

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'content',
        'cover_image',
        'cover_alt',
        'category',
        'author',
        'seo_title',
        'seo_keywords',
        'status',
        'published_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    /**
     * @param  Builder<BlogPost>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', self::PUBLISHED)->whereNotNull('published_at');
    }

    public function isPublished(): bool
    {
        return $this->status === self::PUBLISHED && $this->published_at !== null;
    }

    public function plainText(): string
    {
        // Put a space between blocks so the last word of one never sticks to the first of the next.
        $text = strip_tags(str_replace('<', ' <', (string) $this->content));

        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    /** The admin's summary, or the opening of the article when none was written. */
    public function summary(int $limit = 160): string
    {
        return Str::limit(trim((string) $this->excerpt) ?: $this->plainText(), $limit);
    }

    public function readingMinutes(): int
    {
        // Split on whitespace: str_word_count() does not understand Hindi.
        $words = count(preg_split('/\s+/u', $this->plainText(), -1, PREG_SPLIT_NO_EMPTY) ?: []);

        return max(1, (int) ceil($words / 200));
    }

    public function publishedLabel(): string
    {
        return $this->published_at?->copy()->timezone('Asia/Kolkata')->format('j M Y') ?? 'Draft';
    }

    /**
     * Builds a free URL slug, adding -2, -3... when it is already taken.
     */
    public static function uniqueSlug(string $source, ?int $ignoreId = null): string
    {
        $base = rtrim(Str::limit(Str::slug($source), 160, ''), '-') ?: 'post-'.now()->format('Ymd-His');
        $slug = $base;
        for ($n = 2; self::query()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists(); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }
}
