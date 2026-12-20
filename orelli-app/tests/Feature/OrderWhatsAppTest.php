<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\SiteSetting;
use App\Models\User;
use App\Models\WhatsAppMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrderWhatsAppTest extends TestCase
{
    use RefreshDatabase;

    /** @var list<array{template: string, phone: string, body: list<string>, button: string|null}> */
    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->setting('wbjet_api_token', 'wbjet-token');
        $this->setting('wa_team_phones', '90000 00091, +91 9000000092');
        Http::fake(function (Request $request) {
            if (! str_contains($request->url(), 'app.wbjet.com')) {
                return Http::response([], 404);
            }
            $parts = $request['template']['components'];
            $this->sent[] = [
                'template' => $request['template']['name'],
                'phone' => $request['phone'],
                'body' => array_column($parts[0]['parameters'], 'text'),
                'button' => $parts[1]['parameters'][0]['text'] ?? null,
            ];

            return Http::response(['statusCode' => 200, 'data' => ['success' => true]]);
        });
    }

    private function setting(string $key, string $value): void
    {
        $this->assertSame(1, SiteSetting::query()->where('key', $key)->update(['value' => $value]), $key);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function order(array $overrides = []): Order
    {
        $order = Order::withoutEvents(fn () => Order::query()->create(array_merge([
            'order_number' => 'ORL-261220-ABC123',
            'customer_name' => 'Asha  Verma',
            'customer_phone' => '+91 90000 00081',
            'shipping_address' => '1 Test Street',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'pincode' => '400001',
            'payment_method' => 'Razorpay (UPI)',
            'payment_status' => 'Paid',
            'subtotal' => 1365,
            'total_amount' => 1365,
            'status' => 'Processing (Express 1-2 Days)',
            'items_json' => [['title' => "Torino\nCacao", 'variant' => '10 capsules', 'qty' => 2, 'price' => 499]],
        ], $overrides)));

        return $order->refresh();
    }

    /**
     * @return list<string>
     */
    private function templates(): array
    {
        return array_column($this->sent, 'template');
    }

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_cod_checkout_confirms_to_the_customer_and_alerts_the_team(): void
    {
        SiteSetting::query()->updateOrCreate(['key' => 'checkout_enable_cod'], ['value' => '1', 'type' => 'boolean', 'group' => 'cart_policies', 'label' => 'COD']);
        $this->get('/')->assertOk();

        $this->postJson(route('storefront.orders'), [
            'customer_name' => 'Asha Verma',
            'customer_phone' => '9000000081',
            'customer_email' => 'asha@example.com',
            'shipping_address' => '1 Test Street',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'pincode' => '400001',
            'payment_method' => 'COD',
            'items' => [['title' => 'Torino Cacao', 'variant' => '10 pods (One-time)', 'price' => 499, 'qty' => 2]],
        ])->assertOk();

        $order = Order::query()->firstOrFail();
        $this->assertSame(['orelli_order_confirmed', 'orelli_new_order_alert', 'orelli_new_order_alert'], $this->templates());
        $this->assertSame('+919000000081', $this->sent[0]['phone']);
        $this->assertSame(['Asha', $order->order_number, '2 x Torino Cacao', '₹'.number_format($order->total_amount), 'Cash on delivery'], $this->sent[0]['body']);
        $this->assertSame(['+919000000091', '+919000000092'], [$this->sent[1]['phone'], $this->sent[2]['phone']]);
        $this->assertCount(7, $this->sent[1]['body']);
        $this->assertSame(2, $order->whatsappMessages()->where('status', WhatsAppMessage::SENT)->count());
    }

    public function test_online_order_is_confirmed_only_after_the_payment_is_verified_and_only_once(): void
    {
        foreach (['razorpay_key_id' => 'rzp_test_x', 'razorpay_key_secret' => 'secret'] as $key => $value) {
            SiteSetting::query()->updateOrCreate(['key' => $key], ['value' => $value, 'type' => 'text', 'group' => 'cart_policies', 'label' => $key]);
        }
        $order = $this->order(['payment_status' => 'Awaiting Payment', 'status' => 'Awaiting Razorpay Payment', 'razorpay_order_id' => 'order_1']);
        $payload = [
            'order_number' => $order->order_number,
            'razorpay_order_id' => 'order_1',
            'razorpay_payment_id' => 'pay_1',
            'razorpay_signature' => hash_hmac('sha256', 'order_1|pay_1', 'secret'),
        ];

        $this->postJson(route('storefront.razorpay.verify'), $payload)->assertOk();
        $this->postJson(route('storefront.razorpay.verify'), $payload)->assertOk();

        $this->assertSame(['orelli_order_confirmed', 'orelli_new_order_alert', 'orelli_new_order_alert'], $this->templates());
        $this->assertSame('Paid', $this->sent[0]['body'][4]);
        $this->assertSame('2 x Torino Cacao', $this->sent[0]['body'][2]);
    }

    public function test_courier_webhook_sends_shipped_out_for_delivery_and_delivered_once_each(): void
    {
        $this->setting('wa_team_phones', '');
        SiteSetting::query()->updateOrCreate(['key' => 'shiprocket_webhook_token'], ['value' => 'hook', 'type' => 'text', 'group' => 'cart_policies', 'label' => 'x']);
        $order = $this->order(['shiprocket_order_id' => '555', 'shiprocket_status' => 'NEW']);

        foreach (['PICKED UP', 'IN TRANSIT', 'OUT FOR DELIVERY', 'UNDELIVERED', 'OUT FOR DELIVERY', 'DELIVERED', 'DELIVERED'] as $status) {
            $this->postJson('/webhooks/courier', ['order_id' => $order->order_number, 'current_status' => $status, 'awb' => 'AWB99', 'courier_name' => 'Delhivery'], ['x-api-key' => 'hook'])->assertOk();
        }

        $this->assertSame(['orelli_order_shipped', 'orelli_out_for_delivery', 'orelli_order_delivered'], $this->templates());
        $this->assertSame(['Asha', $order->order_number, 'Delhivery', 'AWB99'], $this->sent[0]['body']);
        $this->assertSame($order->order_number, $this->sent[0]['button']);
        $this->assertNull($this->sent[1]['button']);
        $this->get('/track/'.$order->order_number)->assertRedirect('https://shiprocket.co/tracking/AWB99');
        $this->get('/track/ORL-NOPE')->assertRedirect('/#account');
    }

    public function test_admin_changes_send_messages_but_test_shipments_and_shiprocket_cancels_do_not(): void
    {
        $this->setting('wa_team_phones', '');
        $admin = $this->admin();
        $a = $this->order(['order_number' => 'ORL-A']);
        $b = $this->order(['order_number' => 'ORL-B']);
        $unpaid = $this->order(['order_number' => 'ORL-C', 'payment_status' => 'Awaiting Payment']);

        $this->actingAs($admin)->patch(route('admin.orders.status', $a), ['status' => $a->status, 'notes' => 'call first'])->assertRedirect();
        $this->assertSame([], $this->templates());

        $this->actingAs($admin)->patch(route('admin.orders.bulk-status'), ['ids' => [$a->id, $b->id], 'status' => 'Shipped'])->assertRedirect();
        $this->assertSame(['orelli_order_shipped', 'orelli_order_shipped'], $this->templates());
        $this->assertSame('Our courier partner', $this->sent[0]['body'][2]);

        $a->refresh()->update(['status' => 'Cancelled']);
        $this->app->terminate();
        $this->assertSame('orelli_order_cancelled', $this->templates()[2] ?? null);

        $unpaid->update(['status' => 'Cancelled']);
        $b->refresh()->update(['status' => 'Cancelled', 'shiprocket_status' => 'CANCELED']);
        $test = $this->order(['order_number' => 'ORL-D', 'shiprocket_order_id' => 'SR-TEST-1']);
        $test->update(['status' => 'Delivered', 'shiprocket_status' => 'DELIVERED']);
        $this->app->terminate();
        $this->assertCount(3, $this->sent);
    }

    public function test_customer_cancel_sends_the_cancelled_message(): void
    {
        $this->setting('wa_team_phones', '');
        $customer = Customer::query()->create(['phone' => '9000000081', 'name' => 'Asha', 'beans_balance' => 0]);
        $order = $this->order(['customer_id' => $customer->id]);

        $this->withSession(['orelli_customer_id' => $customer->id])
            ->postJson(route('storefront.auth.orders.cancel', $order->order_number))->assertOk();

        $this->assertSame(['orelli_order_cancelled'], $this->templates());
        $this->assertSame(['Asha', $order->order_number, '₹1,365'], $this->sent[0]['body']);
    }

    public function test_unapproved_template_never_breaks_the_order_and_the_reason_is_kept(): void
    {
        $this->setting('wa_team_phones', '');
        Http::swap(new Factory);
        Http::fake(['*' => Http::response(['statusCode' => 400, 'message' => 'Template not approved'], 400)]);
        $order = $this->order();

        $this->actingAs($this->admin())->patch(route('admin.orders.status', $order), ['status' => 'Shipped'])->assertSessionHas('success');

        $message = $order->whatsappMessages()->firstOrFail();
        $this->assertSame([WhatsAppMessage::FAILED, 'Template not approved'], [$message->status, $message->error]);
        $this->actingAs($this->admin())->get(route('admin.orders'))->assertOk()
            ->assertInertia(fn ($page) => $page->where('orders.data.0.whatsapp_messages.0.error', 'Template not approved'));
    }

    public function test_nothing_is_sent_when_switched_off_or_without_a_token(): void
    {
        $order = $this->order();
        $this->setting('wa_order_shipped_enabled', '0');
        $order->update(['status' => 'Shipped']);
        $this->app->terminate();
        $this->setting('wbjet_api_token', '');
        $order->update(['status' => 'Delivered']);
        $this->app->terminate();

        $this->assertSame([], $this->sent);
        $this->assertSame(0, WhatsAppMessage::query()->count());
    }

    public function test_admin_can_send_samples_of_every_message(): void
    {
        $this->setting('wa_otp_test_phone', '9000000077');

        $this->actingAs($this->admin())->post(route('admin.settings.test-whatsapp-orders'))
            ->assertSessionHas('success', fn (string $m) => str_contains($m, 'all 6'));

        $this->assertSame(['+919000000077'], array_values(array_unique(array_column($this->sent, 'phone'))));
        $this->assertSame([5, 4, 2, 2, 3, 7], array_map(fn (array $s): int => count($s['body']), $this->sent));
        $this->assertSame(0, WhatsAppMessage::query()->count());
    }
}
