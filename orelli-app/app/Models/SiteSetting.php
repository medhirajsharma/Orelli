<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $key
 * @property string|null $value
 * @property string $type
 * @property string $group
 * @property string $label
 * @property string|null $description
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class SiteSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'type',
        'group',
        'label',
        'description',
        'sort_order',
    ];

    /**
     * @return array<string, mixed>
     */
    public static function allMap(): array
    {
        $rows = self::query()->orderBy('sort_order')->get();
        $map = [];
        foreach ($rows as $row) {
            $val = $row->value;
            if ($row->type === 'json' && is_string($val)) {
                $decoded = json_decode($val, true);
                $map[$row->key] = $decoded ?? [];
            } elseif ($row->type === 'boolean') {
                $map[$row->key] = filter_var($val, FILTER_VALIDATE_BOOLEAN);
            } elseif ($row->type === 'number') {
                $map[$row->key] = is_numeric($val) ? (int) $val : 0;
            } else {
                $map[$row->key] = $val ?? '';
            }
        }

        return $map;
    }
}
