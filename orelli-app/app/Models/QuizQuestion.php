<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $question_key
 * @property string $topic
 * @property string $category_label
 * @property string $question_text
 * @property array<int, array<string, mixed>> $options_json
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class QuizQuestion extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'question_key',
        'topic',
        'category_label',
        'question_text',
        'options_json',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'options_json' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
