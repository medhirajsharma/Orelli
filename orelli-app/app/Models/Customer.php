<?php

namespace App\Models;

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
 * @property string|null $pincode
 * @property int $beans_balance
 * @property array<int, array<string, mixed>>|null $cart_json
 * @property string|null $otp_code
 * @property Carbon|null $otp_expires_at
 * @property Carbon|null $last_login_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Customer extends Model
{
    protected $fillable = [
        'phone',
        'name',
        'email',
        'shipping_address',
        'city',
        'pincode',
        'beans_balance',
        'cart_json',
        'otp_code',
        'otp_expires_at',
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
            'cart_json' => 'array',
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
            'pincode' => $this->pincode ?? '',
            'beans_balance' => $this->beans_balance,
            'member_since' => $this->created_at?->format('M Y') ?? 'Now',
        ];
    }
}
