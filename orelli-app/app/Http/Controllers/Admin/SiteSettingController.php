<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\StorefrontController;
use App\Models\SiteSetting;
use App\Services\InquiryMailer;
use App\Services\OrderWhatsApp;
use App\Services\WhatsAppOtp;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Throwable;

class SiteSettingController extends Controller
{
    public function index(Request $request): Response
    {
        OrelliDataSeeder::ensureSeeded();
        $this->ensureShiprocketSettings();

        $settings = SiteSetting::query()->orderBy('sort_order')->get();

        return Inertia::render('admin/Settings', [
            'settings' => $settings,
            'initialGroup' => $request->string('tab')->toString() ?: 'brand',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['nullable'],
            'hero_image' => ['nullable', 'image', 'max:4096'],
            'logo_light_file' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'logo_dark_file' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'favicon_file' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg,ico', 'max:1024'],
            'founders_photo_file' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'founders_photo_2_file' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'build_promo_image_file' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'build_promo_image_mobile_file' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'hero_slide_desktop' => ['nullable', 'array', 'max:'.self::MAX_HERO_SLIDES],
            'hero_slide_desktop.*' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'hero_slide_mobile' => ['nullable', 'array', 'max:'.self::MAX_HERO_SLIDES],
            'hero_slide_mobile.*' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
        ], [
            'build_promo_image*.mimes' => 'Bundle banner photos must be JPG, PNG or WEBP.',
            'build_promo_image*.max' => 'Each bundle banner photo must be 5 MB or smaller.',
            'founders_photo*.mimes' => 'Founder photos must be JPG, PNG or WEBP.',
            'founders_photo*.max' => 'Each founder photo must be 5 MB or smaller.',
            'hero_slide_desktop.*.mimes' => 'Slider desktop images must be JPG, PNG or WEBP.',
            'hero_slide_desktop.*.max' => 'Each slider desktop image must be 5 MB or smaller.',
            'hero_slide_mobile.*.mimes' => 'Slider mobile images must be JPG, PNG or WEBP.',
            'hero_slide_mobile.*.max' => 'Each slider mobile image must be 5 MB or smaller.',
        ]);

        // Checked before anything is written, so a rejected save never leaves half the settings updated.
        $builderSizes = $validated['settings']['builder_sizes_json'] ?? null;
        $builderSizes = is_string($builderSizes) ? json_decode($builderSizes, true) : $builderSizes;
        $this->assertBuilderSizesAreWholeSteps(is_array($builderSizes) ? $builderSizes : []);

        foreach ($validated['settings'] as $key => $val) {
            $setting = SiteSetting::query()->where('key', $key)->first();
            if (! $setting) {
                continue;
            }

            if ($setting->type === 'json') {
                if (is_string($val)) {
                    // Multipart requests send JSON lists as JSON strings so that empty
                    // lists and numeric types survive FormData serialisation.
                    $decoded = json_decode($val, true);
                    if (trim($val) === '') {
                        $decoded = [];
                    } elseif (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                        continue; // Invalid JSON: keep the previously stored value.
                    }
                    $val = $decoded;
                }
                if ($key === 'hero_slides_json') {
                    $val = $this->normalizeHeroSlides(is_array($val) ? $val : []);
                }
                $encoded = json_encode(is_array($val) ? $val : [], JSON_UNESCAPED_UNICODE);
                $setting->update(['value' => $encoded !== false ? $encoded : '[]']);
            } elseif ($setting->type === 'boolean') {
                $boolVal = filter_var($val, FILTER_VALIDATE_BOOLEAN) ? '1' : '0';
                $setting->update(['value' => $boolVal]);
            } else {
                $setting->update(['value' => $val !== null ? (string) $val : '']);
            }
        }

        $fileUploads = [
            'hero_image' => ['dir' => 'hero', 'setting' => 'hero_image_url'],
            'logo_light_file' => ['dir' => 'branding', 'setting' => 'site_logo_light_url'],
            'logo_dark_file' => ['dir' => 'branding', 'setting' => 'site_logo_dark_url'],
            'favicon_file' => ['dir' => 'branding', 'setting' => 'site_favicon_url'],
            'founders_photo_file' => ['dir' => 'story', 'setting' => 'founders_photo_url'],
            'founders_photo_2_file' => ['dir' => 'story', 'setting' => 'founders_photo_2_url'],
            'build_promo_image_file' => ['dir' => 'banners', 'setting' => 'build_promo_image_url'],
            'build_promo_image_mobile_file' => ['dir' => 'banners', 'setting' => 'build_promo_image_mobile_url'],
        ];

        foreach ($fileUploads as $inputKey => $meta) {
            if ($request->hasFile($inputKey)) {
                $path = $request->file($inputKey)->store($meta['dir'], 'public');
                if (is_string($path)) {
                    SiteSetting::query()->where('key', $meta['setting'])->update([
                        'value' => Storage::url($path),
                    ]);
                }
            }
        }

        $this->storeHeroSlideImages($request);

        return back()->with('success', 'Website settings saved successfully!');
    }

