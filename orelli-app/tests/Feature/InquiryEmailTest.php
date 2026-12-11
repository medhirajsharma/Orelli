<?php

namespace Tests\Feature;

use App\Mail\InquiryReceivedMail;
use App\Mail\SmtpTestMail;
use App\Models\Inquiry;
use App\Models\SiteSetting;
use App\Models\User;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class InquiryEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OrelliDataSeeder::class);
    }

    private function configureSmtp(array $overrides = []): void
    {
        $values = array_merge([
            'mail_enabled' => '1',
            'mail_notify_to' => 'team@orelli.test, sales@orelli.test',
            'mail_from_address' => 'no-reply@orelli.test',
            'mail_from_name' => 'Orelli Website',
            'smtp_host' => 'smtp.orelli.test',
            'smtp_port' => '587',
            'smtp_encryption' => 'tls',
            'smtp_username' => 'no-reply@orelli.test',
            'smtp_password' => 'secret',
        ], $overrides);
        foreach ($values as $key => $value) {
            SiteSetting::query()->where('key', $key)->update(['value' => $value]);
        }
    }

    private function contact(): array
    {
        return [
            'name' => 'Asha Rao',
            'phone' => '9876543210',
            'email' => 'asha@example.com',
            'message' => "Do you deliver to Pune?\nNeed 100 capsules.",
        ];
    }

    public function test_email_settings_exist_in_their_own_admin_tab(): void
    {
        foreach (['mail_enabled', 'mail_notify_to', 'smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username', 'smtp_password', 'mail_from_address'] as $key) {
            $this->assertSame('email', SiteSetting::query()->where('key', $key)->value('group'), $key);
        }
    }

    public function test_contact_inquiry_is_saved_and_emailed_to_every_recipient(): void
    {
        Mail::fake();
        $this->configureSmtp();

        $this->postJson(route('storefront.inquiries'), $this->contact())->assertOk()->assertJson(['ok' => true]);

        $inquiry = Inquiry::query()->where('type', 'contact')->firstOrFail();
        $this->assertSame('Asha Rao', $inquiry->name);

        Mail::assertSent(InquiryReceivedMail::class, function (InquiryReceivedMail $mail) use ($inquiry) {
            $html = $mail->render();

            return $mail->hasTo('team@orelli.test')
                && $mail->hasTo('sales@orelli.test')
                && $mail->hasFrom('no-reply@orelli.test')
                && $mail->hasReplyTo('asha@example.com')
                && str_contains($mail->envelope()->subject, $inquiry->ticket_no)
                && str_contains($html, 'Do you deliver to Pune?')
                && str_contains($html, '9876543210');
        });
    }

    public function test_corporate_quote_is_emailed_too(): void
    {
        Mail::fake();
        $this->configureSmtp();

        $this->postJson(route('storefront.corporate'), [
            'company' => 'Acme Offices',
            'email' => 'buyer@acme.test',
            'phone' => '9000000000',
            'monthly_requirement' => '1,000+ capsules / month',
        ])->assertOk();

        Mail::assertSent(InquiryReceivedMail::class, fn (InquiryReceivedMail $m) => str_contains($m->envelope()->subject, 'Acme Offices')
            && str_contains($m->render(), '1,000+ capsules / month'));
    }

    public function test_nothing_is_emailed_when_switched_off_or_incomplete_but_inquiry_is_still_saved(): void
    {
        Mail::fake();
        $this->configureSmtp(['mail_enabled' => '0']);
        $this->postJson(route('storefront.inquiries'), $this->contact())->assertOk();

        $this->configureSmtp(['smtp_host' => '']);
        $this->postJson(route('storefront.inquiries'), $this->contact())->assertOk();

        Mail::assertNothingSent();
        $this->assertSame(2, Inquiry::query()->where('type', 'contact')->count());
    }

    public function test_broken_smtp_server_does_not_break_the_form(): void
    {
        // Real SMTP transport pointed at a closed local port: sending fails, the form must not.
        $this->configureSmtp(['smtp_host' => '127.0.0.1', 'smtp_port' => '1']);

        $this->postJson(route('storefront.inquiries'), $this->contact())
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertSame(1, Inquiry::query()->where('type', 'contact')->count());
    }

    public function test_admin_test_email_reports_missing_settings(): void
    {
        $user = User::factory()->create();
        $this->configureSmtp(['smtp_host' => '', 'mail_notify_to' => '']);

        $this->actingAs($user)->post(route('admin.settings.test-mail'))
            ->assertRedirect()
            ->assertSessionHas('error', fn (string $m) => str_contains($m, 'SMTP Host') && str_contains($m, 'Send Inquiries To'));
    }

    public function test_admin_test_email_is_sent_with_saved_settings(): void
    {
        Mail::fake();
        $user = User::factory()->create();
        $this->configureSmtp();

        $this->actingAs($user)->post(route('admin.settings.test-mail'))
            ->assertRedirect()
            ->assertSessionHas('success');

        Mail::assertSent(SmtpTestMail::class, fn (SmtpTestMail $m) => $m->hasTo('team@orelli.test'));
    }

    public function test_admin_test_email_shows_the_smtp_error(): void
    {
        $user = User::factory()->create();
        $this->configureSmtp(['smtp_host' => '127.0.0.1', 'smtp_port' => '1']);

        $this->actingAs($user)->post(route('admin.settings.test-mail'))
            ->assertRedirect()
            ->assertSessionHas('error', fn (string $m) => str_starts_with($m, 'Test email failed:'));
    }

    public function test_guests_cannot_trigger_test_email(): void
    {
        $this->post(route('admin.settings.test-mail'))->assertRedirect(route('login'));
    }
}
