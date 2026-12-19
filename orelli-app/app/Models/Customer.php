<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $phone
 * @property string|null $name
 * @property string|null $email
 * @property string|null $shipping_address
 * @property string|null $city
 * @property string|null $state
 * @property string|null $pincode
 * @property array<int, array<string, mixed>>|null $addresses_json
 * @property array<int, array<string, mixed>>|null $subscriptions_json
 * @property int $beans_balance
 * @property array<int, array<string, mixed>>|null $cart_json
 * @property string|null $otp_code
 * @property Carbon|null $otp_expires_at
 * @property int $otp_attempts
 * @property Carbon|null $last_login_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, Subscription> $subscriptions
 */
class Customer extends Model
{
    protected $fillable = [
        'phone',
        'name',
        'email',
        'shipping_address',
        'city',
        'state',
        'pincode',
        'addresses_json',
        'subscriptions_json',
        'beans_balance',
        'cart_json',
        'otp_code',
        'otp_expires_at',
        'otp_attempts',
        'last_login_at',
    ];

    protected $hidden = [
        'otp_code',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'beans_balance' => 'integer',
            'otp_attempts' => 'integer',
            'cart_json' => 'array',
            'addresses_json' => 'array',
            'subscriptions_json' => 'array',
            'otp_expires_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function resolvedAddresses(): array
    {
        $saved = is_array($this->addresses_json) ? $this->addresses_json : [];
        if ($saved !== []) {
            return array_values($saved);
        }

        if ($this->shipping_address) {
            return [[
                'id' => 'primary-home',
                'label' => 'Home',
                'name' => $this->name ?: 'Coffee Enthusiast',
                'phone' => '+91 '.$this->phone,
                'address_line' => $this->shipping_address,
                'landmark' => '',
                'city' => $this->city ?? '',
                'state' => $this->state ?? '',
                'pincode' => $this->pincode ?? '',
                'is_default' => true,
            ]];
        }

        return [];
    }

    /**
     * @return array<string, mixed>
     */
    public function toAccountPayload(): array
    {
        return [
            'id' => $this->id,
            'phone' => '+91 '.$this->phone,
            'raw_phone' => $this->phone,
            'name' => $this->name ?: 'Coffee Enthusiast',
            'email' => $this->email ?? '',
            'shipping_address' => $this->shipping_address ?? '',
            'city' => $this->city ?? '',
            'state' => $this->state ?? '',
            'pincode' => $this->pincode ?? '',
            'addresses' => $this->resolvedAddresses(),
            'subscriptions' => $this->subscriptions()
                ->orderByRaw("CASE status WHEN 'Active' THEN 0 WHEN 'Paused' THEN 1 ELSE 2 END")
                ->orderBy('next_dispatch_date')
                ->get()
                ->map(fn (Subscription $s): array => $s->toCustomerPayload())
                ->values()
                ->all(),
            'beans_balance' => $this->beans_balance,
            'member_since' => $this->created_at?->format('M Y') ?? 'Now',
        ];
    }
}
