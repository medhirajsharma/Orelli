<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $country
 * @property string $flag
 * @property string $region
 * @property string $elevation
 * @property string $soil
 * @property string $character
 * @property string $blends_used
 * @property string $badge
 * @property int $pin_x
 * @property int $pin_y
 * @property string|null $pin_label
 * @property int $sort_order
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Origin extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'country',
        'flag',
        'region',
        'elevation',
        'soil',
        'character',
        'blends_used',
        'badge',
        'pin_x',
        'pin_y',
        'pin_label',
        'sort_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pin_x' => 'integer',
            'pin_y' => 'integer',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
