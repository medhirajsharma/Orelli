<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Customer;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AbandonedCartController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));

        $customers = Customer::query()
            ->whereNotNull('cart_json')
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('updated_at')
            ->get();

        $activeCarts = $customers
            ->filter(fn (Customer $c): bool => is_array($c->cart_json) && count($c->cart_json) > 0)
            ->values()
            ->map(function (Customer $c): array {
                /** @var array<int, array<string, mixed>> $items */
                $items = $c->cart_json ?? [];
                $totalAmount = 0;
                $totalQty = 0;
                foreach ($items as $it) {
                    $qty = max(1, (int) ($it['qty'] ?? 1));
                    $price = max(0, (int) ($it['price'] ?? 0));
                    $totalQty += $qty;
                    $totalAmount += $price * $qty;
                }

                return [
                    'id' => $c->id,
                    'name' => $c->name ?: 'Guest Member',
                    'phone' => $c->phone,
                    'email' => $c->email,
                    'city' => $c->city,
                    'items' => $items,
                    'total_qty' => $totalQty,
                    'total_amount' => $totalAmount,
                    'updated_at' => $c->updated_at?->toISOString(),
                ];
            });

        $stats = [
            'active_carts' => $activeCarts->count(),
            'total_value' => (int) $activeCarts->sum('total_amount'),
            'total_items' => (int) $activeCarts->sum('total_qty'),
        ];

        $coupons = Coupon::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get(['id', 'code', 'discount_percent', 'min_order_amount']);

        return Inertia::render('admin/AbandonedCarts', [
            'carts' => $activeCarts->all(),
            'stats' => $stats,
            'coupons' => $coupons,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }
}
