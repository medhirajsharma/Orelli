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
}
