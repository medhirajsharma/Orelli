<?php

namespace Tests\Feature;

use App\Models\Blend;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\SiteSetting;
use App\Models\Subscription;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StorefrontSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const RZP_SECRET = 'rzp_test_secret_abc';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OrelliDataSeeder::class);
    }

    private function setSetting(string $key, string $value, string $type = 'text'): void
    {
        SiteSetting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value, 'type' => $type, 'group' => 'cart_policies', 'label' => $key]
        );
    }

    private function enableRazorpay(): void
    {
        $this->setSetting('razorpay_enabled', '1', 'boolean');
        $this->setSetting('razorpay_key_id', 'rzp_test_key');
        $this->setSetting('razorpay_key_secret', self::RZP_SECRET);
    }

    private function login(string $phone): void
    {
        $otp = (string) $this->postJson(route('storefront.auth.send'), ['phone' => $phone])
            ->assertOk()
            ->json('demo_otp');
        $this->postJson(route('storefront.auth.verify'), ['phone' => $phone, 'otp' => $otp])->assertOk();
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function orderPayload(string $phone, array $items, array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'Test Buyer',
            'customer_phone' => $phone,
            'customer_email' => 'buyer@example.com',
            'shipping_address' => '1 Test Street',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'pincode' => '400001',
            'payment_method' => 'COD',
            'items' => $items,
        ], $overrides);
    }

    public function test_demo_otp_is_never_returned_in_production(): void
    {
        $this->setSetting('otp_test_mode', '1', 'boolean');
        $this->setSetting('otp_sms_webhook_url', 'https://sms.example.test/send');
        Http::fake();
        $this->app['env'] = 'production';

        // CSRF is enforced outside the testing environment, so send a valid token
        $resp = $this->withSession(['_token' => 'test-token'])
            ->postJson(route('storefront.auth.send'), ['phone' => '9000000001'], ['X-CSRF-TOKEN' => 'test-token'])
            ->assertOk();

        $this->assertArrayNotHasKey('demo_otp', $resp->json());
    }

    public function test_otp_is_invalidated_after_too_many_wrong_attempts(): void
    {
        $otp = (string) $this->postJson(route('storefront.auth.send'), ['phone' => '9000000002'])->json('demo_otp');
        $wrong = $otp === '1111' ? '2222' : '1111';

        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('storefront.auth.verify'), ['phone' => '9000000002', 'otp' => $wrong])->assertStatus(422);
        }

        // Even the correct code no longer works once the attempt limit is hit
        $this->postJson(route('storefront.auth.verify'), ['phone' => '9000000002', 'otp' => $otp])->assertStatus(422);
        $this->assertNull(Customer::query()->where('phone', '9000000002')->value('otp_code'));
    }

    public function test_verify_otp_regenerates_session_and_returns_csrf_token(): void
    {
        $otp = (string) $this->postJson(route('storefront.auth.send'), ['phone' => '9000000003'])->json('demo_otp');

        $resp = $this->postJson(route('storefront.auth.verify'), ['phone' => '9000000003', 'otp' => $otp])->assertOk();
        $this->assertNotEmpty($resp->json('csrf_token'));

        $logout = $this->postJson(route('storefront.auth.logout'))->assertOk();
        $this->assertNotEmpty($logout->json('csrf_token'));
        $this->getJson(route('storefront.auth.me'))->assertJson(['authenticated' => false]);
    }

    public function test_guest_order_with_existing_customers_phone_does_not_touch_their_account(): void
    {
        $this->setSetting('checkout_enable_cod', '1', 'boolean');
        $victim = Customer::query()->create([
            'phone' => '9000000004',
            'name' => 'Real Owner',
            'email' => 'owner@example.com',
            'shipping_address' => 'Owner Home',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411001',
            'beans_balance' => 500,
        ]);

        $this->postJson(route('storefront.orders'), $this->orderPayload('9000000004', [
            ['title' => 'Torino Cacao', 'variant' => '10 pods (One-time)', 'price' => 499, 'qty' => 2],
        ], ['use_beans' => true, 'customer_name' => 'Attacker', 'shipping_address' => 'Elsewhere']))
            ->assertOk();

        $victim->refresh();
        $this->assertSame(500, $victim->beans_balance);
        $this->assertSame('Real Owner', $victim->name);
        $this->assertSame('Owner Home', $victim->shipping_address);

        $order = Order::query()->firstOrFail();
        $this->assertNull($order->customer_id);
        $this->assertSame(0, (int) $order->beans_redeemed);
        $this->assertSame(998, $order->total_amount);
        $this->assertStringStartsWith('ORL-', $order->order_number);
        $this->assertGreaterThan(9, strlen($order->order_number));

        // Guest checkout never creates a new account either
        $this->postJson(route('storefront.orders'), $this->orderPayload('9000000099', [
            ['title' => 'Torino Cacao', 'variant' => '10 pods (One-time)', 'price' => 499, 'qty' => 1],
        ]))->assertOk();
        $this->assertFalse(Customer::query()->where('phone', '9000000099')->exists());
    }

    public function test_online_payment_without_razorpay_keys_is_rejected(): void
    {
        $this->postJson(route('storefront.orders'), $this->orderPayload('9000000005', [
            ['title' => 'Torino Cacao', 'variant' => '10 pods (One-time)', 'price' => 499, 'qty' => 1],
        ], ['payment_method' => 'UPI', 'coupon_code' => 'WELCOME10']))
            ->assertStatus(422)
            ->assertJson(['ok' => false]);

        $this->assertSame(0, Order::query()->count());
        $this->assertSame(0, (int) Coupon::query()->where('code', 'WELCOME10')->value('used_count'));
    }

    public function test_razorpay_verification_is_idempotent_and_defers_side_effects(): void
    {
        $this->enableRazorpay();
        $this->login('9000000006');
        Customer::query()->where('phone', '9000000006')->update(['beans_balance' => 100]);

        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response(['id' => 'order_TEST1'], 200),
        ]);

        $place = $this->postJson(route('storefront.orders'), $this->orderPayload('9000000006', [
            ['title' => 'Torino Cacao', 'variant' => '10 pods (One-time)', 'price' => 499, 'qty' => 2],
        ], ['payment_method' => 'UPI', 'coupon_code' => 'WELCOME10', 'use_beans' => true]))
            ->assertOk()
            ->assertJson(['requires_razorpay' => true]);

        // Nothing is consumed until payment is verified
        $this->assertSame(100, (int) Customer::query()->where('phone', '9000000006')->value('beans_balance'));
        $this->assertSame(0, (int) Coupon::query()->where('code', 'WELCOME10')->value('used_count'));

        $orderNumber = (string) $place->json('order_number');
        $payload = [
            'order_number' => $orderNumber,
            'razorpay_order_id' => 'order_TEST1',
            'razorpay_payment_id' => 'pay_TEST1',
            'razorpay_signature' => hash_hmac('sha256', 'order_TEST1|pay_TEST1', self::RZP_SECRET),
        ];

        // Forged signature does not alter the order
        $this->postJson(route('storefront.razorpay.verify'), [...$payload, 'razorpay_signature' => 'forged'])->assertStatus(422);
        $this->assertSame('Awaiting Payment', Order::query()->where('order_number', $orderNumber)->value('payment_status'));

        $this->postJson(route('storefront.razorpay.verify'), $payload)->assertOk()->assertJson(['payment_status' => 'Paid']);
        $this->postJson(route('storefront.razorpay.verify'), $payload)->assertOk()->assertJson(['payment_status' => 'Paid']);

        // 100 - 100 redeemed + 10 earned, applied exactly once
        $this->assertSame(10, (int) Customer::query()->where('phone', '9000000006')->value('beans_balance'));
        $this->assertSame(1, (int) Coupon::query()->where('code', 'WELCOME10')->value('used_count'));
    }

    public function test_razorpay_verification_never_reopens_cancelled_orders(): void
    {
        $this->enableRazorpay();
        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response(['id' => 'order_TEST2'], 200),
        ]);

        $orderNumber = (string) $this->postJson(route('storefront.orders'), $this->orderPayload('9000000007', [
            ['title' => 'Torino Cacao', 'variant' => '10 pods (One-time)', 'price' => 499, 'qty' => 1],
        ], ['payment_method' => 'UPI']))->assertOk()->json('order_number');

        Order::query()->where('order_number', $orderNumber)->update(['status' => 'Cancelled']);

        $this->postJson(route('storefront.razorpay.verify'), [
            'order_number' => $orderNumber,
            'razorpay_order_id' => 'order_TEST2',
            'razorpay_payment_id' => 'pay_TEST2',
            'razorpay_signature' => hash_hmac('sha256', 'order_TEST2|pay_TEST2', self::RZP_SECRET),
        ])->assertStatus(409);

        $this->assertSame('Cancelled', Order::query()->where('order_number', $orderNumber)->value('status'));
    }

    public function test_coupon_usage_limit_is_enforced_atomically_and_released_on_cancel(): void
    {
        $this->setSetting('checkout_enable_cod', '1', 'boolean');
        Coupon::query()->create(['code' => 'ONCE', 'discount_percent' => 10, 'min_order_amount' => 0, 'usage_limit' => 1, 'used_count' => 0, 'is_active' => true]);
        $this->login('9000000008');
        Customer::query()->where('phone', '9000000008')->update(['beans_balance' => 0]);

        $orderNumber = (string) $this->postJson(route('storefront.orders'), $this->orderPayload('9000000008', [
            ['title' => 'Torino Cacao', 'variant' => '10 pods (One-time)', 'price' => 499, 'qty' => 2],
        ], ['coupon_code' => 'ONCE']))->assertOk()->json('order_number');

        $this->assertSame(1, (int) Coupon::query()->where('code', 'ONCE')->value('used_count'));
        $this->assertSame(10, (int) Customer::query()->where('phone', '9000000008')->value('beans_balance'));

        $this->postJson(route('storefront.auth.orders.cancel', ['orderNumber' => $orderNumber]))->assertOk();

        $this->assertSame(0, (int) Coupon::query()->where('code', 'ONCE')->value('used_count'));
        $this->assertSame(0, (int) Customer::query()->where('phone', '9000000008')->value('beans_balance'));
    }

    public function test_coupon_check_returns_ok_and_valid_flags(): void
    {
        $this->postJson(route('storefront.coupon'), ['code' => 'WELCOME10', 'subtotal' => 998])
            ->assertOk()
            ->assertJson(['ok' => true, 'valid' => true, 'code' => 'WELCOME10', 'discount_percent' => 10, 'discount_type' => 'percent']);

        $this->postJson(route('storefront.coupon'), ['code' => 'NOPE', 'subtotal' => 998])
            ->assertStatus(422)
            ->assertJson(['ok' => false, 'valid' => false]);
    }

    public function test_coupon_is_valid_through_its_expiry_date(): void
    {
        $coupon = Coupon::query()->create([
            'code' => 'TODAYONLY',
            'discount_percent' => 10,
            'min_order_amount' => 0,
            'is_active' => true,
            'expires_at' => now()->startOfDay(),
        ]);
        $this->assertNull($coupon->validationError(500));

        $coupon->update(['expires_at' => now()->subDay()->startOfDay()]);
        $this->assertNotNull($coupon->fresh()?->validationError(500));
    }

    public function test_fixed_amount_coupon_above_255_is_stored(): void
    {
        $coupon = Coupon::query()->create([
            'code' => 'BIGFIXED',
            'discount_type' => 'fixed',
            'discount_percent' => 1500,
            'min_order_amount' => 0,
            'is_active' => true,
        ]);

        $this->assertSame(1500, $coupon->fresh()?->discount_percent);
    }

    public function test_builder_subscription_variant_with_nested_parentheses_prices_correctly(): void
    {
        $this->setSetting('checkout_enable_cod', '1', 'boolean');
        $this->setSetting('subscription_builder_discount_percent', '10', 'number');
        $this->setSetting('builder_sizes_json', json_encode([['n' => 20, 'd' => 0.05], ['n' => 30, 'd' => 0.10]]), 'json');

        $torino = Blend::query()->where('name', 'Torino Cacao')->firstOrFail();
        $nordic = Blend::query()->where('name', 'Nordic Biscotti')->firstOrFail();
        $raw = 10 * ($torino->price / max(1, $torino->pieces_count)) + 10 * ($nordic->price / max(1, $nordic->pieces_count));
        $pack = (int) round($raw) - (int) round($raw * 0.05);
        $expected = $pack - (int) round($pack * 0.10);

        $res = $this->postJson(route('storefront.orders'), $this->orderPayload('9000000009', [[
            'title' => 'Custom 20-Capsule Pack',
            'variant' => '10× Torino Cacao, 10× Nordic Biscotti (Every 4 weeks (Most Popular) • 10% Sub Off)',
            'price' => 1,
            'qty' => 1,
            'isSub' => true,
            'subFreq' => 'Every 4 weeks (Most Popular)',
        ]]))->assertOk();

        $order = Order::query()->where('order_number', $res->json('order_number'))->firstOrFail();
        $this->assertSame($expected, $order->items_json[0]['price']);
    }

    public function test_inactive_or_out_of_stock_blends_cannot_be_ordered(): void
    {
        $this->setSetting('checkout_enable_cod', '1', 'boolean');
        Blend::query()->where('name', 'Torino Cacao')->update(['in_stock' => false]);

        $this->postJson(route('storefront.orders'), $this->orderPayload('9000000010', [
            ['title' => 'Torino Cacao', 'variant' => '10 pods (One-time)', 'price' => 499, 'qty' => 1],
        ]))->assertStatus(422);

        Blend::query()->where('name', 'Nordic Biscotti')->update(['allow_in_builder' => false]);
        $this->postJson(route('storefront.orders'), $this->orderPayload('9000000010', [[
            'title' => 'Custom 20-Capsule Pack',
            'variant' => '10× Lisboa Glaze, 10× Nordic Biscotti (One-time)',
            'price' => 1,
            'qty' => 1,
        ]]))->assertStatus(422);
    }

    public function test_order_lookup_requires_authenticated_customer_and_is_scoped(): void
    {
        Order::query()->create([
            'order_number' => 'ORL-OTHER-1',
            'customer_name' => 'Someone Else',
            'customer_phone' => '9123456789',
            'shipping_address' => 'x', 'city' => 'x', 'pincode' => 'x',
            'payment_method' => 'COD', 'payment_status' => 'COD',
            'subtotal' => 499, 'discount_amount' => 0, 'shipping_fee' => 0, 'total_amount' => 499,
            'status' => 'Processing (Express 1-2 Days)',
            'items_json' => [['title' => 'Torino Cacao', 'qty' => 1, 'price' => 499]],
        ]);

        $this->postJson(route('storefront.auth.lookup'), ['phone' => '9123456789'])->assertUnauthorized();

        $this->login('9000000011');
        $this->postJson(route('storefront.auth.lookup'), ['phone' => '9123456789'])
            ->assertOk()
            ->assertJsonCount(0, 'orders');
    }

    public function test_subscriptions_are_only_created_from_paid_or_cod_orders(): void
    {
        $this->login('9000000012');
        $customer = Customer::query()->where('phone', '9000000012')->firstOrFail();

        $base = [
            'customer_id' => $customer->id,
            'customer_name' => 'Sub Tester',
            'customer_phone' => '9000000012',
            'shipping_address' => 'x', 'city' => 'x', 'pincode' => 'x',
            'subtotal' => 449, 'discount_amount' => 0, 'shipping_fee' => 0, 'total_amount' => 449,
            'status' => 'Awaiting Razorpay Payment',
            'items_json' => [['title' => 'Lisboa Glaze', 'variant' => '10 pods', 'qty' => 1, 'price' => 449, 'isSub' => true, 'subFreq' => 'Every 4 weeks']],
        ];
        Order::query()->create([...$base, 'order_number' => 'ORL-UNPAID', 'payment_method' => 'Razorpay (UPI)', 'payment_status' => 'Awaiting Payment']);
        Order::query()->create([...$base, 'order_number' => 'ORL-REFILL', 'payment_method' => 'Subscription Auto-Refill', 'payment_status' => 'Paid', 'status' => 'Processing (Express 1-2 Days)']);

        $this->getJson(route('storefront.auth.me'))->assertOk();
        $this->assertSame(0, Subscription::query()->count());

        Order::query()->create([...$base, 'order_number' => 'ORL-PAID', 'payment_method' => 'Razorpay (UPI)', 'payment_status' => 'Paid', 'status' => 'Processing (Express 1-2 Days)']);
        $this->getJson(route('storefront.auth.me'))->assertOk();
        $this->assertSame(1, Subscription::query()->count());
    }

    public function test_subscription_frequency_must_be_configured_and_cancelled_cannot_be_reactivated(): void
    {
        $this->setSetting('subscription_frequencies_json', json_encode([
            ['label' => 'Every 3 weeks', 'days' => 21],
            'Every 6 weeks',
        ]), 'json');
        $this->login('9000000013');
        $customer = Customer::query()->where('phone', '9000000013')->firstOrFail();

        $sub = Subscription::query()->create([
            'subscription_key' => 'sub-test-1',
            'customer_id' => $customer->id,
            'customer_name' => 'Freq Tester',
            'customer_phone' => '9000000013',
            'shipping_address' => 'x', 'city' => 'x', 'pincode' => 'x',
            'title' => 'Lisboa Glaze', 'variant' => '10 pods',
            'qty' => 1, 'unit_price' => 449,
            'frequency' => 'Every 6 weeks', 'interval_days' => 42,
            'status' => 'Active',
            'started_at' => now()->format('Y-m-d'),
            'next_dispatch_date' => now()->addDays(42)->format('Y-m-d'),
            'total_dispatches' => 1,
        ]);

        $this->postJson(route('storefront.auth.subscriptions.update'), ['id' => 'sub-test-1', 'frequency' => 'Every 99 weeks'])
            ->assertStatus(422);

        $this->postJson(route('storefront.auth.subscriptions.update'), ['id' => 'sub-test-1', 'frequency' => 'every 3 weeks'])
            ->assertOk();
        $this->assertSame(21, $sub->fresh()?->interval_days);
        $this->assertSame('Every 3 weeks', $sub->fresh()?->frequency);

        $this->postJson(route('storefront.auth.subscriptions.update'), ['id' => 'sub-test-1', 'status' => 'Cancelled'])->assertOk();
        $this->postJson(route('storefront.auth.subscriptions.update'), ['id' => 'sub-test-1', 'status' => 'Active'])->assertStatus(422);
        $this->assertSame('Cancelled', $sub->fresh()?->status);
    }

    public function test_newsletter_returns_configured_coupon_only_when_valid(): void
    {
        Coupon::query()->create(['code' => 'AAA_FIRST', 'discount_percent' => 50, 'min_order_amount' => 0, 'is_active' => true]);

        $this->postJson(route('storefront.newsletter'), ['email' => 'a@example.com'])
            ->assertOk()
            ->assertJson(['code' => 'WELCOME10']);

        Coupon::query()->where('code', 'WELCOME10')->update(['is_active' => false]);
        $this->postJson(route('storefront.newsletter'), ['email' => 'b@example.com'])
            ->assertOk()
            ->assertJson(['code' => null]);
    }

    public function test_deleting_address_promotes_default_address_into_profile(): void
    {
        $this->login('9000000014');
        Customer::query()->where('phone', '9000000014')->update([
            'addresses_json' => [
                ['id' => 'a1', 'label' => 'Old', 'name' => 'X', 'phone' => '', 'address_line' => 'First Addr', 'city' => 'C1', 'pincode' => '1', 'is_default' => false],
                ['id' => 'a2', 'label' => 'Work', 'name' => 'X', 'phone' => '', 'address_line' => 'Default Addr', 'city' => 'C2', 'pincode' => '2', 'is_default' => true],
                ['id' => 'a3', 'label' => 'Gone', 'name' => 'X', 'phone' => '', 'address_line' => 'Removed', 'city' => 'C3', 'pincode' => '3', 'is_default' => false],
            ],
        ]);

        $this->deleteJson(route('storefront.auth.addresses.delete', ['addressId' => 'a3']))->assertOk();

        $this->assertSame('Default Addr', Customer::query()->where('phone', '9000000014')->value('shipping_address'));
    }

    public function test_otp_storage_is_hashed(): void
    {
        $otp = (string) $this->postJson(route('storefront.auth.send'), ['phone' => '9000000015'])->json('demo_otp');
        $stored = (string) Customer::query()->where('phone', '9000000015')->value('otp_code');
        $this->assertNotSame($otp, $stored);
        $this->assertTrue(Hash::check($otp, $stored));
    }
}
