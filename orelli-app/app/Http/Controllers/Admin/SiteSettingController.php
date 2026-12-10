<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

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
        ]);

        foreach ($validated['settings'] as $key => $val) {
            $setting = SiteSetting::query()->where('key', $key)->first();
            if (! $setting) {
                continue;
            }

            if ($setting->type === 'json') {
                $encoded = is_array($val) ? json_encode($val, JSON_UNESCAPED_UNICODE) : (string) $val;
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

        return back()->with('success', 'Website settings saved successfully!');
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
        ];

        $defaultMenu = json_encode([
            ['label' => 'Coffee Blends', 'href' => '/blends', 'visible' => true, 'is_quiz' => false],
            ['label' => 'Custom Pack', 'href' => '/custom-pack', 'visible' => true, 'is_quiz' => false],
            ['label' => 'Origins', 'href' => '/origins', 'visible' => true, 'is_quiz' => false],
            ['label' => 'Our Story', 'href' => '/our-story', 'visible' => true, 'is_quiz' => false],
            ['label' => 'Sustainability', 'href' => '/sustainability', 'visible' => true, 'is_quiz' => false],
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
                'hint' => 'Edit labels, links, visibility, and order of top navbar items.',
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
                    'hint' => $def['hint'],
                    'sort_order' => $def['sort_order'],
                ]
            );
        }
    }
}
