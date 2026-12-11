<?php

namespace App\Services;

use App\Mail\InquiryReceivedMail;
use App\Mail\SmtpTestMail;
use App\Models\Inquiry;
use App\Models\SiteSetting;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Testing\Fakes\MailFake;
use Throwable;

/**
 * Emails website inquiries to the team through the SMTP server configured in
 * Admin > Website CMS > Email (SMTP). Inquiries are always stored in the database
 * first; email is a best-effort copy that never breaks the form.
 */
class InquiryMailer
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
        return (bool) ($this->settings['mail_enabled'] ?? false);
    }

    /**
     * Reasons the SMTP setup cannot send yet (empty when it is complete).
     *
     * @return list<string>
     */
    public function missingSettings(): array
    {
        $missing = [];
        if ($this->setting('smtp_host') === '') {
            $missing[] = 'SMTP Host';
        }
        if ((int) ($this->settings['smtp_port'] ?? 0) <= 0) {
            $missing[] = 'SMTP Port';
        }
        if ($this->fromAddress() === '') {
            $missing[] = 'From Email Address';
        }
        if ($this->recipients() === []) {
            $missing[] = 'Send Inquiries To';
        }

        return $missing;
    }

    /**
     * @return list<string>
     */
    public function recipients(): array
    {
        $list = preg_split('/[\s,;]+/', $this->setting('mail_notify_to')) ?: [];

        return array_values(array_unique(array_filter(
            array_map('trim', $list),
            fn (string $e): bool => filter_var($e, FILTER_VALIDATE_EMAIL) !== false,
        )));
    }

    /**
     * Sends the inquiry after the HTTP response has gone out, so a slow or
     * broken SMTP server never delays or fails the visitor's form.
     */
    public static function sendAfterResponse(Inquiry $inquiry): void
    {
        $id = $inquiry->id;
        dispatch(function () use ($id): void {
            $inquiry = Inquiry::query()->find($id);
            if ($inquiry) {
                (new self)->sendInquiry($inquiry);
            }
        })->afterResponse();
    }

    /**
     * @return bool true when the email was handed to the SMTP server
     */
    public function sendInquiry(Inquiry $inquiry): bool
    {
        if (! $this->isEnabled() || $this->missingSettings() !== []) {
            return false;
        }

        try {
            $this->send(new InquiryReceivedMail($inquiry, $this->fromAddress(), $this->fromName()), $this->recipients());

            return true;
        } catch (Throwable $e) {
            Log::warning('Inquiry email could not be sent', [
                'inquiry_id' => $inquiry->id,
                'ticket_no' => $inquiry->ticket_no,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Sends a test email right away and lets any SMTP error bubble up so the
     * admin sees exactly what is wrong.
     *
     * @throws Throwable
     */
    public function sendTest(): void
    {
        $this->send(new SmtpTestMail($this->fromAddress(), $this->fromName()), $this->recipients());
    }

    /**
     * @param  list<string>  $to
     */
    private function send(Mailable $mail, array $to): void
    {
        $this->mailer()->to($to)->send($mail);
    }

    private function mailer(): Mailer
    {
        // In tests (Mail::fake) use the fake mailer instead of opening a real connection.
        if (Mail::getFacadeRoot() instanceof MailFake) {
            return Mail::mailer();
        }

        $encryption = strtolower($this->setting('smtp_encryption'));
        $port = (int) ($this->settings['smtp_port'] ?? 587);

        return Mail::build([
            'transport' => 'smtp',
            'scheme' => ($encryption === 'ssl' || ($encryption === '' && $port === 465)) ? 'smtps' : 'smtp',
            'host' => $this->setting('smtp_host'),
            'port' => $port,
            'username' => $this->setting('smtp_username') ?: null,
            'password' => (string) ($this->settings['smtp_password'] ?? '') ?: null,
            'timeout' => 20,
        ]);
    }

    private function fromAddress(): string
    {
        $from = $this->setting('mail_from_address');
        if ($from === '' && filter_var($this->setting('smtp_username'), FILTER_VALIDATE_EMAIL)) {
            $from = $this->setting('smtp_username');
        }

        return filter_var($from, FILTER_VALIDATE_EMAIL) ? $from : '';
    }

    private function fromName(): string
    {
        return $this->setting('mail_from_name') ?: ($this->setting('brand_full_name') ?: 'Orelli Coffee');
    }

    private function setting(string $key): string
    {
        return trim((string) ($this->settings[$key] ?? ''));
    }
}
