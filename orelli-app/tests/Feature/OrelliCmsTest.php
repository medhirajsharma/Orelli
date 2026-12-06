<?php

namespace Tests\Feature;

use App\Models\Blend;
use App\Models\Coupon;
use App\Models\Faq;
use App\Models\Order;
use App\Models\Origin;
use App\Models\QuizQuestion;
use App\Models\User;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrelliCmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_renders_dynamic_database_content(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Your 11 AM café break,');
        $response->assertSee('Torino Cacao');
        $response->assertSee('WELCOME10');
        $response->assertSee('Coffee Origins');
    }

    public function test_guests_cannot_access_admin_cms_routes(): void
    {
        $this->get(route('admin.settings'))->assertRedirect(route('login'));
        $this->get(route('admin.blends'))->assertRedirect(route('login'));
        $this->get(route('admin.origins'))->assertRedirect(route('login'));
        $this->get(route('admin.faqs'))->assertRedirect(route('login'));
        $this->get(route('admin.quiz'))->assertRedirect(route('login'));
        $this->get(route('admin.coupons'))->assertRedirect(route('login'));
        $this->get(route('admin.orders'))->assertRedirect(route('login'));
        $this->get(route('admin.inquiries'))->assertRedirect(route('login'));
    }

    public function test_admin_can_update_site_settings_and_see_changes_on_storefront(): void
    {
        $this->seed(OrelliDataSeeder::class);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('admin.settings.update'), [
                'settings' => [
                    'hero_title_line' => 'Mumbai Artisanal Espresso,',
                    'free_shipping_threshold' => '799',
                    'subscription_discount_percent' => '15',
                    'builder_title' => 'Curate Your Coffee Box',
                    'cart_policy_title' => '7-Day Fresh Roast Policy',
                    'subscription_once_desc' => 'One-shot dispatch',
                ],
            ])
            ->assertRedirect();

        $response = $this->get(route('home'));
        $response->assertOk();
        $response->assertSee('Mumbai Artisanal Espresso,');
        $response->assertSee('Add ₹799 for free express shipping');
        $response->assertSee('Subscribe & Save 15%');
        $response->assertSee('Curate Your Coffee Box');
        $response->assertSee('7-Day Fresh Roast Policy');
        $response->assertSee('One-shot dispatch');

        $this->actingAs($user)
            ->get(route('admin.settings', ['tab' => 'bundles']))
            ->assertOk();
    }

    public function test_admin_can_crud_blends_origins_faqs_quiz_and_coupons(): void
    {
        $this->seed(OrelliDataSeeder::class);
        $user = User::factory()->create();

        // Blend create
        $this->actingAs($user)
            ->post(route('admin.blends.store'), [
                'name' => 'Malabar Monsoon',
                'color' => '#3B2F2F',
                'price' => 549,
                'intensity' => 9,
                'roast' => 'Medium Roast',
                'tasting_notes' => 'Spiced Cedar • Cocoa',
                'description' => 'Indian heritage monsoon roast.',
                'in_stock' => true,
                'is_active' => true,
                'tag' => 'Limited Edition',
                'bg_class' => 'img-box1',
                'serve_labels' => ['Espresso (40ml)'],
                'serve_icons' => ['espresso'],
                'sort_order' => 6,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('blends', ['name' => 'Malabar Monsoon', 'price' => 549]);
        $malabar = Blend::query()->where('name', 'Malabar Monsoon')->firstOrFail();

        // Map newly created product into Coffee Quiz
        $this->actingAs($user)
            ->patch(route('admin.quiz.mapping', $malabar), [
                'quiz_key' => 'malabar',
                'quiz_badge' => 'Monsoon Heritage',
                'quiz_notes' => 'Spiced Cedar • Cocoa',
                'quiz_desc' => 'Bold Indian Malabar monsooned roast.',
            ])
            ->assertRedirect();

        $this->assertSame('malabar', $malabar->fresh()?->quiz_key);
        $this->get(route('home'))
            ->assertSee('Malabar Monsoon')
            ->assertSee('Monsoon Heritage');

        // Origin create
        $this->actingAs($user)
            ->post(route('admin.origins.store'), [
                'country' => 'Kenya',
                'flag' => '🇰🇪',
                'region' => 'Nyeri Highlands',
                'elevation' => '1,850m',
                'soil' => 'Red volcanic loam',
                'character' => 'Blackcurrant brightness.',
                'blends_used' => 'Sidamo Berry',
                'badge' => 'Bright Citrus',
                'pin_x' => 580,
                'pin_y' => 270,
                'pin_label' => 'Kenya',
                'sort_order' => 7,
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('origins', ['country' => 'Kenya']);

        // FAQ create
        $this->actingAs($user)
            ->post(route('admin.faqs.store'), [
                'question' => 'Do you ship to Bangalore in 24 hours?',
                'answer' => 'Yes, express hubs ship within 1-2 days.',
                'category' => 'orders',
                'show_on_home' => true,
                'is_default_open' => false,
                'sort_order' => 20,
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('faqs', ['question' => 'Do you ship to Bangalore in 24 hours?']);
        $this->get(route('home'))->assertSee('Do you ship to Bangalore in 24 hours?');

        // Quiz update
        $question = QuizQuestion::query()->firstOrFail();
        $this->actingAs($user)
            ->put(route('admin.quiz.update', $question), [
                'question_key' => $question->question_key,
                'topic' => 'Daily Mood',
                'category_label' => $question->category_label,
                'question_text' => 'Updated Quiz Question?',
                'options_json' => $question->options_json,
                'sort_order' => $question->sort_order,
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->get(route('home'))->assertSee('Updated Quiz Question?');

        // Coupon create
        $this->actingAs($user)
            ->post(route('admin.coupons.store'), [
                'code' => 'OREL20',
                'discount_percent' => 20,
                'min_order_amount' => 500,
                'description' => '20% VIP Discount',
                'is_active' => true,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('coupons', ['code' => 'OREL20', 'discount_percent' => 20]);

        // Cleanup sanity check for models
        $this->assertGreaterThanOrEqual(6, Blend::query()->count());
        $this->assertGreaterThanOrEqual(7, Origin::query()->count());
        $this->assertGreaterThanOrEqual(12, Faq::query()->count());
        $this->assertGreaterThanOrEqual(2, Coupon::query()->count());
    }

    public function test_storefront_endpoints_and_admin_order_management(): void
    {
        $this->seed(OrelliDataSeeder::class);
        $user = User::factory()->create();

        // Coupon check
        $this->postJson(route('storefront.coupon'), [
            'code' => 'WELCOME10',
            'subtotal' => 998,
        ])
            ->assertOk()
            ->assertJson(['valid' => true, 'discount_percent' => 10]);

        // Place order
        $orderResp = $this->postJson(route('storefront.orders'), [
            'customer_name' => 'Aarav Sharma',
            'customer_phone' => '9876543210',
            'customer_email' => 'aarav@example.com',
            'shipping_address' => '12 Bandra West',
            'city' => 'Mumbai',
            'pincode' => '400050',
            'payment_method' => 'upi',
            'coupon_code' => 'WELCOME10',
            'items' => [
                [
                    'title' => 'Torino Cacao',
                    'variant' => '10 pods',
                    'qty' => 2,
                    'price' => 499,
                ],
            ],
        ]);

        $orderResp->assertOk()->assertJson(['ok' => true]);
        $order = Order::query()->firstOrFail();
        $this->assertSame('Aarav Sharma', $order->customer_name);

        // Phone lookup
        $this->postJson(route('storefront.auth.lookup'), ['phone' => '9876543210'])
            ->assertOk()
            ->assertJsonCount(1, 'orders');

        // Contact inquiry
        $this->postJson(route('storefront.inquiries'), [
            'name' => 'Priya Nair',
            'phone' => '9820012345',
            'email' => 'priya@example.com',
            'message' => 'Wholesale enquiry',
        ])->assertOk()->assertJson(['ok' => true]);

        $this->assertDatabaseHas('inquiries', ['type' => 'contact', 'email' => 'priya@example.com']);

        // Admin order status update
        $this->actingAs($user)
            ->patch(route('admin.orders.status', $order), [
                'status' => 'Dispatched',
            ])
            ->assertRedirect();

        $this->assertSame('Dispatched', $order->fresh()?->status);
    }

    public function test_admin_can_upload_product_gallery_and_branding_media(): void
    {
        $this->seed(OrelliDataSeeder::class);
        Storage::fake('public');
        $user = User::factory()->create();

        $mainImg = UploadedFile::fake()->image('main.jpg', 400, 400);
        $gal1 = UploadedFile::fake()->image('gal1.png', 400, 400);
        $gal2 = UploadedFile::fake()->image('gal2.png', 400, 400);

        $this->actingAs($user)
            ->post(route('admin.blends.store'), [
                'name' => 'Nilgiri Mist',
                'color' => '#264E36',
                'price' => 599,
                'intensity' => 7,
                'roast' => 'Medium Roast',
                'tasting_notes' => 'Nutmeg • Milk Chocolate',
                'description' => 'Limited South Indian roast.',
                'in_stock' => true,
                'is_active' => true,
                'tag' => 'Micro-Lot',
                'bg_class' => 'img-box1',
                'serve_labels' => ['Espresso (40ml)'],
                'serve_icons' => ['espresso'],
                'sort_order' => 8,
                'image' => $mainImg,
                'gallery_files' => [$gal1, $gal2],
            ])
            ->assertRedirect();

        $blend = Blend::query()->where('name', 'Nilgiri Mist')->firstOrFail();
        $this->assertNotNull($blend->image_url);
        $this->assertIsArray($blend->gallery_images);
        $this->assertCount(2, $blend->gallery_images);

        $logoLight = UploadedFile::fake()->image('logo-day.png', 180, 60);
        $logoDark = UploadedFile::fake()->image('logo-night.png', 180, 60);
        $favicon = UploadedFile::fake()->image('favicon.png', 32, 32);

        $this->actingAs($user)
            ->post(route('admin.settings.update'), [
                'settings' => [
                    'default_theme' => 'dark',
                    'color_bg_light' => '#FAF7F2',
                ],
                'logo_light_file' => $logoLight,
                'logo_dark_file' => $logoDark,
                'favicon_file' => $favicon,
            ])
            ->assertRedirect();

        $response = $this->get(route('home'));
        $response->assertOk();
        $response->assertSee('orelli-logo-light');
        $response->assertSee('orelli-logo-dark');
        $response->assertSee('#FAF7F2');
        $response->assertSee(basename((string) $blend->image_url));
        $response->assertSee(basename((string) ($blend->gallery_images[0] ?? '')));
    }
}
