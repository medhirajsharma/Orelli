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

        if ($request->hasFile('hero_image')) {
            $path = $request->file('hero_image')->store('hero', 'public');
            if (is_string($path)) {
                SiteSetting::query()->where('key', 'hero_image_url')->update([
                    'value' => Storage::url($path),
                ]);
            }
        }

        return back()->with('success', 'Website settings saved successfully!');
    }
}
