<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesAdminListing;
use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CouponController extends Controller
{
    use HandlesAdminListing;

    public function index(Request $request): Response
    {
        OrelliDataSeeder::ensureSeeded();

        $perPage = $this->resolvePerPage($request, 15);
        $query = Coupon::query();

        $this->applySearchFilter($query, $this->resolveSearch($request), [
            'code',
            'description',
        ]);

        $status = (string) $request->string('status', 'all');
        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'disabled') {
            $query->where('is_active', false);
        }

        return Inertia::render('admin/Coupons', [
            'coupons' => $query->orderByDesc('id')->paginate($perPage)->withQueryString(),
            'stats' => [
                'total' => Coupon::query()->count(),
                'active' => Coupon::query()->where('is_active', true)->count(),
            ],
            'filters' => [
                'search' => $this->resolveSearch($request),
                'status' => $status,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateCoupon($request);
        $this->purgeTrashedDuplicate($data['code']);
        Coupon::query()->create($data);

        return back()->with('success', 'Coupon created!');
    }

    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $data = $this->validateCoupon($request, $coupon->id);
        $this->purgeTrashedDuplicate($data['code'], $coupon->id);
        $coupon->update($data);

        return back()->with('success', 'Coupon updated!');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return back()->with('success', 'Coupon deleted.');
    }

    /**
     * The DB unique index on coupons.code also covers soft-deleted rows, so remove a
     * trashed coupon with the same code before reusing it (avoids a 500 on insert).
     */
    private function purgeTrashedDuplicate(string $code, ?int $ignoreId = null): void
    {
        Coupon::onlyTrashed()
            ->where('code', $code)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->get()
            ->each(fn (Coupon $c) => $c->forceDelete());
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCoupon(Request $request, ?int $ignoreId = null): array
    {
        // Normalise before validating so "save10" collides with an existing "SAVE10".
        $request->merge(['code' => strtoupper(trim((string) $request->input('code', '')))]);

        $codeRule = Rule::unique('coupons', 'code')->whereNull('deleted_at');
        if ($ignoreId) {
            $codeRule = $codeRule->ignore($ignoreId);
        }

        $discountType = $request->input('discount_type', 'percent');
        $discountMax = $discountType === 'fixed' ? 50000 : 90;

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', $codeRule],
            'discount_type' => ['sometimes', 'string', 'in:percent,fixed'],
            'discount_percent' => ['required', 'integer', 'min:1', 'max:'.$discountMax],
            'max_discount_amount' => ['nullable', 'integer', 'min:0'],
            'min_order_amount' => ['required', 'integer', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:200'],
            'is_active' => ['required', 'boolean'],
        ]);

        $validated['discount_type'] = $validated['discount_type'] ?? 'percent';

        if (! empty($validated['expires_at'])) {
            // A date-only expiry should remain valid for the whole day.
            $validated['expires_at'] = Carbon::parse($validated['expires_at'])->endOfDay();
        }

        return $validated;
    }
}