    /**
     * Customers add custom pack capsules ten at a time, so any other box size could never be completed.
     *
     * @param  array<mixed>  $sizes
     */
    private function assertBuilderSizesAreWholeSteps(array $sizes): void
    {
        foreach ($sizes as $size) {
            $capsules = is_array($size) ? (int) ($size['n'] ?? 0) : 0;
            if ($capsules <= 0 || $capsules % StorefrontController::BUILDER_STEP !== 0) {
                throw ValidationException::withMessages([
                    'builder_sizes_json' => 'Custom pack sizes must be in multiples of '.StorefrontController::BUILDER_STEP.' capsules (20, 30, 40...).',
                ]);
            }
        }
    }

    /**
     * Sends a test email with the saved SMTP settings and reports the exact error if it fails.
     */
    public function testMail(): RedirectResponse
    {
        $mailer = new InquiryMailer;
        $missing = $mailer->missingSettings();
        if ($missing !== []) {
            return back()->with('error', 'Please fill and save: '.implode(', ', $missing).'.');
        }

        try {
            $mailer->sendTest();
        } catch (Throwable $e) {
            return back()->with('error', 'Test email failed: '.Str::limit($e->getMessage(), 300));
        }

        return back()->with('success', 'Test email sent to '.implode(', ', $mailer->recipients()).'. Check the inbox (and spam folder).');
    }

    /**
     * Sends a sample OTP with the saved WhatsApp settings and reports the exact error if it fails.
     */
    public function testWhatsApp(): RedirectResponse
    {
        $whatsApp = new WhatsAppOtp;
        $phone = $whatsApp->testPhone();
        $missing = $whatsApp->missingSettings();
        if ($phone === '') {
            $missing[] = 'Test Mobile Number';
        }
        if ($missing !== []) {
            return back()->with('error', 'Please fill and save: '.implode(', ', $missing).'.');
        }

        try {
            $whatsApp->send($phone, (string) random_int(1000, 9999));
        } catch (RuntimeException $e) {
            return back()->with('error', 'WhatsApp test failed: '.$e->getMessage());
        }

        return back()->with('success', 'WbJet accepted the test OTP for '.$phone.'. Check WhatsApp on that phone.');
    }

    /**
     * Sends every enabled order message with sample data, so a missing or unapproved template is easy to spot.
     */
    public function testWhatsAppOrders(): RedirectResponse
    {
        $whatsApp = new OrderWhatsApp;
        $phone = (new WhatsAppOtp)->testPhone();
        if (! $whatsApp->hasToken() || $phone === '') {
            return back()->with('error', 'Please fill the WbJet API Token and Test Mobile Number in the WhatsApp OTP tab first.');
        }

        $results = $whatsApp->sendSamples($phone);
        if ($results === []) {
            return back()->with('error', 'Nothing to test: turn on the main switch and at least one message.');
        }

        $failed = array_filter($results, fn (?string $error): bool => $error !== null);
        $sent = count($results) - count($failed);
        if ($failed === []) {
            return back()->with('success', 'WbJet accepted all '.$sent.' test messages for '.$phone.'. Check WhatsApp on that phone.');
        }

        $lines = array_map(fn (string $label, ?string $error): string => $label.': '.$error, array_keys($failed), $failed);

        return back()->with('error', $sent.' of '.count($results).' messages accepted. '.implode(' | ', $lines));
    }

