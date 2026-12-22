<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesAdminListing;
use App\Http\Controllers\Controller;
use App\Models\Blend;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class BlendController extends Controller
{
    use HandlesAdminListing;

    /** @var list<string> */
    private const TOGGLEABLE_FIELDS = ['in_stock', 'is_active', 'allow_in_builder', 'allow_subscription'];

    /**
     * List fields the admin form always submits. Multipart (forceFormData) requests
     * drop empty arrays entirely, so a missing key means "the list was emptied".
     *
     * @var list<string>
     */
    private const FORM_LIST_FIELDS = ['sub_plans', 'bundle_items', 'gallery_images', 'pack_sizes'];

    public function index(Request $request): Response
    {
        OrelliDataSeeder::ensureSeeded();

        $perPage = $this->resolvePerPage($request, 15);
        $query = Blend::query();

        $this->applySearchFilter($query, $this->resolveSearch($request), [
            'name',
            'slug',
            'tag',
            'roast',
            'tasting_notes',
            'quiz_key',
        ]);

        $status = (string) $request->string('status', 'all');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'hidden') {
            $query->where('is_active', false);
        }

        $stock = (string) $request->string('stock', 'all');
        if ($stock === 'in_stock') {
            $query->where('in_stock', true);
        } elseif ($stock === 'sold_out') {
            $query->where('in_stock', false);
        }

        $roast = (string) $request->string('roast', 'all');
        if ($roast !== '' && $roast !== 'all') {
            $query->where('roast', $roast);
        }

        $sort = (string) $request->string('sort', 'sort_order');
        match ($sort) {
            'price_asc' => $query->orderBy('price')->orderBy('id'),
            'price_desc' => $query->orderByDesc('price')->orderBy('id'),
            'intensity_desc' => $query->orderByDesc('intensity')->orderBy('id'),
            'newest' => $query->orderByDesc('id'),
            default => $query->orderBy('sort_order')->orderBy('id'),
        };

        $roasts = Blend::query()->select('roast')->distinct()->orderBy('roast')->pluck('roast')->values()->toArray();

        return Inertia::render('admin/Blends', [
            'blends' => $query->paginate($perPage)->withQueryString(),
            'singleBlends' => Blend::query()
                ->where('product_type', 'single')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'name', 'price', 'pieces_count']),
            'roasts' => $roasts,
            'stats' => [
                'total' => Blend::query()->count(),
                'active' => Blend::query()->where('is_active', true)->count(),
                'in_stock' => Blend::query()->where('in_stock', true)->count(),
                'sold_out' => Blend::query()->where('in_stock', false)->count(),
            ],
            'filters' => [
                'search' => $this->resolveSearch($request),
                'status' => $status,
                'stock' => $stock,
                'roast' => $roast,
                'sort' => $sort,
                'per_page' => $perPage,
            ],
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
        if ($request->filled('_toggle')) {
            return $this->toggleField($request, $blend);
        }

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

    /**
     * Partial update used by the list's quick toggles: only flips one boolean column
     * instead of re-posting (and re-validating) the whole row.
     */
    private function toggleField(Request $request, Blend $blend): RedirectResponse
    {
        $validated = $request->validate([
            '_toggle' => ['required', 'string', Rule::in(self::TOGGLEABLE_FIELDS)],
        ]);
        $field = $validated['_toggle'];

        $value = $request->validate([
            $field => ['required', 'boolean'],
        ])[$field];

        $blend->update([$field => (bool) $value]);

        return back()->with('success', $blend->name.' updated.');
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

        $merge = [];
        foreach (self::FORM_LIST_FIELDS as $listField) {
            if (! $request->has($listField)) {
                $merge[$listField] = [];
            }
        }
        $quizKey = trim((string) $request->input('quiz_key', ''));
        $merge['quiz_key'] = $quizKey !== '' ? strtolower($quizKey) : null;
        $request->merge($merge);

        $quizKeyRule = Rule::unique('blends', 'quiz_key')->whereNull('deleted_at');
        if ($ignoreId) {
            $quizKeyRule = $quizKeyRule->ignore($ignoreId);
        }

        $data = $request->validate([
            'slug' => ['nullable', 'string', 'max:100', $slugRule],
            'product_type' => ['sometimes', 'string', 'in:single,bundle,beans'],
            'name' => ['required', 'string', 'max:120'],
            'color' => ['required', 'string', 'max:30'],
            'price' => ['required', 'integer', 'min:50', 'max:100000'],
            'pieces_count' => ['sometimes', 'integer', 'min:1', 'max:5000'],
            'mrp' => ['nullable', 'integer', 'min:0', 'max:100000', 'gte:price'],
            'pack_sizes' => ['nullable', 'array', 'max:10'],
            'pack_sizes.*.pieces' => ['required', 'integer', 'min:1', 'max:5000', 'distinct'],
            'pack_sizes.*.price' => ['required', 'integer', 'min:50', 'max:500000'],
            'pack_sizes.*.mrp' => ['nullable', 'integer', 'min:0', 'max:500000'],
            'intensity' => ['required', 'integer', 'min:1', 'max:13'],
            'roast' => ['required', 'string', 'max:80'],
            'tasting_notes' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:3000'],
            'in_stock' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'allow_in_builder' => ['sometimes', 'boolean'],
            'allow_subscription' => ['sometimes', 'boolean'],
            'bundle_items' => ['nullable', 'array'],
            'bundle_items.*.blend_id' => ['required_with:bundle_items', 'integer'],
            'bundle_items.*.name' => ['required_with:bundle_items', 'string', 'max:120'],
            'bundle_items.*.qty' => ['required_with:bundle_items', 'integer', 'min:1', 'max:500'],
            'sub_plans' => ['nullable', 'array'],
            'sub_plans.*.label' => ['required_with:sub_plans', 'string', 'max:80'],
            'sub_plans.*.discount_percent' => ['required_with:sub_plans', 'integer', 'min:0', 'max:90'],
            'sub_plans.*.active' => ['required_with:sub_plans', 'boolean'],
            'tag' => ['required', 'string', 'max:80'],
            'bg_class' => ['required', 'string', 'max:40'],
            'image_url' => ['nullable', 'string', 'max:500'],
            'gallery_images' => ['nullable', 'array'],
            'gallery_images.*' => ['nullable', 'string', 'max:500'],
            'gallery_files' => ['nullable', 'array'],
            'gallery_files.*' => ['nullable', 'image', 'max:4096'],
            'serve_labels' => ['required', 'array', 'min:1'],
            'serve_icons' => ['required', 'array', 'min:1'],
            'quiz_key' => ['nullable', 'string', 'max:40', 'regex:/^[a-z0-9_-]*$/', $quizKeyRule],
            'quiz_badge' => ['nullable', 'string', 'max:80'],
            'quiz_notes' => ['nullable', 'string', 'max:255'],
            'quiz_desc' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:4096'],
        ]);

        $data['product_type'] = $data['product_type'] ?? 'single';
        $data['pieces_count'] = $data['pieces_count'] ?? 10;

        if ($data['product_type'] !== 'bundle') {
            $data['bundle_items'] = null;
        }
        if ($data['product_type'] === 'beans') {
            // Beans are sold by weight and never go into the custom capsule pack.
            $data['allow_in_builder'] = false;
        } elseif ((int) $data['pieces_count'] > 500) {
            throw ValidationException::withMessages(['pieces_count' => 'A capsule pack can have at most 500 capsules.']);
        }
        $unit = $data['product_type'] === 'beans' ? 'g' : ' capsules';

        if (array_key_exists('pack_sizes', $data)) {
            if ($data['product_type'] === 'bundle') {
                $data['pack_sizes'] = null;
            } else {
                $packs = [];
                foreach ($data['pack_sizes'] ?? [] as $idx => $row) {
                    $pieces = (int) $row['pieces'];
                    $price = (int) $row['price'];
                    $mrp = isset($row['mrp']) && $row['mrp'] !== '' ? (int) $row['mrp'] : null;
                    if ($pieces === (int) $data['pieces_count']) {
                        throw ValidationException::withMessages([
                            "pack_sizes.$idx.pieces" => "Pack size of $pieces$unit is already the main pack. Use a different size.",
                        ]);
                    }
                    if ($mrp !== null && $mrp > 0 && $mrp < $price) {
                        throw ValidationException::withMessages([
                            "pack_sizes.$idx.mrp" => "MRP for the $pieces$unit pack must be at least its sale price.",
                        ]);
                    }
                    $packs[] = ['pieces' => $pieces, 'price' => $price, 'mrp' => $mrp ?: null];
                }
                usort($packs, fn (array $a, array $b): int => $a['pieces'] <=> $b['pieces']);
                $data['pack_sizes'] = $packs === [] ? null : $packs;
            }
        }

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
            array_map(fn (?string $u): string => trim((string) $u), $existingUrls),
            fn (string $u): bool => $u !== ''
        ));

        $files = $request->file('gallery_files', []);
        if (is_array($files)) {
            foreach ($files as $file) {
                if ($file->isValid()) {
                    $path = $file->store('blends/gallery', 'public');
                    if (is_string($path)) {
                        $gallery[] = Storage::url($path);
                    }
                }
            }
        }

        return array_values(array_unique($gallery));
    }
}
