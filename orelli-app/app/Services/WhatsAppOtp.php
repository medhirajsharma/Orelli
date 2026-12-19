<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Sends the customer login OTP on WhatsApp with a Meta-approved template through WbJet
 * (https://app.wbjet.com/swagger), configured in Admin > Website CMS > WhatsApp OTP.
 */
class WhatsAppOtp
{
    private const SEND_URL = 'https://app.wbjet.com/api/send/template';

    /** @var array<string, mixed> */
    private array $settings;

    /**
     * @param  array<string, mixed>|null  $settings
     */
    public function __construct(?array $settings = null)
    {
        $this->settings = $settings ?? SiteSetting::allMap();
    }

    public function isEnabled(): bool
    {
        return (bool) ($this->settings['wa_otp_enabled'] ?? false);
    }

    /**
     * @return list<string>
     */
    public function missingSettings(): array
    {
        $required = [
            'wbjet_api_token' => 'WbJet API Token',
            'wa_otp_template' => 'OTP Template Name',
            'wa_otp_language' => 'Template Language Code',
        ];

        return array_values(array_filter(
            $required,
            fn (string $key): bool => $this->setting($key) === '',
            ARRAY_FILTER_USE_KEY,
        ));
    }

    public function testPhone(): string
    {
        $digits = (string) preg_replace('/\D/', '', $this->setting('wa_otp_test_phone'));

        return strlen($digits) >= 10 ? substr($digits, -10) : '';
    }

    /**
     * @param  string  $phone  10-digit Indian mobile number
     *
     * @throws RuntimeException with the reason when WbJet did not accept the message
     */
    public function send(string $phone, string $otp): void
    {
        $missing = $this->missingSettings();
        if ($missing !== []) {
            throw new RuntimeException('Please fill: '.implode(', ', $missing).'.');
        }

        $code = [['type' => 'text', 'text' => $otp]];
        $components = [['type' => 'body', 'parameters' => $code]];
        // Meta's Authentication templates have a "Copy code" button that needs the code as well.
        if ((bool) ($this->settings['wa_otp_copy_button'] ?? true)) {
            $components[] = ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => $code];
        }

        try {
            $response = Http::withToken($this->setting('wbjet_api_token'))
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->post(self::SEND_URL, [
                    'phone' => '+91'.$phone,
                    'template' => [
                        'name' => $this->setting('wa_otp_template'),
                        'language' => ['code' => $this->setting('wa_otp_language')],
                        'components' => $components,
                    ],
                ]);
        } catch (ConnectionException) {
            throw new RuntimeException('Could not connect to WbJet.');
        }

        // WbJet can answer HTTP 200 and still report a failure inside the body.
        if ($response->successful()
            && (int) $response->json('statusCode', 200) < 400
            && $response->json('success') !== false
            && $response->json('data.success') !== false) {
            return;
        }

        $reason = 'Unexpected reply from WbJet (HTTP '.$response->status().').';
        foreach (['data.message', 'data.error.message', 'data.error', 'message', 'error.message', 'error'] as $path) {
            $value = $response->json($path);
            if (is_string($value) && $value !== '') {
                $reason = $value;
                break;
            }
        }
        $errors = $response->json('errors');
        if (is_array($errors) && $errors !== []) {
            $reason .= ' '.json_encode($errors, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        throw new RuntimeException(Str::limit(str_replace($otp, '****', $reason), 300));
    }

    private function setting(string $key): string
    {
        return trim((string) ($this->settings[$key] ?? ''));
    }
}
