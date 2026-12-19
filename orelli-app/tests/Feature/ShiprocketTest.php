<?php

namespace Tests\Feature;

use App\Models\Blend;
use App\Models\Customer;
use App\Models\Order;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShiprocketTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'https://apiv2.shiprocket.in/v1/external';

    /**
     * @param  array<string, string>  $values
     */
    private function settings(array $values): void
    {
        foreach ($values as $key => $value) {
            SiteSetting::query()->updateOrCreate(['key' => $key], ['value' => $value, 'type' => 'text', 'group' => 'cart_policies', 'label' => $key, 'sort_order' => 900]);
        }
    }

    private function goLive(): void
    {
        $this->settings([
            'shiprocket_enabled' => '1', 'shiprocket_test_mode' => '0', 'shiprocket_default_state' => '',
            'shiprocket_email' => 'api@example.test', 'shiprocket_password' => 'pw', 'shiprocket_pickup_location' => 'Primary',
        ]);
        $this->actingAs(User::factory()->create());
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function order(array $attributes = []): Order
    {
        return Order::query()->create([
            'order_number' => 'ORL-1001', 'customer_name' => 'Asha Rao', 'customer_phone' => '+91 98765 43210',
            'shipping_address' => '1 Test Street', 'city' => 'Ghazipur', 'state' => 'Uttar Pradesh', 'pincode' => '233001',
            'payment_method' => 'COD', 'payment_status' => 'COD', 'status' => 'Processing (Express 1-2 Days)',
            'subtotal' => 998, 'discount_amount' => 100, 'beans_redeemed' => 50, 'shipping_fee' => 139, 'total_amount' => 987,
            'items_json' => [
                ['title' => 'Torino Cacao', 'variant' => '10 capsules', 'qty' => 1, 'price' => 499],
                ['title' => 'Custom 20-Capsule Pack', 'variant' => '10× Torino Cacao, 10× Nordic Biscotti', 'qty' => 1, 'price' => 499],
            ],
            ...$attributes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $create
     */
    private function fakeApi(array $create = ['order_id' => 161, 'shipment_id' => 151, 'status' => 'NEW', 'awb_code' => null], int $status = 200): void
    {
        Http::fake([
            self::API.'/auth/login' => Http::response(['token' => 'tok']),
            self::API.'/orders/create/adhoc' => Http::response($create, $status),
        ]);
    }

    public function test_order_is_sent_with_state_ten_digit_phone_and_the_exact_amount_to_collect(): void
    {
        $this->goLive();
        $this->fakeApi();
        $order = $this->order();
        $order->forceFill(['created_at' => '2026-12-18 20:00:00'])->save();

        $this->post("/admin/orders/{$order->id}/shiprocket")->assertSessionHas('success');

        Http::assertSent(function (Request $r): bool {
            if (! str_ends_with($r->url(), '/adhoc')) {
                return false;
            }
            $skus = array_column($r['order_items'], 'sku');

            return $r['billing_state'] === 'Uttar Pradesh'
                && $r['billing_phone'] === '9876543210'
                && $r['payment_method'] === 'COD'
                && $r['sub_total'] === 987
                && ! isset($r['total_discount'], $r['shipping_charges'])
                && $r['order_date'] === '2026-12-19 01:30'
                && str_contains($r['order_items'][1]['name'], '10× Nordic Biscotti')
                && count(array_unique($skus)) === 2
                && max(array_map('strlen', $skus)) <= 50;
        });
        $this->assertSame('161', $order->fresh()?->shiprocket_order_id);
    }

    public function test_old_order_without_state_needs_one_before_shipping(): void
    {
        $this->goLive();
        $this->fakeApi();
        $order = $this->order(['state' => null]);

        $this->post("/admin/orders/{$order->id}/shiprocket")->assertSessionHas('error');
        Http::assertNothingSent();

        $this->post("/admin/orders/{$order->id}/shiprocket", ['state' => 'Atlantis'])->assertSessionHasErrors('state');
        $this->post("/admin/orders/{$order->id}/shiprocket", ['state' => 'Bihar'])->assertSessionHas('success');
        $this->assertSame('Bihar', $order->fresh()?->state);
    }

    public function test_a_200_reply_without_an_order_id_is_reported_as_a_failure(): void
    {
        $this->goLive();
        $this->fakeApi(['message' => 'Wrong Pickup location entered.']);
        $order = $this->order();

        $this->post("/admin/orders/{$order->id}/shiprocket")
            ->assertSessionHas('error', fn (string $m): bool => str_contains($m, 'Wrong Pickup location'));
        $this->assertNull($order->fresh()?->shiprocket_order_id);
    }

    public function test_validation_details_are_shown(): void
    {
        $this->goLive();
        $this->fakeApi(['message' => 'Oops! Invalid Data.', 'errors' => ['billing_phone' => ['Phone is invalid.']]], 422);
        $order = $this->order();

        $this->post("/admin/orders/{$order->id}/shiprocket")
            ->assertSessionHas('error', fn (string $m): bool => str_contains($m, 'Phone is invalid.'));
    }

    public function test_an_expired_token_is_renewed_once(): void
    {
        $this->goLive();
        Http::fake([
            self::API.'/auth/login' => Http::sequence()->push(['token' => 'old'])->push(['token' => 'new']),
            self::API.'/orders/create/adhoc' => fn (Request $r) => $r->hasHeader('Authorization', 'Bearer new')
                ? Http::response(['order_id' => 5, 'shipment_id' => 6])
                : Http::response(['message' => 'Token has expired'], 401),
        ]);
        $order = $this->order();

        $this->post("/admin/orders/{$order->id}/shiprocket")->assertSessionHas('success');
        $this->assertSame('5', $order->fresh()?->shiprocket_order_id);
    }

    public function test_cancelled_order_cannot_be_shipped(): void
    {
        $this->goLive();
        $this->fakeApi();
        $order = $this->order(['status' => 'Cancelled']);

        $this->post("/admin/orders/{$order->id}/shiprocket")->assertSessionHas('error');
        Http::assertNothingSent();
    }

    public function test_webhook_address_is_allowed_by_shiprocket_and_matches_by_any_reference(): void
    {
        $this->assertDoesNotMatchRegularExpression('/shiprocket|kartrocket|sr|kr/', route('webhooks.courier', [], false));

        $this->settings(['shiprocket_webhook_token' => 'tok']);
        $order = $this->order(['shiprocket_order_id' => '348456385']);
        $headers = ['x-api-key' => 'tok'];

        $this->postJson('/webhooks/courier', ['order_id' => '1373900_150876814', 'current_status' => 'IN TRANSIT'], $headers)->assertOk()->assertJson(['ok' => false]);
        $this->postJson('/webhooks/courier', [
            'order_id' => '1373900_150876814', 'sr_order_id' => 348456385, 'awb' => '190414', 'courier_name' => 'Delhivery', 'current_status' => 'IN TRANSIT',
        ], $headers)->assertOk()->assertJson(['ok' => true]);

        $order->refresh();
        $this->assertSame('Shipped', $order->status);
        $this->assertSame('190414', $order->shiprocket_awb);
    }

    public function test_customer_cannot_cancel_after_the_courier_is_booked(): void
    {
        $customer = Customer::query()->create(['phone' => '9876543210', 'name' => 'Asha']);
        $order = $this->order(['customer_id' => $customer->id, 'shiprocket_order_id' => '161']);

        $this->withSession(['orelli_customer_id' => $customer->id])
            ->postJson("/storefront/auth/orders/{$order->order_number}/cancel")->assertStatus(422);
        $this->assertNotSame('Cancelled', $order->fresh()?->status);
    }

    public function test_checkout_needs_a_real_state_pin_and_mobile_number(): void
    {
        $this->seed(OrelliDataSeeder::class);
        $this->settings(['checkout_enable_cod' => '1']);
        $blend = Blend::query()->where('slug', 'torino-cacao')->firstOrFail();
        $payload = [
            'customer_name' => 'Asha', 'customer_phone' => '098765 43210', 'customer_email' => 'a@example.test',
            'shipping_address' => '1 Test Street', 'city' => 'Ghazipur', 'state' => 'Uttar Pradesh', 'pincode' => '233001', 'payment_method' => 'COD',
            'items' => [['title' => $blend->name, 'variant' => '10 capsules (One-time)', 'price' => 499, 'qty' => 1]],
        ];

        foreach (['state' => '', 'pincode' => '2330', 'customer_phone' => '12345'] as $field => $bad) {
            $this->postJson('/storefront/orders', [...$payload, $field => $bad])->assertJsonValidationErrors($field);
        }
        $this->postJson('/storefront/orders', $payload)->assertOk()->assertJsonPath('order.state', 'Uttar Pradesh');
    }
}
