<?php

namespace Tests\Feature;

use App\Models\Blend;
use App\Models\Coupon;
use App\Models\Faq;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Origin;
use App\Models\QuizQuestion;
use App\Models\SiteSetting;
use App\Models\Subscription;
use App\Models\User;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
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
                    // Classic hero (no slider) shows hero_title_line.
                    'hero_slides_json' => '[]',
                    'hero_title_line' => 'Mumbai Artisanal Espresso,',
                    'free_shipping_threshold' => '799',
                    'subscription_discount_percent' => '15',
                    'subscription_group_discount_percent' => '12',
                    'subscription_builder_discount_percent' => '18',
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
        $response->assertSee('Subscribe & Save 18%');
        $response->assertSee('subGroupPct: 12', false);
        $response->assertSee('subBuilderPct: 18', false);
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
            ->assertJson(['ok' => true, 'valid' => true, 'discount_percent' => 10]);

        // Place order (guest, Cash on Delivery — online payment requires Razorpay keys)
        SiteSetting::updateOrCreate(['key' => 'checkout_enable_cod'], ['value' => '1']);
        $orderResp = $this->postJson(route('storefront.orders'), [
            'customer_name' => 'Aarav Sharma',
            'customer_phone' => '9876543210',
            'customer_email' => 'aarav@example.com',
            'shipping_address' => '12 Bandra West',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'pincode' => '400050',
            'payment_method' => 'COD',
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

        // Phone lookup requires an OTP-authenticated session
        $this->postJson(route('storefront.auth.lookup'), ['phone' => '9876543210'])
            ->assertUnauthorized();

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

    public function test_customer_otp_login_cart_account_isolation_and_razorpay_checkout(): void
    {
        $this->seed(OrelliDataSeeder::class);
        $admin = User::factory()->create();

        // Configure Razorpay test keys via Admin CMS
        $this->actingAs($admin)
            ->post(route('admin.settings.update'), [
                'settings' => [
                    'razorpay_enabled' => true,
                    'razorpay_key_id' => 'rzp_test_123456',
                    'razorpay_key_secret' => 'rzp_secret_987654',
                ],
            ])
            ->assertRedirect();

        // Log out admin so we act strictly as a storefront customer
        $this->post(route('logout'));

        // 1. Send OTP to customer mobile
        $otpResp = $this->postJson(route('storefront.auth.send'), ['phone' => '9876501234']);
        $otpResp->assertOk()->assertJson(['ok' => true]);
        $demoOtp = (string) $otpResp->json('demo_otp');
        $this->assertSame(4, strlen($demoOtp));

        // Wrong OTP fails
        $this->postJson(route('storefront.auth.verify'), [
            'phone' => '9876501234',
            'otp' => '0000',
        ])->assertStatus(422);

        // Correct OTP succeeds & merges guest cart into DB
        $verifyResp = $this->postJson(route('storefront.auth.verify'), [
            'phone' => '9876501234',
            'otp' => $demoOtp,
            'guest_cart' => [
                ['id' => 'blend-torino-10', 'title' => 'Torino Cacao', 'variant' => '10 pods', 'price' => 499, 'qty' => 2, 'color' => '#154734', 'isSub' => false],
            ],
        ]);
        $verifyResp->assertOk()
            ->assertJson(['ok' => true])
            ->assertJsonCount(1, 'cart');

        // Ensure storefront customer session NEVER enters Admin Vue panel
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        // Customer updates saved profile & cart in DB
        $this->postJson(route('storefront.auth.profile'), [
            'name' => 'Rohan Mehta',
            'email' => 'rohan@example.com',
            'shipping_address' => '42 Carter Road, Bandra',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'pincode' => '400050',
        ])->assertOk();

        // Razorpay Order creation & signature verification
        Http::fake([
            'https://api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_RzpTest999',
                'amount' => 99800,
                'currency' => 'INR',
            ], 200),
        ]);

        $placeResp = $this->postJson(route('storefront.orders'), [
            'customer_name' => 'Rohan Mehta',
            'customer_phone' => '9876501234',
            'customer_email' => 'rohan@example.com',
            'shipping_address' => '42 Carter Road, Bandra',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'pincode' => '400050',
            'payment_method' => 'UPI',
            'items' => [
                ['title' => 'Torino Cacao', 'variant' => '10 pods', 'price' => 499, 'qty' => 2],
            ],
        ]);

        $placeResp->assertOk()
            ->assertJson([
                'ok' => true,
                'requires_razorpay' => true,
            ]);

        $orderNumber = (string) $placeResp->json('order_number');
        $rzpPayId = 'pay_RzpSuccess777';
        $sig = hash_hmac('sha256', 'order_RzpTest999|'.$rzpPayId, 'rzp_secret_987654');

        $this->postJson(route('storefront.razorpay.verify'), [
            'order_number' => $orderNumber,
            'razorpay_order_id' => 'order_RzpTest999',
            'razorpay_payment_id' => $rzpPayId,
            'razorpay_signature' => $sig,
        ])->assertOk()->assertJson([
            'ok' => true,
            'payment_status' => 'Paid',
            'razorpay_payment_id' => $rzpPayId,
        ]);

        // Verify Account endpoint returns the paid order, +10 beans (160), and cleared cart
        $this->getJson(route('storefront.auth.me'))
            ->assertOk()
            ->assertJson(['authenticated' => true])
            ->assertJsonPath('customer.beans_balance', 160)
            ->assertJsonCount(1, 'orders')
            ->assertJsonCount(0, 'cart');

        // Confirm storefront HTML NEVER leaks razorpay_key_secret
        $this->get(route('home'))->assertDontSee('rzp_secret_987654');
    }

    public function test_admin_orders_inquiries_and_menus_support_pagination_filters_export_and_invoice(): void
    {
        $this->seed(OrelliDataSeeder::class);
        $user = User::factory()->create();

        // Create 18 orders so pagination, search, status, bulk-update & CSV export are exercised
        $createdOrders = [];
        for ($i = 1; $i <= 18; $i++) {
            $createdOrders[] = Order::query()->create([
                'order_number' => sprintf('ORL-BULK-%03d', $i),
                'customer_name' => $i === 1 ? 'Zoya Khan' : 'Customer '.$i,
                'customer_phone' => sprintf('98000000%02d', $i),
                'customer_email' => "cust{$i}@example.com",
                'shipping_address' => "{$i} MG Road",
                'city' => $i === 1 ? 'Pune' : 'Mumbai',
                'pincode' => '400001',
                'payment_method' => $i % 2 === 0 ? 'cod' : 'upi',
                'payment_status' => $i % 2 === 0 ? 'COD' : 'Paid',
                'subtotal' => 499,
                'discount_amount' => 0,
                'shipping_fee' => 0,
                'total_amount' => 499,
                'status' => $i <= 5 ? 'Delivered' : 'Processing (Express 1-2 Days)',
                'items_json' => [
                    ['title' => 'Torino Cacao', 'variant' => '10 pods', 'qty' => 1, 'price' => 499, 'isSub' => true],
                ],
            ]);
        }

        // Paginated orders with search + status filter
        $this->actingAs($user)
            ->get(route('admin.orders', ['per_page' => 10, 'status' => 'Delivered']))
            ->assertOk()
            ->assertSee('Zoya Khan');

        $this->actingAs($user)
            ->get(route('admin.orders', ['search' => 'Zoya']))
            ->assertOk()
            ->assertSee('ORL-BULK-001');

        // Bulk status update
        $this->actingAs($user)
            ->patch(route('admin.orders.bulk-status'), [
                'ids' => [$createdOrders[6]->id, $createdOrders[7]->id],
                'status' => 'Dispatched',
            ])
            ->assertRedirect();

        $this->assertSame('Dispatched', $createdOrders[6]->fresh()?->status);
        $this->assertSame('Dispatched', $createdOrders[7]->fresh()?->status);

        // Printable Invoice
        $this->actingAs($user)
            ->get(route('admin.orders.invoice', $createdOrders[0]))
            ->assertOk()
            ->assertSee('INV-ORL-BULK-001')
            ->assertSee('Zoya Khan')
            ->assertSee('Torino Cacao');

        // CSV Export streaming
        $csvResponse = $this->actingAs($user)->get(route('admin.orders.export', ['search' => 'Zoya']));
        $csvResponse->assertOk();
        $csv = $csvResponse->streamedContent();
        $this->assertStringContainsString('ORL-BULK-001', $csv);
        $this->assertStringContainsString('Zoya Khan', $csv);

        // Inquiries filter, bulk update & export
        $inq = Inquiry::query()->create([
            'type' => 'corporate',
            'ticket_no' => 'CORP-901',
            'name' => 'Rohan Mehta',
            'company' => 'Cafe Roastery',
            'email' => 'rohan@roastery.in',
            'monthly_requirement' => '500 capsules',
            'status' => 'New',
        ]);

        $this->actingAs($user)
            ->get(route('admin.inquiries', ['type' => 'corporate', 'search' => 'Roastery']))
            ->assertOk()
            ->assertSee('CORP-901');

        $this->actingAs($user)
            ->patch(route('admin.inquiries.bulk-status'), [
                'ids' => [$inq->id],
                'status' => 'Resolved',
            ])
            ->assertRedirect();

        $this->assertSame('Resolved', $inq->fresh()?->status);

        $inqCsv = $this->actingAs($user)->get(route('admin.inquiries.export'))->streamedContent();
        $this->assertStringContainsString('CORP-901', $inqCsv);

        // Other Admin menus render with pagination & search filters
        $this->actingAs($user)->get(route('admin.blends', ['search' => 'Torino', 'per_page' => 10]))->assertOk();
        $this->actingAs($user)->get(route('admin.origins', ['status' => 'active', 'per_page' => 10]))->assertOk();
        $this->actingAs($user)->get(route('admin.faqs', ['category' => 'subs', 'per_page' => 10]))->assertOk();
        $this->actingAs($user)->get(route('admin.coupons', ['search' => 'WELCOME', 'per_page' => 10]))->assertOk();
        $this->actingAs($user)->get(route('admin.quiz', ['search' => 'q1', 'per_page' => 10]))->assertOk();
    }

    public function test_customer_account_orders_invoice_subscriptions_and_address_book(): void
    {
        $this->seed(OrelliDataSeeder::class);

        $otpSend = $this->postJson(route('storefront.auth.send'), ['phone' => '9795164872'])->assertOk();
        $code = (string) $otpSend->json('demo_otp');

        $this->postJson(route('storefront.auth.verify'), [
            'phone' => '9795164872',
            'otp' => $code,
        ])->assertOk()->assertJson(['ok' => true]);

        // Verify COD is disabled by default on storefront UI and blocked on order endpoint
        $this->get(route('home'))->assertDontSee('Cash on Del.');
        $this->postJson(route('storefront.orders'), [
            'customer_name' => 'Dhiraj Sharma',
            'customer_phone' => '9795164872',
            'customer_email' => 'dhiraj@example.com',
            'shipping_address' => 'Mugalpura Markinganj',
            'city' => 'Ghazipur',
            'state' => 'Maharashtra',
            'pincode' => '233001',
            'payment_method' => 'COD',
            'items' => [['title' => 'Lisboa Glaze', 'price' => 499, 'qty' => 1]],
        ])->assertStatus(422)->assertJson(['ok' => false]);

        // Place an order containing a subscription item as an authenticated customer (COD enabled)
        SiteSetting::updateOrCreate(['key' => 'checkout_enable_cod'], ['value' => '1']);
        $orderResp = $this->postJson(route('storefront.orders'), [
            'customer_name' => 'Dhiraj Sharma',
            'customer_phone' => '9795164872',
            'customer_email' => 'dhiraj@example.com',
            'shipping_address' => 'Mugalpura Markinganj',
            'city' => 'Ghazipur',
            'state' => 'Maharashtra',
            'pincode' => '233001',
            'payment_method' => 'COD',
            'items' => [
                [
                    'title' => 'Lisboa Glaze',
                    'variant' => '10 pods (6/13 Intensity) (Every 4 weeks • 10% Off)',
                    'price' => 449,
                    'qty' => 2,
                    'isSub' => true,
                    'subFreq' => 'Every 4 weeks',
                ],
            ],
        ])->assertOk()->assertJson(['ok' => true]);

        $orderNumber = (string) $orderResp->json('order_number');
        $this->assertNotEmpty($orderNumber);

        // Customer ME endpoint returns full order details, address book, and hydrated subscription
        $me = $this->getJson(route('storefront.auth.me'))
            ->assertOk()
            ->assertJsonPath('orders.0.id', $orderNumber)
            ->assertJsonPath('orders.0.city', 'Ghazipur')
            ->assertJsonPath('orders.0.can_cancel', true);

        $subId = (string) $me->json('customer.subscriptions.0.id');
        $this->assertNotEmpty($subId);

        // Save secondary Office address
        $this->postJson(route('storefront.auth.addresses.save'), [
            'label' => 'Office',
            'name' => 'Dhiraj Sharma',
            'phone' => '9795164872',
            'address_line' => 'Bandra Kurla Complex',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'pincode' => '400051',
            'is_default' => false,
        ])->assertOk()->assertJsonCount(2, 'customer.addresses');

        // Pause & update frequency on subscription
        $this->postJson(route('storefront.auth.subscriptions.update'), [
            'id' => $subId,
            'status' => 'Paused',
            'frequency' => 'Every 2 weeks',
        ])
            ->assertOk()
            ->assertJsonPath('customer.subscriptions.0.status', 'Paused')
            ->assertJsonPath('customer.subscriptions.0.frequency', 'Every 2 weeks');

        // Customer can view printable invoice scoped strictly to their own storefront account
        $this->get(route('storefront.orders.invoice', ['orderNumber' => $orderNumber]))
            ->assertOk()
            ->assertSee('INV-'.$orderNumber)
            ->assertSee('Dhiraj Sharma')
            ->assertSee('Lisboa Glaze')
            ->assertSee('Back to My Account');

        // Another guest/unauthenticated session cannot view customer's invoice
        $this->postJson(route('storefront.auth.logout'))->assertOk();
        $this->get(route('storefront.orders.invoice', ['orderNumber' => $orderNumber]))->assertForbidden();

        // Re-auth and verify Skip Next Delivery + Order cancellation -> cancels order and linked subscription
        $otp2 = (string) $this->postJson(route('storefront.auth.send'), ['phone' => '9795164872'])->json('demo_otp');
        $this->postJson(route('storefront.auth.verify'), ['phone' => '9795164872', 'otp' => $otp2])->assertOk();

        $this->postJson(route('storefront.auth.subscriptions.update'), [
            'id' => $subId,
            'action' => 'skip',
        ])
            ->assertOk()
            ->assertJsonPath('customer.subscriptions.0.status', 'Active')
            ->assertJsonCount(4, 'customer.subscriptions.0.upcoming_dates');

        $this->postJson(route('storefront.auth.orders.cancel', ['orderNumber' => $orderNumber]), [
            'reason' => 'Changed delivery city',
        ])
            ->assertOk()
            ->assertJsonPath('orders.0.status', 'Cancelled')
            ->assertJsonPath('customer.subscriptions.0.status', 'Cancelled');
    }

    public function test_admin_subscription_dispatch_schedule_management_and_cycle_generation(): void
    {
        $this->seed(OrelliDataSeeder::class);
        $admin = User::factory()->create();

        // Place a real subscription order via OTP-logged customer
        $otp = (string) $this->postJson(route('storefront.auth.send'), ['phone' => '9811122233'])->json('demo_otp');
        $this->postJson(route('storefront.auth.verify'), ['phone' => '9811122233', 'otp' => $otp])->assertOk();

        SiteSetting::updateOrCreate(['key' => 'checkout_enable_cod'], ['value' => '1']);
        $this->postJson(route('storefront.orders'), [
            'customer_name' => 'Kabir Rao',
            'customer_phone' => '9811122233',
            'customer_email' => 'kabir@example.com',
            'shipping_address' => '22 Indiranagar',
            'city' => 'Bengaluru',
            'state' => 'Maharashtra',
            'pincode' => '560038',
            'payment_method' => 'COD',
            'items' => [
                [
                    'title' => 'Torino Cacao',
                    'variant' => '10 capsules (10/13 Intensity) (Every 3 weeks • 10% Off)',
                    'price' => 449,
                    'qty' => 1,
                    'isSub' => true,
                    'subFreq' => 'Every 3 weeks',
                ],
            ],
        ])->assertOk();

        $sub = Subscription::query()->where('customer_name', 'Kabir Rao')->firstOrFail();
        $this->assertSame(21, $sub->interval_days);
        $this->assertSame('Active', $sub->status);

        // Set next_dispatch_date to today so it appears in Due Today queue
        $sub->update(['next_dispatch_date' => now('Asia/Kolkata')->format('Y-m-d')]);

        // Guest cannot access admin subscriptions schedule
        $this->get(route('admin.subscriptions'))->assertRedirect(route('login'));

        // Admin views dispatch schedule & Due Today queue
        $this->actingAs($admin)
            ->get(route('admin.subscriptions', ['queue' => 'due_today', 'search' => 'Kabir']))
            ->assertOk()
            ->assertSee('Kabir Rao')
            ->assertSee('Torino Cacao');

        // Export Packing CSV
        $csv = $this->actingAs($admin)
            ->get(route('admin.subscriptions.export', ['queue' => 'due_today']))
            ->streamedContent();
        $this->assertStringContainsString('Kabir Rao', $csv);
        $this->assertStringContainsString('Every 3 weeks', $csv);

        // Dispatch Cycle generates real refill order & advances next_dispatch_date by +21 days
        $beforeOrdersCount = Order::query()->count();
        $this->actingAs($admin)
            ->post(route('admin.subscriptions.dispatch', $sub))
            ->assertRedirect();

        $this->assertSame($beforeOrdersCount + 1, Order::query()->count());
        $sub->refresh();
        $this->assertSame(2, $sub->total_dispatches);
        $this->assertSame(now('Asia/Kolkata')->addDays(21)->format('Y-m-d'), $sub->next_dispatch_date->format('Y-m-d'));

        // Skip Cycle advances +21 more days
        $this->actingAs($admin)->patch(route('admin.subscriptions.skip', $sub))->assertRedirect();
        $this->assertSame(now('Asia/Kolkata')->addDays(42)->format('Y-m-d'), $sub->fresh()?->next_dispatch_date->format('Y-m-d'));

        // Admin bulk status update
        $this->actingAs($admin)
            ->patch(route('admin.subscriptions.bulk-status'), [
                'ids' => [$sub->id],
                'status' => 'Paused',
            ])
            ->assertRedirect();

        $this->assertSame('Paused', $sub->fresh()?->status);
    }

    public function test_checkout_ignores_tampered_client_prices_and_recomputes_from_db(): void
    {
        $this->seed(OrelliDataSeeder::class);
        SiteSetting::updateOrCreate(['key' => 'checkout_enable_cod'], ['value' => '1']);

        $res = $this->postJson(route('storefront.orders'), [
            'customer_name' => 'Tamper Tester',
            'customer_phone' => '9876543210',
            'customer_email' => 'tamper@orelli.test',
            'shipping_address' => '123 Espresso Lane',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'pincode' => '400001',
            'payment_method' => 'COD',
            'items' => [
                [
                    'title' => 'Torino Cacao',
                    'variant' => '10 pods (10/13 Intensity) (One-time)',
                    'price' => 1, // Tampered client price!
                    'qty' => 2,
                    'isSub' => false,
                ],
            ],
        ]);

        $res->assertOk();
        // Torino Cacao is ₹499 × 2 = ₹998 (>= ₹899 free shipping threshold => ₹0 shipping)
        $order = Order::query()->where('order_number', $res->json('order_number'))->firstOrFail();
        $this->assertSame(998, $order->total_amount);
        $this->assertSame(499, $order->items_json[0]['price']);
    }
}
