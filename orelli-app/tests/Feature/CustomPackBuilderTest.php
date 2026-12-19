<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\SiteSetting;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CustomPackBuilderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OrelliDataSeeder::class);
        SiteSetting::query()->where('key', 'checkout_enable_cod')->update(['value' => '1']);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function placeOrder(array $items): TestResponse
    {
        return $this->postJson(route('storefront.orders'), [
            'customer_name' => 'Builder Buyer',
            'customer_phone' => '9000000321',
            'customer_email' => 'builder@example.com',
            'shipping_address' => '1 Test Street',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411001',
            'payment_method' => 'COD',
            'items' => $items,
        ]);
    }

    public function test_builder_pack_is_priced_per_capsule_with_size_discount(): void
    {
        // Torino 499/10 and Nordic 519/10: 10 x 49.9 + 10 x 51.9 = 1018, 5% off (51) = 967
        $this->placeOrder([
            ['title' => 'Custom 20-Capsule Pack', 'variant' => '10× Torino Cacao, 10× Nordic Biscotti (One-time)', 'price' => 1, 'qty' => 1],
        ])->assertOk();

        $this->assertSame(967, (int) Order::query()->firstOrFail()->total_amount);
    }

    public function test_out_of_range_admin_discount_is_clamped_to_80_percent(): void
    {
        SiteSetting::query()->where('key', 'builder_sizes_json')->update([
            'value' => json_encode([['n' => 20, 'd' => 15, 'label' => 'Typo: 15 instead of 0.15']]),
        ]);

        $this->placeOrder([
            ['title' => 'Custom 20-Capsule Pack', 'variant' => '10× Torino Cacao, 10× Nordic Biscotti (One-time)', 'price' => 1, 'qty' => 1],
        ])->assertOk();

        // 1018 - round(1018 * 0.8) = 1018 - 814 = 204 (never ₹1)
        $this->assertSame(204, (int) Order::query()->firstOrFail()->total_amount - (int) Order::query()->firstOrFail()->shipping_fee);
    }
}
