<?php

namespace Tests\Feature;

use App\Models\Blend;
use App\Models\Order;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CoffeeBeansTest extends TestCase
{
    use RefreshDatabase;

    private Blend $beans;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OrelliDataSeeder::class);
        SiteSetting::query()->updateOrCreate(
            ['key' => 'checkout_enable_cod'],
            ['value' => '1', 'type' => 'boolean', 'group' => 'cart_policies', 'label' => 'COD']
        );
        $template = Blend::query()->where('name', 'Torino Cacao')->firstOrFail();
        $this->beans = $template->replicate();
        $this->beans->fill([
            'slug' => 'house-espresso-beans',
            'name' => 'House Espresso Beans',
            'product_type' => 'beans',
            'price' => 600,
            'pieces_count' => 250,
            'mrp' => null,
            'quiz_key' => null,
            'allow_in_builder' => false,
            'pack_sizes' => [
                ['pieces' => 1000, 'price' => 2160, 'mrp' => null],
                ['pieces' => 500, 'price' => 1140, 'mrp' => null],
            ],
            'sub_plans' => [['label' => 'Every 4 weeks', 'discount_percent' => 10, 'active' => true]],
        ]);
        $this->beans->save();
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function placeOrder(array $items): TestResponse
    {
        return $this->postJson(route('storefront.orders'), [
            'customer_name' => 'Bean Buyer',
            'customer_phone' => '9000000124',
            'customer_email' => 'beans@example.com',
            'shipping_address' => '1 Test Street',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'pincode' => '400001',
            'payment_method' => 'COD',
            'items' => $items,
        ]);
    }

    public function test_grind_sizes_come_from_the_setting_without_brackets(): void
    {
        $this->assertSame(['Whole Beans', 'Espresso', 'Moka Pot', 'Pour Over', 'French Press'], Blend::grindSizeOptions());
        $this->assertSame(['Fine Espresso', 'Coarse'], Blend::grindSizeOptions("Fine (Espresso)\n\n Coarse \nCoarse"));
    }

    public function test_orders_are_priced_by_weight_and_grind(): void
    {
        $this->placeOrder([
            ['title' => 'House Espresso Beans', 'variant' => '250g • Espresso (One-time)', 'price' => 1, 'qty' => 1],
            ['title' => 'House Espresso Beans', 'variant' => '500g • Moka Pot (One-time)', 'price' => 1, 'qty' => 1],
            ['title' => 'House Espresso Beans', 'variant' => '1kg • Whole Beans (One-time)', 'price' => 1, 'qty' => 2],
        ])->assertOk();

        $this->assertSame(600 + 1140 + 2 * 2160, (int) Order::query()->firstOrFail()->subtotal);
    }

    public function test_beans_subscription_uses_the_product_plan_discount(): void
    {
        $this->placeOrder([
            ['title' => 'House Espresso Beans', 'variant' => '500g • Espresso (Every 4 weeks • 10% Off)', 'price' => 1, 'qty' => 1, 'isSub' => true, 'subFreq' => 'Every 4 weeks'],
        ])->assertOk();

        $this->assertSame((int) round(1140 * 0.9), (int) Order::query()->firstOrFail()->subtotal);
    }

    public function test_unknown_grind_weight_or_capsule_variant_is_rejected(): void
    {
        foreach ([
            '500g • Turkish (One-time)',
            '500g (One-time)',
            '750g • Espresso (One-time)',
            '10 capsules (10/13 Intensity) (One-time)',
        ] as $variant) {
            $this->placeOrder([
                ['title' => 'House Espresso Beans', 'variant' => $variant, 'price' => 600, 'qty' => 1],
            ])->assertStatus(422);
        }
        $this->assertSame(0, Order::query()->count());
    }

    public function test_grind_is_optional_when_no_grind_sizes_are_set(): void
    {
        SiteSetting::query()->where('key', 'grind_sizes')->update(['value' => '']);

        $this->placeOrder([
            ['title' => 'House Espresso Beans', 'variant' => '250g (One-time)', 'price' => 1, 'qty' => 1],
        ])->assertOk();
    }

    public function test_admin_saves_a_beans_product_outside_the_custom_pack(): void
    {
        $admin = User::factory()->create();
        $b = $this->beans->fresh();

        $this->actingAs($admin)->post(route('admin.blends.update', $b), [
            'slug' => $b->slug,
            'product_type' => 'beans',
            'name' => $b->name,
            'color' => $b->color,
            'price' => 650,
            'pieces_count' => 250,
            'pack_sizes' => [
                ['pieces' => 1000, 'price' => 2300],
                ['pieces' => 500, 'price' => 1200],
            ],
            'intensity' => 9,
            'roast' => 'Dark Roast',
            'tasting_notes' => 'Cocoa',
            'description' => 'Whole beans.',
            'in_stock' => true,
            'is_active' => true,
            'allow_in_builder' => true,
            'allow_subscription' => true,
            'tag' => 'New',
            'bg_class' => 'img-box1',
            'serve_labels' => ['Espresso'],
            'serve_icons' => ['espresso'],
            'sort_order' => 9,
        ])->assertSessionHasNoErrors();

        $b->refresh();
        $this->assertSame('beans', $b->product_type);
        $this->assertFalse((bool) $b->allow_in_builder);
        $this->assertSame([250, 500, 1000], array_column($b->packList(), 'pieces'));
    }

    public function test_coffee_beans_page_and_shop_menu(): void
    {
        $this->get('/coffee-beans')->assertOk()->assertSee('id="coffee-beans"', false);

        // The migration turns the saved "Coffee Blends" menu item into "Shop" with two dropdown links.
        DB::table('site_settings')->updateOrInsert(['key' => 'header_menu_json'], [
            'value' => json_encode([
                ['label' => 'Coffee Blends', 'href' => '/blends', 'visible' => true, 'is_quiz' => false],
                ['label' => 'Contact', 'href' => '/contact', 'visible' => true, 'is_quiz' => false],
            ]),
            'type' => 'json',
            'group' => 'brand',
            'label' => 'Header Navigation Menu',
        ]);
        $migration = require database_path('migrations/2026_12_22_100000_add_coffee_beans_and_shop_menu.php');
        $migration->up();

        $menu = json_decode((string) SiteSetting::query()->where('key', 'header_menu_json')->value('value'), true);
        $this->assertSame('Shop', $menu[0]['label']);
        $this->assertSame(['/blends', '/coffee-beans'], array_column($menu[0]['children'], 'href'));
        $this->assertArrayNotHasKey('children', $menu[1]);

        $this->get('/')->assertOk()
            ->assertSee('Nespresso® Compatible Capsules')
            ->assertSee('href="/coffee-beans"', false);
    }
}
