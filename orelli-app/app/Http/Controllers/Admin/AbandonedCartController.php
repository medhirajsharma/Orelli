<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesAdminListing;
use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Customer;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AbandonedCartController extends Controller
{
    use HandlesAdminListing;

    /**
     * @param  mixed  $items
     * @return array{0: int, 1: int} [total qty, total amount]
     */
    private function cartTotals($items): array
    {
        if (! is_array($items)) {
            return [0, 0];
        }

        $qty = 0;
        $amount = 0;
        foreach ($items as $it) {
            if (! is_array($it)) {
                continue;
            }
            $q = max(1, (int) ($it['qty'] ?? 1));
            $qty += $q;
            $amount += max(0, (int) ($it['price'] ?? 0)) * $q;
        }

        return [$qty, $amount];
    }

    public function index(Request $request): Response
    {
        $search = trim((string) $request->string('search'));

        $baseQuery = Customer::query()
            ->whereNotNull('cart_json')
            ->whereRaw('LENGTH(cart_json) > 4') // skip "[]" / "null" carts
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%");
                });
            });

        // Stats over all matching carts (only the cart column is loaded).
        $stats = ['active_carts' => 0, 'total_value' => 0, 'total_items' => 0];
        foreach ((clone $baseQuery)->select(['id', 'cart_json'])->cursor() as $c) {
            [$qty, $amount] = $this->cartTotals($c->cart_json);
            if ($qty === 0) {
                continue;
            }
            $stats['active_carts']++;
            $stats['total_value'] += $amount;
            $stats['total_items'] += $qty;
        }

        $paginator = (clone $baseQuery)
            ->orderByDesc('updated_at')
            ->paginate($this->resolvePerPage($request, 25))
            ->withQueryString();

        $paginator->getCollection()->transform(function (Customer $c): array {
            /** @var array<int, array<string, mixed>> $items */
            $items = is_array($c->cart_json) ? $c->cart_json : [];
            [$totalQty, $totalAmount] = $this->cartTotals($items);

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

        $coupons = Coupon::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->where(fn ($q) => $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit'))
            ->orderBy('code')
            ->get(['id', 'code', 'discount_type', 'discount_percent', 'max_discount_amount', 'min_order_amount']);

        return Inertia::render('admin/AbandonedCarts', [
            'carts' => $paginator,
            'stats' => $stats,
            'coupons' => $coupons,
            'filters' => [
                'search' => $search,
                'per_page' => $this->resolvePerPage($request, 25),
            ],
        ]);
    }
}
