<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppOtpTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, string>  $overrides
     */
    private function configure(array $overrides = []): void
    {
        $values = array_merge([
            'wa_otp_enabled' => '1',
            'wbjet_api_token' => 'wbjet-secret-token',
            'wa_otp_template' => 'orelli_otp',
            'wa_otp_language' => 'en_US',
            'wa_otp_copy_button' => '1',
            'wa_otp_test_phone' => '+91 90000 00022',
        ], $overrides);
        foreach ($values as $key => $value) {
            $this->assertSame(1, SiteSetting::query()->where('key', $key)->update(['value' => $value]), $key);
        }
    }

    public function test_otp_goes_out_on_whatsapp_and_logs_the_customer_in(): void
    {
        $this->configure();
        Http::fake(['app.wbjet.com/*' => Http::response(['statusCode' => 200, 'data' => ['success' => true]])]);

        $resp = $this->postJson(route('storefront.auth.send'), ['phone' => '9000000021'])->assertOk();
        $this->assertStringContainsString('WhatsApp', $resp->json('message'));
        $this->assertArrayNotHasKey('demo_otp', $resp->json());

        $otp = '';
        Http::assertSent(function (Request $request) use (&$otp): bool {
            $otp = (string) $request['template']['components'][0]['parameters'][0]['text'];

            return $request->url() === 'https://app.wbjet.com/api/send/template'
                && $request->hasHeader('Authorization', 'Bearer wbjet-secret-token')
                && $request['phone'] === '+919000000021'
                && $request['template']['name'] === 'orelli_otp'
                && $request['template']['language']['code'] === 'en_US'
                && $request['template']['components'][1]['type'] === 'button'
                && $request['template']['components'][1]['parameters'][0]['text'] === $otp;
        });
        $this->assertMatchesRegularExpression('/^\d{4}$/', $otp);
        $this->postJson(route('storefront.auth.verify'), ['phone' => '9000000021', 'otp' => $otp])->assertOk();
    }

    public function test_text_only_template_is_sent_without_the_button(): void
    {
        $this->configure(['wa_otp_copy_button' => '0']);
        Http::fake(['*' => Http::response(['statusCode' => 200, 'data' => ['success' => true]])]);

        $this->postJson(route('storefront.auth.send'), ['phone' => '9000000021'])->assertOk();

        Http::assertSent(fn (Request $r): bool => count($r['template']['components']) === 1);
    }

    public function test_customer_is_told_when_whatsapp_fails_and_never_sees_the_otp(): void
    {
        $this->configure();
        foreach ([
            Http::response(['statusCode' => 403, 'message' => 'Please renew'], 403),
            Http::response(['statusCode' => 200, 'data' => ['success' => false, 'message' => 'Template not found']]),
            Http::failedConnection(),
        ] as $i => $reply) {
            Http::swap(new Factory);
            Http::fake(['*' => $reply]);
            $phone = '900000003'.$i;
            $resp = $this->postJson(route('storefront.auth.send'), ['phone' => $phone])->assertStatus(502);
            $this->assertFalse($resp->json('ok'));
            $this->assertArrayNotHasKey('demo_otp', $resp->json());
            $this->assertStringNotContainsString('Template', $resp->json('message'));
            $this->assertNull(Customer::query()->where('phone', $phone)->value('otp_code'));
        }
    }

    public function test_production_without_any_otp_channel_does_not_claim_the_otp_was_sent(): void
    {
        $this->app['env'] = 'production';

        $this->withSession(['_token' => 't'])
            ->postJson(route('storefront.auth.send'), ['phone' => '9000000021'], ['X-CSRF-TOKEN' => 't'])
            ->assertStatus(503)
            ->assertJson(['ok' => false]);
    }

    public function test_admin_test_message_reports_success_and_the_exact_error(): void
    {
        $admin = User::factory()->create();
        $this->configure(['wa_otp_enabled' => '0']);

        Http::fakeSequence()
            ->push(['statusCode' => 200, 'data' => ['success' => true]])
            ->push(['error' => 'Unauthorized. Invalid Bearer Token.'], 401);

        $this->actingAs($admin)->post(route('admin.settings.test-whatsapp'))
            ->assertSessionHas('success', fn (string $m) => str_contains($m, '9000000022'));
        $this->actingAs($admin)->post(route('admin.settings.test-whatsapp'))
            ->assertSessionHas('error', fn (string $m) => str_contains($m, 'Invalid Bearer Token'));

        $this->configure(['wbjet_api_token' => '']);
        $this->actingAs($admin)->post(route('admin.settings.test-whatsapp'))
            ->assertSessionHas('error', fn (string $m) => str_contains($m, 'WbJet API Token'));
    }

    public function test_token_is_not_exposed_on_the_storefront(): void
    {
        $this->configure();

        $this->get('/')->assertOk()->assertDontSee('wbjet-secret-token')->assertSee('OTP on WhatsApp');
    }
}
