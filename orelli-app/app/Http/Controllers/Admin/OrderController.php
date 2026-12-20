<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesAdminListing;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\SiteSetting;
use App\Services\ShiprocketService;
use App\Support\IndianAddress;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    use HandlesAdminListing;

    /** Order status used when Shiprocket reports a Return-To-Origin. */
    public const RTO_STATUS = 'Returned (RTO)';

    /** @var list<string> */
    private const SHIPPABLE_PAYMENT_STATUSES = ['Paid', 'COD'];

    public function index(Request $request): Response
    {
        $perPage = $this->resolvePerPage($request, 15);
        $query = $this->filteredOrdersQuery($request);

        $sort = (string) $request->string('sort', 'newest');
        match ($sort) {
            'oldest' => $query->orderBy('id'),
            'amount_desc' => $query->orderByDesc('total_amount')->orderByDesc('id'),
            'amount_asc' => $query->orderBy('total_amount')->orderByDesc('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };

        $filteredStatsQuery = $this->filteredOrdersQuery($request);
        $totalOrders = (clone $filteredStatsQuery)->count();
        $totalRevenue = (int) (clone $filteredStatsQuery)->sum('total_amount');

        $stats = [
            'total_orders' => Order::query()->count(),
            'filtered_orders' => $totalOrders,
            'filtered_revenue' => $totalRevenue,
            'paid_orders' => Order::query()->where('payment_status', 'Paid')->count(),
            'processing_orders' => Order::query()->where('status', 'Processing (Express 1-2 Days)')->count(),
            'delivered_orders' => Order::query()->where('status', 'Delivered')->count(),
            'avg_order_value' => $totalOrders > 0 ? (int) round($totalRevenue / $totalOrders) : 0,
        ];

        return Inertia::render('admin/Orders', [
            'orders' => $query->with('whatsappMessages')->paginate($perPage)->withQueryString(),
            'stats' => $stats,
            'states' => IndianAddress::STATES,
            'filters' => [
                'search' => $this->resolveSearch($request),
                'status' => (string) $request->string('status', 'all'),
                'payment_method' => (string) $request->string('payment_method', 'all'),
                'payment_status' => (string) $request->string('payment_status', 'all'),
                'date_from' => (string) $request->string('date_from', ''),
                'date_to' => (string) $request->string('date_to', ''),
                'sort' => $sort,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'max:80'],
            'payment_status' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if (($validated['payment_status'] ?? null) === null) {
            unset($validated['payment_status']);
        }

        $order->update($validated);

        return back()->with('success', 'Order '.$order->order_number.' updated!');
    }

    public function bulkStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:orders,id'],
            'status' => ['required', 'string', 'max:80'],
        ]);

        // One by one, so each order sends its own WhatsApp message.
        $orders = Order::query()->whereIn('id', $validated['ids'])->get();
        $orders->each(fn (Order $order) => $order->update(['status' => $validated['status']]));
        $updated = $orders->count();

        return back()->with('success', $updated.' order(s) updated to '.$validated['status'].'.');
    }

    public function invoice(Order $order): View
    {
        $settings = SiteSetting::query()
            ->pluck('value', 'key')
            ->map(fn ($v) => (string) ($v ?? ''))
            ->toArray();

        return view('admin.order-invoice', [
            'order' => $order,
            'settings' => $settings,
        ]);
    }

    public function pushToShiprocket(Request $request, Order $order, ShiprocketService $shiprocket): RedirectResponse
    {
        $validated = $request->validate([
            'state' => ['nullable', 'string', Rule::in(IndianAddress::STATES)],
        ]);

        if (! in_array($order->payment_status, self::SHIPPABLE_PAYMENT_STATUSES, true)) {
            return back()->with('error', 'Order #'.$order->order_number.' cannot be shipped: payment status is "'.$order->payment_status.'". Only Paid or COD orders can be pushed to Shiprocket.');
        }

        if ($order->shiprocket_order_id) {
            return back()->with('error', 'Order #'.$order->order_number.' is already pushed to Shiprocket ('.$order->shiprocket_order_id.').');
        }

        if (in_array($order->status, ['Cancelled', self::RTO_STATUS], true)) {
            return back()->with('error', 'Order #'.$order->order_number.' is '.$order->status.' and cannot be shipped.');
        }

        // Orders placed before the checkout asked for a state: the admin picks it here.
        if (! $order->state && ! empty($validated['state'])) {
            $order->update(['state' => $validated['state']]);
        }

        try {
            $res = $shiprocket->createShipment($order);
            $order->update([
                'shiprocket_order_id' => $res['order_id'],
                'shiprocket_shipment_id' => $res['shipment_id'],
                'shiprocket_awb' => $res['awb'],
                'shiprocket_courier' => $res['courier'],
                'shiprocket_status' => $res['status'],
                'shiprocket_payload' => $res['payload'],
            ]);

            $modeLabel = $res['test_mode'] ? ' (Test Mode)' : '';

            $next = $res['awb'] ? '' : ' Now open Shiprocket and choose a courier for it.';

            return back()->with('success', 'Shiprocket order created'.$modeLabel.': '.$res['order_id'].'.'.$next);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * "Track order" button in the WhatsApp message: opens the courier page, or My Account until there is a tracking number.
     */
    public function track(string $orderNumber): RedirectResponse
    {
        $awb = (string) Order::query()->where('order_number', $orderNumber)->value('shiprocket_awb');

        return $awb !== '' && ! str_starts_with($awb, 'AWB-TEST-')
            ? redirect()->away('https://shiprocket.co/tracking/'.rawurlencode($awb))
            : redirect('/#account');
    }

    public function syncShiprocketStatus(Order $order, ShiprocketService $shiprocket): RedirectResponse
    {
        try {
            $track = $shiprocket->trackShipment($order);
            $order->update([
                'shiprocket_status' => $track['status'],
                'shiprocket_awb' => $track['awb'],
                'shiprocket_courier' => $track['courier'],
                'status' => $this->mapShiprocketOrderStatus($track['status'], $order->status),
            ]);

            return back()->with('success', 'Tracking synced: '.$track['status']);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function shiprocketWebhook(Request $request): JsonResponse
    {
        $expectedToken = trim((string) SiteSetting::query()->where('key', 'shiprocket_webhook_token')->value('value'));
        if ($expectedToken === '') {
            Log::warning('Shiprocket webhook rejected: no shiprocket_webhook_token configured in Admin Settings.');

            return response()->json(['ok' => false, 'message' => 'Webhook token not configured'], 401);
        }

        $providedToken = (string) $request->header('x-api-key', '');
        if ($providedToken === '' || ! hash_equals($expectedToken, $providedToken)) {
            Log::warning('Shiprocket webhook rejected: invalid x-api-key token.', ['ip' => $request->ip()]);

            return response()->json(['ok' => false, 'message' => 'Unauthorized'], 401);
        }

        $srStatus = trim((string) ($request->input('current_status') ?: $request->input('shipment_status', '')));
        $order = $this->findWebhookOrder($request);

        if (! $order) {
            // Shiprocket only accepts a 200 reply (its "test" call uses a sample order), so report but do not fail.
            Log::info('Shiprocket webhook ignored: no matching order.', ['order_id' => $request->input('order_id')]);

            return response()->json(['ok' => false, 'message' => 'Order not found']);
        }

        if ($srStatus !== '') {
            $order->update([
                'shiprocket_status' => $srStatus,
                'shiprocket_awb' => $request->input('awb') ?: $order->shiprocket_awb,
                'shiprocket_courier' => $request->input('courier_name') ?: $order->shiprocket_courier,
                'status' => $this->mapShiprocketOrderStatus($srStatus, $order->status),
            ]);
        }

        return response()->json(['ok' => true]);
    }

    private function findWebhookOrder(Request $request): ?Order
    {
        // order_id is our order number; the other three are Shiprocket's own references.
        $lookups = [
            'order_number' => $request->input('order_id'),
            'shiprocket_order_id' => $request->input('sr_order_id'),
            'shiprocket_shipment_id' => $request->input('shipment_id'),
            'shiprocket_awb' => $request->input('awb'),
        ];
        foreach ($lookups as $column => $value) {
            $value = is_scalar($value) ? trim((string) $value) : '';
            $order = $value !== '' ? Order::query()->where($column, $value)->first() : null;
            if ($order) {
                return $order;
            }
        }

        return null;
    }

    public static function mapShiprocketOrderStatus(string $srStatus, string $current): string
    {
        // Normalise "RTO_IN_TRANSIT", "rto-delivered", etc. to "RTO IN TRANSIT".
        $upper = trim((string) preg_replace('/[\s_\-]+/', ' ', strtoupper($srStatus)));

        if ($upper === '') {
            return $current;
        }

        // Negative / return states must be checked first: they often contain
        // words like "DELIVERED" or "TRANSIT" too.
        if (preg_match('/^RTO\b/', $upper) || str_contains($upper, 'RETURN')) {
            return self::RTO_STATUS;
        }

        if (str_contains($upper, 'CANCEL')) {
            return 'Cancelled';
        }

        if (str_contains($upper, 'UNDELIVERED') || str_contains($upper, 'LOST') || str_contains($upper, 'DAMAGED') || str_contains($upper, 'NDR')) {
            // Delivery problem: keep the current status so admin can follow up manually.
            return $current;
        }

        if ($upper === 'DELIVERED') {
            return 'Delivered';
        }

        if (in_array($upper, ['IN TRANSIT', 'PICKED UP', 'SHIPPED', 'OUT FOR DELIVERY', 'OUT FOR PICKUP', 'REACHED AT DESTINATION HUB', 'REACHED DESTINATION HUB'], true)
            || str_contains($upper, 'IN TRANSIT')
            || str_contains($upper, 'OUT FOR DELIVERY')) {
            return 'Shipped';
        }

        return $current;
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $query = $this->filteredOrdersQuery($request)->orderByDesc('created_at')->orderByDesc('id');
        $filename = 'orelli-orders-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, [
                'Order #',
                'Date (UTC)',
                'Customer Name',
                'Phone',
                'Email',
                'City',
                'State',
                'Pincode',
                'Address',
                'Payment Method',
                'Payment Status',
                'Razorpay Payment ID',
                'Coupon',
                'Subtotal (INR)',
                'Discount (INR)',
                'Shipping (INR)',
                'Total (INR)',
                'Status',
                'Items',
            ]);

            foreach ($query->cursor() as $order) {
                $itemsDesc = collect($order->items_json)
                    ->map(fn (array $it): string => ((int) ($it['qty'] ?? 1)).'x '.((string) ($it['title'] ?? '')).' ('.((string) ($it['variant'] ?? '')).')')
                    ->implode('; ');

                fputcsv($out, [
                    $order->order_number,
                    $order->created_at?->toDateTimeString() ?? '',
                    $order->customer_name,
                    $order->customer_phone,
                    $order->customer_email ?? '',
                    $order->city,
                    $order->state ?? '',
                    $order->pincode,
                    $order->shipping_address,
                    strtoupper($order->payment_method),
                    $order->payment_status,
                    $order->razorpay_payment_id ?? '',
                    $order->coupon_code ?? '',
                    $order->subtotal,
                    $order->discount_amount,
                    $order->shipping_fee,
                    $order->total_amount,
                    $order->status,
                    $itemsDesc,
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return Builder<Order>
     */
    private function filteredOrdersQuery(Request $request): Builder
    {
        $query = Order::query();
        $search = $this->resolveSearch($request);

        $this->applySearchFilter($query, $search, [
            'order_number',
            'customer_name',
            'customer_phone',
            'customer_email',
            'city',
            'state',
            'pincode',
            'razorpay_payment_id',
            'coupon_code',
        ]);

        $status = (string) $request->string('status', 'all');
        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        $paymentMethod = trim((string) $request->string('payment_method', 'all'));
        if ($paymentMethod !== '' && $paymentMethod !== 'all') {
            // Stored values vary ("UPI", "Razorpay (UPI)", "COD", "Subscription Auto-Refill"),
            // so match case-insensitively on a substring.
            $needle = '%'.mb_strtolower($paymentMethod).'%';
            $query->whereRaw('LOWER(payment_method) LIKE ?', [$needle]);
        }

        $paymentStatus = (string) $request->string('payment_status', 'all');
        if ($paymentStatus !== '' && $paymentStatus !== 'all') {
            $query->where('payment_status', $paymentStatus);
        }

        $dateFrom = trim((string) $request->string('date_from', ''));
        if ($dateFrom !== '') {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        $dateTo = trim((string) $request->string('date_to', ''));
        if ($dateTo !== '') {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        return $query;
    }
}
