<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesAdminListing;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ShiprocketService;
use App\Models\SiteSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    use HandlesAdminListing;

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
            'orders' => $query->paginate($perPage)->withQueryString(),
            'stats' => $stats,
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

        $updated = Order::query()
            ->whereIn('id', $validated['ids'])
            ->update(['status' => $validated['status']]);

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

    public function pushToShiprocket(Order $order, ShiprocketService $shiprocket): RedirectResponse
    {
        if ($order->shiprocket_order_id) {
            return back()->with('error', 'Order #'.$order->order_number.' is already pushed to Shiprocket ('.$order->shiprocket_order_id.').');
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

            return back()->with('success', 'Shiprocket shipment created'.$modeLabel.': '.$res['order_id']);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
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

    public function shiprocketWebhook(Request $request): \Illuminate\Http\JsonResponse
    {
        $orderNumber = (string) $request->input('order_id', '');
        $shipmentId = (string) $request->input('shipment_id', '');
        $srStatus = (string) $request->input('current_status', $request->input('shipment_status', ''));

        $order = Order::query()
            ->when($orderNumber !== '', fn ($q) => $q->where('order_number', $orderNumber))
            ->when($orderNumber === '' && $shipmentId !== '', fn ($q) => $q->where('shiprocket_shipment_id', $shipmentId))
            ->first();

        if (! $order) {
            return response()->json(['ok' => false, 'message' => 'Order not found'], 404);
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

    private function mapShiprocketOrderStatus(string $srStatus, string $current): string
    {
        $upper = strtoupper(trim($srStatus));

        if (str_contains($upper, 'DELIVERED')) {
            return 'Delivered';
        }

        if (str_contains($upper, 'CANCEL')) {
            return 'Cancelled';
        }

        if (str_contains($upper, 'TRANSIT') || str_contains($upper, 'PICKED') || str_contains($upper, 'SHIPPED') || str_contains($upper, 'OUT FOR DELIVERY')) {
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
            'pincode',
            'razorpay_payment_id',
            'coupon_code',
        ]);

        $status = (string) $request->string('status', 'all');
        if ($status !== '' && $status !== 'all') {
            $query->where('status', $status);
        }

        $paymentMethod = (string) $request->string('payment_method', 'all');
        if ($paymentMethod !== '' && $paymentMethod !== 'all') {
            $query->where('payment_method', $paymentMethod);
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
