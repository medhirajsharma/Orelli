<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $code
 * @property string $discount_type
 * @property int $discount_percent
 * @property int|null $max_discount_amount
 * @property int $min_order_amount
 * @property int|null $usage_limit
 * @property int $used_count
 * @property Carbon|null $expires_at
 * @property string|null $description
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Coupon extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'discount_type',
        'discount_percent',
        'max_discount_amount',
        'min_order_amount',
        'usage_limit',
        'used_count',
        'expires_at',
        'description',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'discount_percent' => 'integer',
            'max_discount_amount' => 'integer',
            'min_order_amount' => 'integer',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function validationError(int $subtotal): ?string
    {
        if (! $this->is_active) {
            return '✕ Invalid or inactive coupon code.';
        }

        if ($this->isExpired()) {
            return '✕ This coupon code has expired.';
        }

        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return '✕ This coupon has reached its usage limit.';
        }

        if ($subtotal > 0 && $subtotal < $this->min_order_amount) {
            return 'Minimum order of ₹'.number_format($this->min_order_amount).' required for '.$this->code.'.';
        }

        return null;
    }

    /**
     * A coupon stays valid through the whole of its expiry date (end of day, app timezone).
     */
    public function isExpired(): bool
    {
        if (! $this->expires_at) {
            return false;
        }

        return $this->expires_at->copy()
            ->timezone((string) config('app.timezone', 'UTC'))
            ->endOfDay()
            ->isPast();
    }

    /**
     * Atomically consume one use of this coupon. Returns false when the usage limit is exhausted.
     */
    public function claimUsage(): bool
    {
        $affected = self::query()
            ->whereKey($this->getKey())
            ->where(function ($q) {
                $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit');
            })
            ->increment('used_count');

        return $affected > 0;
    }

    /**
     * Give back one use of a coupon (e.g. on cancellation), never dropping below zero.
     */
    public static function releaseUsage(?string $code): void
    {
        $code = strtoupper(trim((string) $code));
        if ($code === '') {
            return;
        }

        self::query()
            ->whereRaw('UPPER(code) = ?', [$code])
            ->where('used_count', '>', 0)
            ->decrement('used_count');
    }

    public function calculateDiscount(int $subtotal): int
    {
        if ($subtotal <= 0) {
            return 0;
        }

        if ($this->discount_type === 'fixed') {
            return min($subtotal, max(0, $this->discount_percent));
        }

        $discount = (int) round($subtotal * ($this->discount_percent / 100));

        if ($this->max_discount_amount !== null && $this->max_discount_amount > 0) {
            $discount = min($discount, $this->max_discount_amount);
        }

        return min($subtotal, max(0, $discount));
    }
}
