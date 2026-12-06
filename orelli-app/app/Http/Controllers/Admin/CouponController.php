<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CouponController extends Controller
{
    public function index(): Response
    {
        OrelliDataSeeder::ensureSeeded();

        return Inertia::render('admin/Coupons', [
            'coupons' => Coupon::query()->orderByDesc('id')->get(),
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

        return $request->validate([
            'code' => ['required', 'string', 'max:40', $codeRule],
            'discount_percent' => ['required', 'integer', 'min:1', 'max:90'],
            'min_order_amount' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:200'],
            'is_active' => ['required', 'boolean'],
        ]);
    }
}
