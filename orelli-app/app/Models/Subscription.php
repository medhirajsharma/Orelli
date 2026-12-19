<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $subscription_key
 * @property int $customer_id
 * @property int|null $source_order_id
 * @property string|null $source_order_number
 * @property string $customer_name
 * @property string $customer_phone
 * @property string|null $customer_email
 * @property string $shipping_address
 * @property string $city
 * @property string|null $state
 * @property string $pincode
 * @property string $title
 * @property string $variant
 * @property string|null $color
 * @property int $qty
 * @property int $unit_price
 * @property string $frequency
 * @property int $interval_days
 * @property string $status
 * @property Carbon $started_at
 * @property Carbon|null $last_dispatched_at
 * @property Carbon $next_dispatch_date
 * @property int $total_dispatches
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Subscription extends Model
{
    protected $fillable = [
        'subscription_key',
        'customer_id',
        'source_order_id',
        'source_order_number',
        'customer_name',
        'customer_phone',
        'customer_email',
        'shipping_address',
        'city',
        'state',
        'pincode',
        'title',
        'variant',
        'color',
        'qty',
        'unit_price',
        'frequency',
        'interval_days',
        'status',
        'started_at',
        'last_dispatched_at',
        'next_dispatch_date',
        'total_dispatches',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'customer_id' => 'integer',
            'source_order_id' => 'integer',
            'qty' => 'integer',
            'unit_price' => 'integer',
            'interval_days' => 'integer',
            'total_dispatches' => 'integer',
            'started_at' => 'date',
            'last_dispatched_at' => 'date',
            'next_dispatch_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function sourceOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'source_order_id');
    }

    /**
     * Admin-configured delivery cadences, normalised from either plain strings
     * ("Every 4 weeks") or objects ({label, days, builder_pct}). `builder_pct` is the custom
     * pack subscription discount for that cadence; null means "use the store-wide default".
     *
     * @return array<int, array{label: string, days: int|null, builder_pct: float|null}>
     */
    public static function configuredFrequencies(): array
    {
        $raw = SiteSetting::query()->where('key', 'subscription_frequencies_json')->value('value');
        $decoded = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        if (! is_array($decoded) || $decoded === []) {
            $decoded = ['Every 2 weeks', 'Every 4 weeks (Most Popular)', 'Every 8 weeks'];
        }

        $out = [];
        foreach ($decoded as $entry) {
            $label = '';
            $days = null;
            $builderPct = null;
            if (is_array($entry)) {
                foreach (['label', 'text', 'value'] as $key) {
                    if (isset($entry[$key]) && is_scalar($entry[$key]) && trim((string) $entry[$key]) !== '') {
                        $label = trim((string) $entry[$key]);
                        break;
                    }
                }
                if (isset($entry['days']) && is_numeric($entry['days']) && (int) $entry['days'] > 0) {
                    $days = (int) $entry['days'];
                }
                if (isset($entry['builder_pct']) && is_numeric($entry['builder_pct'])) {
                    $builderPct = self::clampDiscountPercent((float) $entry['builder_pct']);
                }
            } elseif (is_scalar($entry)) {
                $label = trim((string) $entry);
            }
            if ($label !== '') {
                $out[] = ['label' => $label, 'days' => $days, 'builder_pct' => $builderPct];
            }
        }

        return $out;
    }

    /**
     * @return array<int, string>
     */
    public static function configuredFrequencyLabels(): array
    {
        return array_map(fn (array $f): string => $f['label'], self::configuredFrequencies());
    }

    /**
     * The cadence pre-selected everywhere on the storefront: 4 weeks whenever it is offered.
     */
    public static function defaultFrequencyLabel(): string
    {
        $frequencies = self::configuredFrequencies();
        foreach ($frequencies as $freq) {
            if (preg_match('/\b4\s*-?\s*weeks?\b/i', $freq['label']) === 1) {
                return $freq['label'];
            }
        }
        foreach ($frequencies as $freq) {
            if ($freq['days'] === 28) {
                return $freq['label'];
            }
        }

        return $frequencies[1]['label'] ?? $frequencies[0]['label'] ?? 'Every 4 weeks (Most Popular)';
    }

    /**
     * Custom pack subscription discount (%) for a cadence, falling back to the store-wide default.
     */
    public static function builderDiscountPercent(?string $frequency, float $fallbackPct): float
    {
        $needle = mb_strtolower(trim((string) $frequency));
        foreach (self::configuredFrequencies() as $freq) {
            if ($needle !== '' && mb_strtolower($freq['label']) === $needle) {
                return $freq['builder_pct'] ?? self::clampDiscountPercent($fallbackPct);
            }
        }

        return self::clampDiscountPercent($fallbackPct);
    }

    public static function clampDiscountPercent(float $pct): float
    {
        return max(0.0, min(80.0, $pct));
    }

    public static function parseIntervalDays(string $frequency): int
    {
        $trimmed = trim($frequency);
        $lower = mb_strtolower($trimmed);
        if ($lower === '') {
            return 28;
        }

        // Check explicit Admin cadence {label, days} entries first
        foreach (self::configuredFrequencies() as $entry) {
            if ($entry['days'] !== null && mb_strtolower($entry['label']) === $lower) {
                return $entry['days'];
            }
        }

        if (preg_match('/(\d+)\s*week/i', $lower, $m)) {
            return max(7, ((int) $m[1]) * 7);
        }

        if (preg_match('/(\d+)\s*day/i', $lower, $m)) {
            return max(1, (int) $m[1]);
        }

        if (preg_match('/(\d+)\s*month/i', $lower, $m)) {
            return max(28, ((int) $m[1]) * 30);
        }

        if (str_contains($lower, 'week')) {
            return 7;
        }
        if (str_contains($lower, 'bi-month') || str_contains($lower, 'bimonth')) {
            return 60;
        }
        if (str_contains($lower, 'quarter')) {
            return 90;
        }
        if (str_contains($lower, 'month')) {
            return 30;
        }

        return 28;
    }

    public function daysUntilNext(): int
    {
        return (int) now('Asia/Kolkata')->startOfDay()->diffInDays($this->next_dispatch_date->copy()->startOfDay(), false);
    }

    /**
     * @return array<int, string>
     */
    public function upcomingScheduleDates(int $count = 4): array
    {
        if ($this->status !== 'Active') {
            return [];
        }

        $dates = [];
        $cursor = $this->next_dispatch_date->copy();
        $step = max(1, $this->interval_days);
        for ($i = 0; $i < $count; $i++) {
            $dates[] = $cursor->format('d M Y');
            $cursor->addDays($step);
        }

        return $dates;
    }

    /**
     * @return array<string, mixed>
     */
    public function toCustomerPayload(): array
    {
        return [
            'id' => $this->subscription_key,
            'db_id' => $this->id,
            'title' => $this->title,
            'variant' => $this->variant,
            'color' => $this->color ?: '#154734',
            'qty' => $this->qty,
            'price' => $this->unit_price,
            'frequency' => $this->frequency,
            'interval_days' => $this->interval_days,
            'status' => $this->status,
            'source_order' => $this->source_order_number,
            'started_at' => $this->started_at->format('d M Y'),
            'last_dispatched_at' => $this->last_dispatched_at?->format('d M Y'),
            'next_dispatch_date' => $this->next_dispatch_date->format('d M Y'),
            'next_dispatch_iso' => $this->next_dispatch_date->format('Y-m-d'),
            'days_until_next' => $this->daysUntilNext(),
            'upcoming_dates' => $this->upcomingScheduleDates(4),
            'shipping_summary' => trim(implode(', ', array_filter([$this->shipping_address, $this->city, $this->state])).' - '.$this->pincode, ', -'),
            'total_dispatches' => $this->total_dispatches,
        ];
    }
}
