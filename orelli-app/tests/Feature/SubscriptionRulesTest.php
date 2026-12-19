<?php

namespace Tests\Feature;

use App\Models\Blend;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\SiteSetting;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SubscriptionRulesTest extends TestCase
{
    use RefreshDatabase;

    private const FREQUENCIES = [
        ['label' => 'Every 2 weeks', 'days' => 14, 'builder_pct' => 15],
        ['label' => 'Every 4 weeks (Most Popular)', 'days' => 28, 'builder_pct' => 12.5],
        ['label' => 'Every 8 weeks', 'days' => 56],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OrelliDataSeeder::class);
        $this->setting('checkout_enable_cod', '1');
        Blend::query()->update(['sub_plans' => null]);
    }

    private function setting(string $key, mixed $value): void
    {
        SiteSetting::query()->where('key', $key)->update(['value' => is_array($value) ? json_encode($value) : $value]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function placeOrder(array $items, ?string $coupon = null): TestResponse
    {
        return $this->postJson(route('storefront.orders'), [
            'customer_name' => 'Rules Buyer',
            'customer_phone' => '9000000555',
            'customer_email' => 'rules@example.com',
            'shipping_address' => '1 Test Street',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411001',
            'payment_method' => 'COD',
            'coupon_code' => $coupon,
            'items' => $items,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function pack(string $lines, ?string $freq = null): array
    {
        return [
            'title' => 'Custom 20-Capsule Pack',
            'variant' => $lines.($freq ? " ({$freq} • 10% Sub Off)" : ' (One-time)'),
            'price' => 1, 'qty' => 1, 'isSub' => $freq !== null, 'subFreq' => $freq,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function torino(bool $sub, int $qty = 1): array
    {
        return [
            'title' => 'Torino Cacao', 'variant' => '10 capsules', 'price' => 1, 'qty' => $qty,
            'isSub' => $sub, 'subFreq' => $sub ? 'Every 4 weeks (Most Popular)' : null,
        ];
    }

    public function test_custom_pack_subscription_discount_follows_the_chosen_frequency(): void
    {
        $this->setting('subscription_frequencies_json', self::FREQUENCIES);

        // 20-pack base after the 5% box discount is 967. No own % for 8 weeks: the default 10% applies.
        foreach (['Every 2 weeks' => 15, 'Every 4 weeks (Most Popular)' => 12.5, 'Every 8 weeks' => 10] as $freq => $pct) {
            $this->placeOrder([$this->pack('10× Torino Cacao, 10× Nordic Biscotti', $freq)])->assertOk();
            $this->assertSame(967 - (int) round(967 * $pct / 100), (int) Order::query()->latest('id')->firstOrFail()->subtotal, $freq);
        }
    }

    public function test_plain_frequency_labels_keep_the_old_flat_discount(): void
    {
        $this->setting('subscription_frequencies_json', ['Every 2 weeks', 'Every 4 weeks (Most Popular)']);

        $this->placeOrder([$this->pack('10× Torino Cacao, 10× Nordic Biscotti', 'Every 2 weeks')])->assertOk();

        $this->assertSame(967 - 97, (int) Order::query()->firstOrFail()->subtotal);
    }

    public function test_changing_frequency_reprices_a_custom_pack_subscription(): void
    {
        $this->setting('subscription_frequencies_json', self::FREQUENCIES);
        $customer = Customer::query()->create(['name' => 'Sub', 'phone' => '9000000777', 'email' => 's@example.com']);
        $sub = Subscription::query()->create([
            'subscription_key' => 'sub-pack', 'customer_id' => $customer->id, 'customer_name' => 'Sub',
            'customer_phone' => '9000000777', 'shipping_address' => 'x', 'city' => 'x', 'pincode' => '411001',
            'title' => 'Custom 20-Capsule Pack', 'variant' => '10× Torino Cacao, 10× Nordic Biscotti', 'qty' => 1,
            'unit_price' => 850, 'frequency' => 'Every 2 weeks', 'interval_days' => 14, 'status' => 'Active',
            'started_at' => now(), 'next_dispatch_date' => now()->addDays(14), 'total_dispatches' => 0,
        ]);

        $this->withSession(['orelli_customer_id' => $customer->id])
            ->postJson(route('storefront.auth.subscriptions.update'), ['id' => 'sub-pack', 'frequency' => 'Every 8 weeks'])
            ->assertOk();

        $this->assertSame(900, $sub->fresh()?->unit_price);
    }

    public function test_custom_pack_quantities_must_be_multiples_of_ten(): void
    {
        $this->placeOrder([$this->pack('15× Torino Cacao, 5× Nordic Biscotti')])->assertStatus(422);
        $this->placeOrder([$this->pack('20× Torino Cacao')])->assertOk();
    }

    public function test_coupon_discounts_only_the_one_time_items(): void
    {
        $this->placeOrder([$this->torino(false), $this->torino(true, 3)], 'WELCOME10')->assertOk();

        $order = Order::query()->firstOrFail();
        $this->assertSame('WELCOME10', $order->coupon_code);
        $this->assertSame(50, (int) $order->discount_amount); // 10% of 499 only
        $this->assertSame(499 + 3 * 449, (int) $order->subtotal);
    }

    public function test_coupon_is_ignored_and_not_used_up_for_a_subscription_only_order(): void
    {
        $this->placeOrder([$this->torino(true, 2)], 'WELCOME10')->assertOk();

        $order = Order::query()->firstOrFail();
        $this->assertNull($order->coupon_code);
        $this->assertSame(0, (int) $order->discount_amount);
        $this->assertSame(0, Coupon::query()->where('code', 'WELCOME10')->firstOrFail()->used_count);
    }

    public function test_coupon_minimum_order_counts_one_time_items_only(): void
    {
        Coupon::query()->where('code', 'WELCOME10')->update(['min_order_amount' => 900]);

        $this->placeOrder([$this->torino(false), $this->torino(true, 5)], 'WELCOME10')->assertOk();
        $this->assertSame(0, (int) Order::query()->latest('id')->firstOrFail()->discount_amount);

        $this->placeOrder([$this->torino(false, 2)], 'WELCOME10')->assertOk();
        $this->assertSame(100, (int) Order::query()->latest('id')->firstOrFail()->discount_amount);
    }

    public function test_four_weeks_is_the_default_wherever_it_sits_in_the_list(): void
    {
        $this->setting('subscription_frequencies_json', ['Every 4 weeks', 'Every 24 weeks', 'Every 2 weeks']);
        $this->assertSame('Every 4 weeks', Subscription::defaultFrequencyLabel());

        $this->setting('subscription_frequencies_json', [['label' => 'Fortnightly', 'days' => 14], ['label' => 'Often', 'days' => 7], ['label' => 'Monthly', 'days' => 28]]);
        $this->assertSame('Monthly', Subscription::defaultFrequencyLabel());
        $this->get('/')->assertOk()->assertSee('defaultFreq: "Monthly"', false);
    }

    public function test_admin_cannot_save_a_box_size_that_is_not_a_multiple_of_ten(): void
    {
        $admin = User::factory()->create();
        $title = SiteSetting::query()->where('key', 'builder_title')->value('value');

        $this->actingAs($admin)->post(route('admin.settings.update'), ['settings' => [
            'builder_title' => 'Changed',
            'builder_sizes_json' => json_encode([['n' => 25, 'd' => 0.1]]),
        ]])->assertSessionHasErrors('builder_sizes_json');

        $this->assertSame($title, SiteSetting::query()->where('key', 'builder_title')->value('value'));
    }
}
