<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\HandlesAdminListing;
use App\Http\Controllers\Controller;
use App\Http\Controllers\CustomerAuthController;
use App\Models\Order;
use App\Models\SiteSetting;
use App\Models\Subscription;
use App\Support\IndianAddress;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubscriptionController extends Controller
{
    use HandlesAdminListing;

    public function index(Request $request): Response
    {
        CustomerAuthController::syncAllSubscriptionsFromOrders();

        $perPage = $this->resolvePerPage($request, 15);
        $query = $this->filteredQuery($request);

        $sort = (string) $request->string('sort', 'next_dispatch');
        match ($sort) {
            'newest' => $query->orderByDesc('id'),
            'value_desc' => $query->orderByRaw('(qty * unit_price) DESC')->orderBy('next_dispatch_date'),
            default => $query->orderByRaw("CASE status WHEN 'Active' THEN 0 WHEN 'Paused' THEN 1 ELSE 2 END")->orderBy('next_dispatch_date')->orderBy('id'),
        };

        $today = Carbon::today('Asia/Kolkata')->format('Y-m-d');
        $in7Days = Carbon::today('Asia/Kolkata')->addDays(7)->format('Y-m-d');

        $stats = [
            'total' => Subscription::query()->count(),
            'active_count' => Subscription::query()->where('status', 'Active')->count(),
            'due_today' => Subscription::query()->where('status', 'Active')->whereDate('next_dispatch_date', '<=', $today)->count(),
            'due_7_days' => Subscription::query()->where('status', 'Active')->whereDate('next_dispatch_date', '<=', $in7Days)->count(),
            'paused_count' => Subscription::query()->where('status', 'Paused')->count(),
            'cancelled_count' => Subscription::query()->where('status', 'Cancelled')->count(),
            'active_value' => (int) Subscription::query()->where('status', 'Active')->selectRaw('COALESCE(SUM(qty * unit_price), 0) as agg')->value('agg'),
        ];

        $settings = SiteSetting::allMap();
        $rawFreqs = $settings['subscription_frequencies_json'] ?? [];
        $configuredFreqs = is_array($rawFreqs) ? $rawFreqs : json_decode((string) $rawFreqs, true);
        $dbFreqs = Subscription::query()->select('frequency')->distinct()->pluck('frequency')->toArray();
        $frequencies = array_values(array_unique(array_filter(array_merge(
            self::frequencyLabels(is_array($configuredFreqs) ? $configuredFreqs : []),
            array_map(fn ($f): string => trim((string) $f), $dbFreqs)
        ), fn (string $f): bool => $f !== '')));

        $paginator = $query->paginate($perPage)->withQueryString();
        $paginator->getCollection()->transform(function (Subscription $sub): array {
            return [
                'id' => $sub->id,
                'subscription_key' => $sub->subscription_key,
                'source_order_number' => $sub->source_order_number,
                'customer_name' => $sub->customer_name,
                'customer_phone' => $sub->customer_phone,
                'customer_email' => $sub->customer_email,
                'shipping_address' => $sub->shipping_address,
                'city' => $sub->city,
                'state' => $sub->state,
                'pincode' => $sub->pincode,
                'title' => $sub->title,
                'variant' => $sub->variant,
                'color' => $sub->color ?: '#154734',
                'qty' => $sub->qty,
                'unit_price' => $sub->unit_price,
                'line_total' => $sub->qty * $sub->unit_price,
                'frequency' => $sub->frequency,
                'interval_days' => $sub->interval_days,
                'status' => $sub->status,
                'started_at' => $sub->started_at->format('Y-m-d'),
                'started_label' => $sub->started_at->format('d M Y'),
                'last_dispatched_at' => $sub->last_dispatched_at?->format('d M Y'),
                'next_dispatch_date' => $sub->next_dispatch_date->format('Y-m-d'),
                'next_dispatch_label' => $sub->next_dispatch_date->format('d M Y'),
                'days_until_next' => $sub->daysUntilNext(),
                'upcoming_dates' => $sub->upcomingScheduleDates(4),
                'total_dispatches' => $sub->total_dispatches,
                'notes' => $sub->notes,
            ];
        });

        return Inertia::render('admin/Subscriptions', [
            'subscriptions' => $paginator,
            'stats' => $stats,
            'frequencies' => $frequencies,
            'states' => IndianAddress::STATES,
            'filters' => [
                'search' => $this->resolveSearch($request),
                'queue' => (string) $request->string('queue', 'all'),
                'status' => (string) $request->string('status', 'all'),
                'frequency' => (string) $request->string('frequency', 'all'),
                'date_from' => (string) $request->string('date_from', ''),
                'date_to' => (string) $request->string('date_to', ''),
                'sort' => $sort,
                'per_page' => $perPage,
            ],
        ]);
    }

    /**
     * Settings store frequencies either as plain strings ("Every 2 Weeks") or as
     * {label, days} objects. Normalise both to a list of label strings.
     *
     * @param  array<int|string, mixed>  $configured
     * @return list<string>
     */
    public static function frequencyLabels(array $configured): array
    {
        $labels = [];
        foreach ($configured as $entry) {
            if (is_array($entry)) {
                $label = trim((string) ($entry['label'] ?? ''));
            } elseif (is_scalar($entry)) {
                $label = trim((string) $entry);
            } else {
                $label = '';
            }
            if ($label !== '') {
                $labels[] = $label;
            }
        }

        return $labels;
    }

    public function update(Request $request, Subscription $subscription): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:Active,Paused,Cancelled'],
            'frequency' => ['required', 'string', 'max:100'],
            'next_dispatch_date' => ['required', 'date'],
            'shipping_address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['nullable', 'string', Rule::in(IndianAddress::STATES)],
            'pincode' => ['required', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated['interval_days'] = Subscription::parseIntervalDays($validated['frequency']);
        $subscription->update($validated);

        return back()->with('success', 'Subscription dispatch plan updated for '.$subscription->customer_name.'.');
    }

    public function dispatchCycle(Subscription $subscription): RedirectResponse
    {
        if ($subscription->status === 'Cancelled') {
            return back()->with('error', 'Cannot dispatch a cancelled subscription.');
        }

        $settings = SiteSetting::allMap();
        $freeMin = (int) ($settings['free_shipping_threshold'] ?? 899);
        $stdShip = (int) ($settings['standard_shipping_fee'] ?? 139);
        $subtotal = $subscription->qty * $subscription->unit_price;
        $shipping = ($subtotal >= $freeMin || $subtotal === 0) ? 0 : $stdShip;

        $orderNumber = self::generateRefillOrderNumber();

        $cycleNo = $subscription->total_dispatches + 1;
        Order::query()->create([
            'customer_id' => $subscription->customer_id,
            'order_number' => $orderNumber,
            'customer_name' => $subscription->customer_name,
            'customer_phone' => $subscription->customer_phone,
            'customer_email' => $subscription->customer_email,
            'shipping_address' => $subscription->shipping_address,
            'city' => $subscription->city,
            'state' => $subscription->state,
            'pincode' => $subscription->pincode,
            'payment_method' => 'Subscription Auto-Refill',
            'payment_status' => 'Pending',
            'subtotal' => $subtotal,
            'discount_amount' => 0,
            'coupon_code' => null,
            'shipping_fee' => $shipping,
            'total_amount' => $subtotal + $shipping,
            'status' => 'Processing (Express 1-2 Days)',
            'items_json' => [[
                'title' => $subscription->title,
                'variant' => $subscription->variant,
                'price' => $subscription->unit_price,
                'qty' => $subscription->qty,
                'color' => $subscription->color ?: '#154734',
                'isSub' => true,
                'subFreq' => $subscription->frequency,
            ]],
            'notes' => 'Subscription refill dispatch #'.$cycleNo.' ('.$subscription->frequency.') from plan '.$subscription->subscription_key,
        ]);

        $today = Carbon::today('Asia/Kolkata');
        $base = $subscription->next_dispatch_date->lt($today) ? $today : $subscription->next_dispatch_date->copy();
        $nextDate = $base->addDays(max(1, $subscription->interval_days));

        // Keep the current status (a manual dispatch of a Paused plan should not silently re-activate it).
        $subscription->update([
            'last_dispatched_at' => $today->format('Y-m-d'),
            'next_dispatch_date' => $nextDate->format('Y-m-d'),
            'total_dispatches' => $cycleNo,
        ]);

        return back()->with('success', 'Created Refill Order #'.$orderNumber.' and scheduled next dispatch for '.$nextDate->format('d M Y').'.');
    }

    private static function generateRefillOrderNumber(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $suffix = '';
            for ($i = 0; $i < 8; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $candidate = 'ORL-S'.$suffix;
            if (! Order::query()->where('order_number', $candidate)->exists()) {
                return $candidate;
            }
        }

        return 'ORL-S'.strtoupper(bin2hex(random_bytes(6)));
    }

    public function skipCycle(Subscription $subscription): RedirectResponse
    {
        if ($subscription->status === 'Cancelled') {
            return back()->with('error', 'Cancelled subscription cannot be skipped.');
        }

        $nextDate = $subscription->next_dispatch_date->copy()->addDays(max(1, $subscription->interval_days));
        $subscription->update([
            'next_dispatch_date' => $nextDate->format('Y-m-d'),
        ]);

        return back()->with('success', 'Skipped cycle. Next dispatch moved to '.$nextDate->format('d M Y').'.');
    }

    public function bulkStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:subscriptions,id'],
            'status' => ['required', 'in:Active,Paused,Cancelled'],
        ]);

        $count = Subscription::query()->whereIn('id', $validated['ids'])->update(['status' => $validated['status']]);

        return back()->with('success', $count.' subscription(s) marked '.$validated['status'].'.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $query = $this->filteredQuery($request)
            ->orderBy('next_dispatch_date')
            ->orderBy('id');
        $filename = 'orelli-dispatch-schedule-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fputcsv($out, [
                'Next Dispatch Date',
                'Days Until Next',
                'Status',
                'Customer Name',
                'Phone',
                'City',
                'State',
                'Pincode',
                'Shipping Address',
                'Blend / Product',
                'Variant',
                'Qty',
                'Plan Total (INR)',
                'Frequency',
                'Dispatches Count',
                'Source Order #',
            ]);

            foreach ($query->cursor() as $sub) {
                fputcsv($out, [
                    $sub->next_dispatch_date->format('Y-m-d'),
                    $sub->daysUntilNext(),
                    $sub->status,
                    $sub->customer_name,
                    $sub->customer_phone,
                    $sub->city,
                    $sub->state ?? '',
                    $sub->pincode,
                    $sub->shipping_address,
                    $sub->title,
                    $sub->variant,
                    $sub->qty,
                    $sub->qty * $sub->unit_price,
                    $sub->frequency,
                    $sub->total_dispatches,
                    $sub->source_order_number ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return Builder<Subscription>
     */
    private function filteredQuery(Request $request): Builder
    {
        $query = Subscription::query();

        $this->applySearchFilter($query, $this->resolveSearch($request), [
            'subscription_key',
            'source_order_number',
            'customer_name',
            'customer_phone',
            'customer_email',
            'city',
            'pincode',
            'title',
            'variant',
        ]);

        $today = Carbon::today('Asia/Kolkata');
        $queue = (string) $request->string('queue', 'all');
        match ($queue) {
            'due_today' => $query->where('status', 'Active')->whereDate('next_dispatch_date', '<=', $today->format('Y-m-d')),
            'next_7_days' => $query->where('status', 'Active')->whereDate('next_dispatch_date', '<=', $today->copy()->addDays(7)->format('Y-m-d')),
            'next_30_days' => $query->where('status', 'Active')->whereDate('next_dispatch_date', '<=', $today->copy()->addDays(30)->format('Y-m-d')),
            'paused' => $query->where('status', 'Paused'),
            'cancelled' => $query->where('status', 'Cancelled'),
            default => null,
        };

        $status = (string) $request->string('status', 'all');
        if (in_array($status, ['Active', 'Paused', 'Cancelled'], true)) {
            $query->where('status', $status);
        }

        $frequency = (string) $request->string('frequency', 'all');
        if ($frequency !== '' && $frequency !== 'all') {
            $query->where('frequency', $frequency);
        }

        $dateFrom = trim((string) $request->string('date_from', ''));
        if ($dateFrom !== '') {
            $query->whereDate('next_dispatch_date', '>=', $dateFrom);
        }

        $dateTo = trim((string) $request->string('date_to', ''));
        if ($dateTo !== '') {
            $query->whereDate('next_dispatch_date', '<=', $dateTo);
        }

        return $query;
    }
}
