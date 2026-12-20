<?php

namespace App\Models;

use App\Services\OrderWhatsApp;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $customer_id
 * @property string $order_number
 * @property string $customer_name
 * @property string $customer_phone
 * @property string|null $customer_email
 * @property string $shipping_address
 * @property string $city
 * @property string|null $state
 * @property string $pincode
 * @property string $payment_method
 * @property string $payment_status
 * @property string|null $razorpay_order_id
 * @property string|null $razorpay_payment_id
 * @property string|null $razorpay_signature
 * @property int $subtotal
 * @property int $discount_amount
 * @property int $beans_redeemed
 * @property int $beans_earned
 * @property string|null $coupon_code
 * @property int $shipping_fee
 * @property int $total_amount
 * @property string $status
 * @property string|null $shiprocket_order_id
 * @property string|null $shiprocket_awb
 * @property string|null $shiprocket_courier
 * @property string|null $shiprocket_status
 * @property array<int, array<string, mixed>> $items_json
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Order extends Model
{
    protected $fillable = [
        'customer_id',
        'order_number',
        'customer_name',
        'customer_phone',
        'customer_email',
        'shipping_address',
        'city',
        'state',
        'pincode',
        'payment_method',
        'payment_status',
        'razorpay_order_id',
        'razorpay_payment_id',
        'razorpay_signature',
        'shiprocket_order_id',
        'shiprocket_shipment_id',
        'shiprocket_awb',
        'shiprocket_courier',
        'shiprocket_status',
        'shiprocket_payload',
        'subtotal',
        'discount_amount',
        'beans_redeemed',
        'beans_earned',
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
            'customer_id' => 'integer',
            'subtotal' => 'integer',
            'discount_amount' => 'integer',
            'beans_redeemed' => 'integer',
            'beans_earned' => 'integer',
            'shipping_fee' => 'integer',
            'total_amount' => 'integer',
            'items_json' => 'array',
            'shiprocket_payload' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Query-builder updates skip these events: call OrderWhatsApp::orderChanged() after them.
        static::created(fn (Order $order) => OrderWhatsApp::orderChanged($order));
        static::updated(fn (Order $order) => OrderWhatsApp::orderChanged($order, $order->getOriginal()));
    }

    /**
     * @return HasMany<WhatsAppMessage, $this>
     */
    public function whatsappMessages(): HasMany
    {
        return $this->hasMany(WhatsAppMessage::class)->orderBy('id');
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
