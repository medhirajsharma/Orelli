<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\OrderController;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminPanelFixesTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeOrder(array $overrides = []): Order
    {
        return Order::query()->create(array_merge([
            'order_number' => 'ORL-'.random_int(100000, 999999),
            'customer_name' => 'Test Customer',
            'customer_phone' => '9876543210',
            'shipping_address' => '12 Test Street',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'pincode' => '400050',
            'payment_method' => 'COD',
            'payment_status' => 'COD',
            'subtotal' => 1000,
            'total_amount' => 1000,
            'items_json' => [['title' => 'Torino', 'variant' => '10 pods', 'qty' => 1, 'price' => 1000]],
        ], $overrides));
    }

    private function setWebhookToken(string $token): void
    {
        SiteSetting::query()->updateOrCreate(
            ['key' => 'shiprocket_webhook_token'],
            ['value' => $token, 'type' => 'text', 'group' => 'cart_policies', 'label' => 'Shiprocket Webhook Token', 'sort_order' => 910]
        );
    }

    public function test_shiprocket_webhook_is_rejected_when_no_token_is_configured(): void
    {
        $order = $this->makeOrder();

        $this->postJson(route('webhooks.shiprocket'), [
            'order_id' => $order->order_number,
            'current_status' => 'DELIVERED',
        ])->assertStatus(401);

        $this->assertNotSame('Delivered', $order->fresh()?->status);
    }

    public function test_shiprocket_webhook_requires_matching_token(): void
    {
        $this->setWebhookToken('s3cret-token');
        $order = $this->makeOrder();

        $this->postJson(route('webhooks.shiprocket'), [
            'order_id' => $order->order_number,
            'current_status' => 'DELIVERED',
        ], ['x-api-key' => 'wrong'])->assertStatus(401);

        $this->postJson(route('webhooks.shiprocket'), [
            'order_id' => $order->order_number,
            'current_status' => 'DELIVERED',
        ], ['x-api-key' => 's3cret-token'])->assertOk();

        $this->assertSame('Delivered', $order->fresh()?->status);
    }

    public function test_shiprocket_webhook_ignores_calls_without_a_known_order(): void
    {
        $this->setWebhookToken('s3cret-token');
        $order = $this->makeOrder();

        $this->postJson(route('webhooks.shiprocket'), [
            'current_status' => 'DELIVERED',
        ], ['x-api-key' => 's3cret-token'])->assertOk()->assertJson(['ok' => false]);

        $this->assertNotSame('Delivered', $order->fresh()?->status);
    }

    public function test_shiprocket_status_mapping_handles_negative_states(): void
    {
        $current = 'Processing (Express 1-2 Days)';

        $this->assertSame($current, OrderController::mapShiprocketOrderStatus('UNDELIVERED', $current));
        $this->assertSame(OrderController::RTO_STATUS, OrderController::mapShiprocketOrderStatus('RTO DELIVERED', $current));
        $this->assertSame(OrderController::RTO_STATUS, OrderController::mapShiprocketOrderStatus('RTO_IN_TRANSIT', $current));
        $this->assertSame('Cancelled', OrderController::mapShiprocketOrderStatus('CANCELED', $current));
        $this->assertSame('Delivered', OrderController::mapShiprocketOrderStatus('DELIVERED', $current));
        $this->assertSame('Shipped', OrderController::mapShiprocketOrderStatus('IN TRANSIT', $current));
        $this->assertSame('Shipped', OrderController::mapShiprocketOrderStatus('OUT FOR DELIVERY', $current));
        $this->assertSame($current, OrderController::mapShiprocketOrderStatus('LOST', $current));
    }

    public function test_unpaid_orders_cannot_be_pushed_to_shiprocket(): void
    {
        $user = User::factory()->create();
        $order = $this->makeOrder(['payment_method' => 'Razorpay (UPI)', 'payment_status' => 'Awaiting Payment']);

        $this->actingAs($user)
            ->post(route('admin.orders.shiprocket', $order))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertNull($order->fresh()?->shiprocket_order_id);
    }

    public function test_subscriptions_page_accepts_object_frequencies(): void
    {
        $user = User::factory()->create();
        SiteSetting::query()->updateOrCreate(
            ['key' => 'subscription_frequencies_json'],
            [
                'value' => json_encode([
                    ['label' => 'Every 2 weeks', 'days' => 14],
                    'Every 4 weeks',
                ]),
                'type' => 'json',
                'group' => 'subscriptions',
                'label' => 'Subscription Frequencies',
                'sort_order' => 1,
            ]
        );

        $this->actingAs($user)
            ->get(route('admin.subscriptions'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/Subscriptions')
                ->where('frequencies', fn ($f) => in_array('Every 2 weeks', collect($f)->all(), true)
                    && in_array('Every 4 weeks', collect($f)->all(), true)));
    }

    public function test_lowercase_duplicate_coupon_code_returns_validation_error(): void
    {
        $user = User::factory()->create();
        Coupon::query()->create([
            'code' => 'SAVE10',
            'discount_percent' => 10,
            'min_order_amount' => 0,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->from(route('admin.coupons'))
            ->post(route('admin.coupons.store'), [
                'code' => ' save10 ',
                'discount_type' => 'percent',
                'discount_percent' => 15,
                'min_order_amount' => 0,
                'is_active' => true,
            ])
            ->assertRedirect(route('admin.coupons'))
            ->assertSessionHasErrors('code');

        $this->assertSame(1, Coupon::withTrashed()->where('code', 'SAVE10')->count());
    }

    public function test_coupon_code_of_soft_deleted_coupon_can_be_reused(): void
    {
        $user = User::factory()->create();
        $old = Coupon::query()->create([
            'code' => 'REUSE20',
            'discount_percent' => 20,
            'min_order_amount' => 0,
            'is_active' => true,
        ]);
        $old->delete();

        $this->actingAs($user)
            ->post(route('admin.coupons.store'), [
                'code' => 'reuse20',
                'discount_type' => 'percent',
                'discount_percent' => 25,
                'min_order_amount' => 0,
                'expires_at' => '2030-01-31',
                'is_active' => true,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $coupon = Coupon::query()->where('code', 'REUSE20')->firstOrFail();
        $this->assertSame(25, $coupon->discount_percent);
        $this->assertSame('2030-01-31 23:59:59', $coupon->expires_at?->format('Y-m-d H:i:s'));
    }

    public function test_dashboard_revenue_excludes_unpaid_orders(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('dashboard'))->assertOk();
        $baseline = Order::query()->whereIn('payment_status', ['Paid', 'COD'])->where('status', '!=', 'Cancelled')->sum('total_amount');

        $this->makeOrder(['payment_status' => 'Paid', 'total_amount' => 700]);
        $this->makeOrder(['payment_status' => 'COD', 'total_amount' => 300]);
        $this->makeOrder(['payment_status' => 'Awaiting Payment', 'total_amount' => 5000]);
        $this->makeOrder(['payment_status' => 'Pending Verification', 'total_amount' => 4000]);
        $this->makeOrder(['payment_status' => 'Signature Mismatch', 'total_amount' => 3000]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('stats.totalRevenue', (int) $baseline + 1000));
    }

    public function test_site_setting_numbers_keep_decimals(): void
    {
        SiteSetting::query()->updateOrCreate(
            ['key' => 'shiprocket_weight'],
            ['value' => '0.25', 'type' => 'number', 'group' => 'cart_policies', 'label' => 'Weight', 'sort_order' => 905]
        );

        $map = SiteSetting::allMap();
        $this->assertSame(0.25, $map['shiprocket_weight']);
    }
}
