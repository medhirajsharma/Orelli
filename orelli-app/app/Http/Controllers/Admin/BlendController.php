<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Blend;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class BlendController extends Controller
{
    public function index(): Response
    {
        OrelliDataSeeder::ensureSeeded();

        return Inertia::render('admin/Blends', [
            'blends' => Blend::query()->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateBlend($request);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('blends', 'public');
            if (is_string($path)) {
                $validated['image_url'] = Storage::url($path);
            }
        }

        $validated['gallery_images'] = $this->mergeGalleryImages($request, $validated['gallery_images'] ?? []);

        $validated['slug'] = ! empty($validated['slug'])
            ? $validated['slug']
            : Str::slug($validated['name']).'-'.random_int(100, 999);
        Blend::query()->create($validated);

        return back()->with('success', 'Coffee blend created successfully!');
    }

    public function update(Request $request, Blend $blend): RedirectResponse
    {
        $validated = $this->validateBlend($request, $blend->id);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('blends', 'public');
            if (is_string($path)) {
                $validated['image_url'] = Storage::url($path);
            }
        }

        $validated['gallery_images'] = $this->mergeGalleryImages($request, $validated['gallery_images'] ?? []);

        $blend->update($validated);

        return back()->with('success', 'Coffee blend updated successfully!');
    }

    public function destroy(Blend $blend): RedirectResponse
    {
        $blend->delete();

        return back()->with('success', 'Coffee blend deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateBlend(Request $request, ?int $ignoreId = null): array
    {
        $slugRule = $ignoreId
            ? 'unique:blends,slug,'.$ignoreId
            : 'unique:blends,slug';

        $data = $request->validate([
            'slug' => ['nullable', 'string', 'max:100', $slugRule],
            'name' => ['required', 'string', 'max:120'],
            'color' => ['required', 'string', 'max:30'],
            'price' => ['required', 'integer', 'min:50', 'max:10000'],
            'intensity' => ['required', 'integer', 'min:1', 'max:13'],
            'roast' => ['required', 'string', 'max:80'],
            'tasting_notes' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:3000'],
            'in_stock' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'tag' => ['required', 'string', 'max:80'],
            'bg_class' => ['required', 'string', 'max:40'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'gallery_images' => ['nullable', 'array'],
            'gallery_images.*' => ['nullable', 'string', 'max:500'],
            'gallery_files' => ['nullable', 'array'],
            'gallery_files.*' => ['nullable', 'image', 'max:4096'],
            'serve_labels' => ['required', 'array', 'min:1'],
            'serve_icons' => ['required', 'array', 'min:1'],
            'quiz_key' => ['nullable', 'string', 'max:40'],
            'quiz_badge' => ['nullable', 'string', 'max:80'],
            'quiz_notes' => ['nullable', 'string', 'max:255'],
            'quiz_desc' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        unset($data['image'], $data['gallery_files']);

        return $data;
    }

    /**
     * @param  array<int, string|null>  $existingUrls
     * @return array<int, string>
     */
    private function mergeGalleryImages(Request $request, array $existingUrls): array
    {
        $gallery = array_values(array_filter(
            array_map(static fn (?string $u): string => trim((string) $u), $existingUrls),
            static fn (string $u): bool => $u !== ''
        ));

        $files = $request->file('gallery_files');
        if (is_array($files)) {
            foreach ($files as $file) {
                $path = $file->store('blends/gallery', 'public');
                if (is_string($path)) {
                    $gallery[] = Storage::url($path);
                }
            }
        }

        return array_values(array_unique($gallery));
    }
}
