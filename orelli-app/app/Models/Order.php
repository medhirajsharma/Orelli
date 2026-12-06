<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $order_number
 * @property string $customer_name
 * @property string $customer_phone
 * @property string|null $customer_email
 * @property string $shipping_address
 * @property string $city
 * @property string $pincode
 * @property string $payment_method
 * @property int $subtotal
 * @property int $discount_amount
 * @property string|null $coupon_code
 * @property int $shipping_fee
 * @property int $total_amount
 * @property string $status
 * @property array<int, array<string, mixed>> $items_json
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Order extends Model
{
    protected $fillable = [
        'order_number',
        'customer_name',
        'customer_phone',
        'customer_email',
        'shipping_address',
        'city',
        'pincode',
        'payment_method',
        'subtotal',
        'discount_amount',
        'coupon_code',
        'shipping_fee',
        'total_amount',
        'status',
        'items_json',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'discount_amount' => 'integer',
            'shipping_fee' => 'integer',
            'total_amount' => 'integer',
            'items_json' => 'array',
        ];
    }
}
