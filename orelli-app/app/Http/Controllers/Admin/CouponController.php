<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesAdminListing;
use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
        $data['code'] = strtoupper(trim($data['code']));
        Coupon::query()->create($data);

        return back()->with('success', 'Coupon created!');
    }

    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $data = $this->validateCoupon($request, $coupon->id);
        $data['code'] = strtoupper(trim($data['code']));
        $coupon->update($data);

        return back()->with('success', 'Coupon updated!');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return back()->with('success', 'Coupon deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCoupon(Request $request, ?int $ignoreId = null): array
    {
        $codeRule = $ignoreId
            ? 'unique:coupons,code,'.$ignoreId
            : 'unique:coupons,code';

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

        return $validated;
    }
}
