<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesAdminListing;
use App\Http\Controllers\Controller;
use App\Models\Faq;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FaqController extends Controller
{
    use HandlesAdminListing;

    public function index(Request $request): Response
    {
        OrelliDataSeeder::ensureSeeded();

        $perPage = $this->resolvePerPage($request, 15);
        $query = Faq::query();

        $this->applySearchFilter($query, $this->resolveSearch($request), [
            'question',
            'answer',
        ]);

        $category = (string) $request->string('category', 'all');
        if (in_array($category, ['coffee', 'orders', 'subs'], true)) {
            $query->where('category', $category);
        }

        $status = (string) $request->string('status', 'all');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'hidden') {
            $query->where('is_active', false);
        }

        $placement = (string) $request->string('placement', 'all');
        if ($placement === 'home') {
            $query->where('show_on_home', true);
        }

        $catCounts = Faq::query()
            ->selectRaw('category, count(*) as aggregate')
            ->groupBy('category')
            ->pluck('aggregate', 'category')
            ->map(fn ($v): int => (int) $v)
            ->toArray();

        return Inertia::render('admin/Faqs', [
            'faqs' => $query->orderBy('sort_order')->orderBy('id')->paginate($perPage)->withQueryString(),
            'counts' => [
                'all' => array_sum($catCounts),
                'coffee' => $catCounts['coffee'] ?? 0,
                'orders' => $catCounts['orders'] ?? 0,
                'subs' => $catCounts['subs'] ?? 0,
            ],
            'filters' => [
                'search' => $this->resolveSearch($request),
                'category' => $category,
                'status' => $status,
                'placement' => $placement,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Faq::query()->create($this->validateFaq($request));

        return back()->with('success', 'FAQ created!');
    }

    public function update(Request $request, Faq $faq): RedirectResponse
    {
        $faq->update($this->validateFaq($request));

        return back()->with('success', 'FAQ updated!');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return back()->with('success', 'FAQ removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateFaq(Request $request): array
    {
        return $request->validate([
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:2500'],
            'category' => ['required', 'in:coffee,orders,subs'],
            'show_on_home' => ['required', 'boolean'],
            'is_default_open' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}
