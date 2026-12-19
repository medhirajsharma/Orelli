<?php

namespace Tests\Feature;

use App\Models\Blend;
use App\Models\Order;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PackSizesTest extends TestCase
{
    use RefreshDatabase;

    private Blend $blend;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OrelliDataSeeder::class);
        SiteSetting::query()->updateOrCreate(
            ['key' => 'checkout_enable_cod'],
            ['value' => '1', 'type' => 'boolean', 'group' => 'cart_policies', 'label' => 'COD']
        );
        $this->blend = Blend::query()->where('name', 'Torino Cacao')->firstOrFail();
        $this->blend->update(['price' => 499, 'pieces_count' => 10, 'mrp' => 599, 'pack_sizes' => [
            ['pieces' => 50, 'price' => 2199, 'mrp' => 2995],
            ['pieces' => 30, 'price' => 1399, 'mrp' => null],
        ]]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function adminPayload(array $overrides = []): array
    {
        $b = $this->blend->fresh();

        return array_merge([
            'slug' => $b->slug,
            'product_type' => 'single',
            'name' => $b->name,
            'color' => $b->color,
            'price' => 499,
            'pieces_count' => 10,
            'mrp' => 599,
            'intensity' => $b->intensity,
            'roast' => $b->roast,
            'tasting_notes' => $b->tasting_notes,
            'description' => $b->description,
            'in_stock' => true,
            'is_active' => true,
            'allow_in_builder' => true,
            'allow_subscription' => true,
            'tag' => $b->tag ?: 'Signature',
            'bg_class' => $b->bg_class ?: 'img-box1',
            'serve_labels' => $b->serve_labels ?: ['Espresso (40ml)'],
            'serve_icons' => $b->serve_icons ?: ['espresso'],
            'sort_order' => $b->sort_order,
            'sub_plans' => [['label' => 'Every 4 weeks', 'discount_percent' => 10, 'active' => true]],
        ], $overrides);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function placeOrder(array $items): TestResponse
    {
        return $this->postJson(route('storefront.orders'), [
            'customer_name' => 'Pack Buyer',
            'customer_phone' => '9000000123',
            'customer_email' => 'pack@example.com',
            'shipping_address' => '1 Test Street',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'pincode' => '400001',
            'payment_method' => 'COD',
            'items' => $items,
        ]);
    }

    public function test_pack_list_puts_base_pack_first_then_sorted_extras(): void
    {
        $packs = $this->blend->fresh()->packList();

        $this->assertSame([10, 30, 50], array_column($packs, 'pieces'));
        $this->assertSame([499, 1399, 2199], array_column($packs, 'price'));
        $this->assertSame([599, null, 2995], array_column($packs, 'mrp'));
        $this->assertSame(
            [['n' => 10, 'p' => 499, 'mrp' => 599], ['n' => 30, 'p' => 1399, 'mrp' => null], ['n' => 50, 'p' => 2199, 'mrp' => 2995]],
            $this->blend->fresh()->toStorefrontArray()['packs']
        );
    }

    public function test_orders_are_priced_from_the_chosen_pack_size(): void
    {
        $this->placeOrder([
            ['title' => 'Torino Cacao', 'variant' => '30 capsules (10/13 Intensity) (One-time)', 'price' => 1, 'qty' => 1],
            ['title' => 'Torino Cacao', 'variant' => '50 capsules (10/13 Intensity) (One-time)', 'price' => 1, 'qty' => 2],
        ])->assertOk();

        $order = Order::query()->firstOrFail();
        $this->assertSame(1399 + 2 * 2199, (int) $order->subtotal);
    }

    public function test_bigger_pack_subscription_uses_product_plan_discount(): void
    {
        $this->blend->update(['sub_plans' => [['label' => 'Every 4 weeks', 'discount_percent' => 12, 'active' => true]]]);

        $this->placeOrder([
            ['title' => 'Torino Cacao', 'variant' => '30 capsules (10/13 Intensity) (Every 4 weeks • 12% Off)', 'price' => 1, 'qty' => 1, 'isSub' => true, 'subFreq' => 'Every 4 weeks'],
        ])->assertOk();

        $this->assertSame((int) round(1399 * 0.88), (int) Order::query()->firstOrFail()->subtotal);
    }

    public function test_pack_size_that_is_not_offered_is_rejected(): void
    {
        $this->placeOrder([
            ['title' => 'Torino Cacao', 'variant' => '20 capsules (One-time)', 'price' => 900, 'qty' => 1],
        ])->assertStatus(422);
    }

    public function test_admin_saves_sorted_pack_sizes_and_can_clear_them(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.blends.update', $this->blend), $this->adminPayload([
            'pack_sizes' => [
                ['pieces' => 60, 'price' => 2599, 'mrp' => 3594],
                ['pieces' => 20, 'price' => 949, 'mrp' => ''],
            ],
        ]))->assertSessionHasNoErrors();

        $this->assertSame([
            ['pieces' => 20, 'price' => 949, 'mrp' => null],
            ['pieces' => 60, 'price' => 2599, 'mrp' => 3594],
        ], $this->blend->fresh()->pack_sizes);

        // A form submit without pack_sizes (FormData drops empty arrays) clears them.
        $this->actingAs($admin)->post(route('admin.blends.update', $this->blend), $this->adminPayload())
            ->assertSessionHasNoErrors();
        $this->assertNull($this->blend->fresh()->pack_sizes);
    }

    public function test_admin_rejects_invalid_pack_sizes(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.blends.update', $this->blend), $this->adminPayload([
            'pack_sizes' => [['pieces' => 10, 'price' => 499, 'mrp' => null]],
        ]))->assertSessionHasErrors('pack_sizes.0.pieces');

        $this->actingAs($admin)->post(route('admin.blends.update', $this->blend), $this->adminPayload([
            'pack_sizes' => [['pieces' => 30, 'price' => 1500, 'mrp' => 1000]],
        ]))->assertSessionHasErrors('pack_sizes.0.mrp');

        $this->actingAs($admin)->post(route('admin.blends.update', $this->blend), $this->adminPayload([
            'pack_sizes' => [['pieces' => 30, 'price' => 1400], ['pieces' => 30, 'price' => 1300]],
        ]))->assertSessionHasErrors('pack_sizes.0.pieces');
    }
}