    private const MAX_HERO_SLIDES = 10;

    /**
     * Keeps only the known slide fields, with safe values, so the storefront can trust them.
     *
     * @param  array<int|string, mixed>  $slides
     * @return list<array<string, mixed>>
     */
    private function normalizeHeroSlides(array $slides): array
    {
        $clean = [];
        foreach (array_values($slides) as $slide) {
            if (! is_array($slide)) {
                continue;
            }
            $str = fn (string $k, int $max): string => mb_substr(trim((string) ($slide[$k] ?? '')), 0, $max);
            $position = $str('text_position', 10);
            $theme = $str('text_theme', 10);
            $clean[] = [
                'desktop_image' => $str('desktop_image', 500),
                'mobile_image' => $str('mobile_image', 500),
                'title' => $str('title', 160),
                'title_italic' => $str('title_italic', 160),
                'subtitle' => $str('subtitle', 400),
                'button_label' => $str('button_label', 60),
                'button_link' => $str('button_link', 300),
                'alt' => $str('alt', 160),
                'text_position' => in_array($position, ['left', 'center', 'right'], true) ? $position : 'left',
                'text_theme' => in_array($theme, ['light', 'dark'], true) ? $theme : 'light',
                'active' => filter_var($slide['active'] ?? true, FILTER_VALIDATE_BOOLEAN),
            ];
            if (count($clean) >= self::MAX_HERO_SLIDES) {
                break;
            }
        }

        return $clean;
    }

    /**
     * Saves uploaded slide images and writes their URLs into the matching slide
     * (hero_slide_desktop[i] / hero_slide_mobile[i] belong to slide i).
     */
    private function storeHeroSlideImages(Request $request): void
    {
        $uploads = [
            'desktop_image' => $request->file('hero_slide_desktop'),
            'mobile_image' => $request->file('hero_slide_mobile'),
        ];
        if (! is_array($uploads['desktop_image']) && ! is_array($uploads['mobile_image'])) {
            return;
        }

        $setting = SiteSetting::query()->where('key', 'hero_slides_json')->first();
        if (! $setting) {
            return;
        }
        $slides = json_decode((string) $setting->value, true);
        $slides = is_array($slides) ? array_values($slides) : [];

        $changed = false;
        foreach ($uploads as $field => $files) {
            if (! is_array($files)) {
                continue;
            }
            foreach ($files as $idx => $file) {
                if (! is_numeric($idx) || ! isset($slides[(int) $idx]) || ! $file instanceof UploadedFile) {
                    continue;
                }
                $path = $file->store('hero', 'public');
                if (is_string($path)) {
                    $slides[(int) $idx][$field] = Storage::url($path);
                    $changed = true;
                }
            }
        }

        if ($changed) {
            $setting->update(['value' => json_encode($slides, JSON_UNESCAPED_UNICODE) ?: '[]']);
        }
    }

