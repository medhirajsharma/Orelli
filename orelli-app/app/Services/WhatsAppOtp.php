<?php

namespace App\Services;

use App\Models\SiteSetting;
use RuntimeException;

/**
 * Sends the customer login OTP on WhatsApp with a Meta-approved template through WbJet
 * (https://app.wbjet.com/swagger), configured in Admin > Website CMS > WhatsApp OTP.
 */
class WhatsAppOtp
{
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

        try {
            (new WbJet($this->setting('wbjet_api_token')))->sendTemplate(
                $phone,
                $this->setting('wa_otp_template'),
                $this->setting('wa_otp_language'),
                [$otp],
                // Meta's Authentication templates have a "Copy code" button that needs the code as well.
                (bool) ($this->settings['wa_otp_copy_button'] ?? true) ? $otp : null,
            );
        } catch (RuntimeException $e) {
            throw new RuntimeException(str_replace($otp, '****', $e->getMessage()));
        }
    }

    private function setting(string $key): string
    {
        return trim((string) ($this->settings[$key] ?? ''));
    }
}