    private function ensureShiprocketSettings(): void
    {
        $defs = [
            ['key' => 'shiprocket_enabled', 'label' => 'Enable Shiprocket Integration', 'type' => 'boolean', 'value' => '0', 'hint' => 'Turn on to push orders to Shiprocket from Admin Orders.', 'sort_order' => 900],
            ['key' => 'shiprocket_test_mode', 'label' => 'Shiprocket Test Mode (Dry Run)', 'type' => 'boolean', 'value' => '1', 'hint' => 'When ON, simulates Shiprocket orders/AWB without booking real couriers.', 'sort_order' => 901],
            ['key' => 'shiprocket_email', 'label' => 'Shiprocket API Email', 'type' => 'text', 'value' => '', 'hint' => 'API User email created in Shiprocket Settings -> API Users.', 'sort_order' => 902],
            ['key' => 'shiprocket_password', 'label' => 'Shiprocket API Password', 'type' => 'text', 'value' => '', 'hint' => 'API User password from Shiprocket.', 'sort_order' => 903],
            ['key' => 'shiprocket_pickup_location', 'label' => 'Shiprocket Pickup Location', 'type' => 'text', 'value' => 'Primary', 'hint' => 'Exact pickup address nickname saved in Shiprocket.', 'sort_order' => 904],
            ['key' => 'shiprocket_weight', 'label' => 'Default Package Weight (kg)', 'type' => 'number', 'value' => '0.25', 'hint' => 'Default shipment weight in kg (e.g. 0.25).', 'sort_order' => 905],
            ['key' => 'shiprocket_length', 'label' => 'Default Length (cm)', 'type' => 'number', 'value' => '15', 'hint' => 'Package length in cm.', 'sort_order' => 906],
            ['key' => 'shiprocket_breadth', 'label' => 'Default Breadth (cm)', 'type' => 'number', 'value' => '12', 'hint' => 'Package breadth in cm.', 'sort_order' => 907],
            ['key' => 'shiprocket_height', 'label' => 'Default Height (cm)', 'type' => 'number', 'value' => '8', 'hint' => 'Package height in cm.', 'sort_order' => 908],
            ['key' => 'shiprocket_default_state', 'label' => 'Default Billing State', 'type' => 'text', 'value' => '', 'hint' => 'Only used for old orders that have no state saved. Leave empty to choose the state yourself when shipping such an order.', 'sort_order' => 909],
            ['key' => 'shiprocket_webhook_token', 'label' => 'Shiprocket Webhook Token', 'type' => 'text', 'value' => '', 'hint' => 'Required. In Shiprocket Settings -> API -> Webhooks add the URL https://YOUR-DOMAIN/webhooks/courier and paste this same secret as the security token (x-api-key).', 'sort_order' => 910],
        ];

        $defaultMenu = json_encode([
            ['label' => 'Shop', 'href' => '/blends', 'visible' => true, 'is_quiz' => false, 'children' => [
                ['label' => 'Nespresso® Compatible Capsules', 'href' => '/blends', 'visible' => true],
                ['label' => 'Coffee Beans', 'href' => '/coffee-beans', 'visible' => true],
            ]],
            ['label' => 'Custom Pack', 'href' => '/custom-pack', 'visible' => true, 'is_quiz' => false],
            ['label' => 'Origins', 'href' => '/origins', 'visible' => true, 'is_quiz' => false],
            ['label' => 'Our Story', 'href' => '/our-story', 'visible' => true, 'is_quiz' => false],
            ['label' => 'Sustainability', 'href' => '/sustainability', 'visible' => true, 'is_quiz' => false],
            ['label' => 'Blog', 'href' => '/blog', 'visible' => true, 'is_quiz' => false],
            ['label' => 'FAQs', 'href' => '/faqs', 'visible' => true, 'is_quiz' => false],
            ['label' => 'Contact', 'href' => '/contact', 'visible' => true, 'is_quiz' => false],
            ['label' => 'Coffee Quiz', 'href' => '/quiz', 'visible' => true, 'is_quiz' => true],
        ]);

        SiteSetting::query()->firstOrCreate(
            ['key' => 'header_menu_json'],
            [
                'group' => 'brand',
                'label' => 'Header Navigation Menu',
                'type' => 'json',
                'value' => $defaultMenu,
                'description' => 'Edit labels, links, visibility, and order of top navbar items.',
                'sort_order' => 95,
            ]
        );

        foreach ($defs as $def) {
            SiteSetting::query()->firstOrCreate(
                ['key' => $def['key']],
                [
                    'group' => 'cart_policies',
                    'label' => $def['label'],
                    'type' => $def['type'],
                    'value' => $def['value'],
                    'description' => $def['hint'],
                    'sort_order' => $def['sort_order'],
                ]
            );
        }
    }
}
