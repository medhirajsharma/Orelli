<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\SiteSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class CustomerAuthController extends Controller
{
    public function sendOtp(Request $request): JsonResponse
    {
        $raw = preg_replace('/[^0-9]/', '', (string) $request->input('phone', ''));
        $phone = strlen($raw) >= 10 ? substr($raw, -10) : '';

        if (strlen($phone) !== 10) {
            return response()->json([
                'ok' => false,
                'message' => 'Please enter a valid 10-digit Indian mobile number.',
            ], 422);
        }

        $otp = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);

        $customer = Customer::query()->firstOrCreate(
            ['phone' => $phone],
            ['beans_balance' => 150]
        );

        $customer->update([
            'otp_code' => Hash::make($otp),
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        $settings = SiteSetting::allMap();
        $webhookUrl = trim((string) ($settings['otp_sms_webhook_url'] ?? ''));
        if ($webhookUrl !== '') {
            try {
                Http::timeout(4)->post($webhookUrl, [
                    'phone' => '91'.$phone,
                    'otp' => $otp,
                    'brand' => (string) ($settings['brand_full_name'] ?? 'Orelli Coffee'),
                ]);
            } catch (Throwable) {
                // Keep OTP verification non-blocking if external SMS hook fails transiently
            }
        }

        $testMode = array_key_exists('otp_test_mode', $settings)
            ? (bool) $settings['otp_test_mode']
            : true;

        $payload = [
            'ok' => true,
            'phone' => '+91 '.$phone,
            'message' => 'OTP sent to +91 '.$phone,
        ];

        if ($testMode || ! app()->isProduction()) {
            $payload['demo_otp'] = $otp;
        }

        return response()->json($payload);
    }

    public function verifyOtp(Request $request): JsonResponse
    {
        $raw = preg_replace('/[^0-9]/', '', (string) $request->input('phone', ''));
        $phone = strlen($raw) >= 10 ? substr($raw, -10) : '';
        $otp = preg_replace('/[^0-9]/', '', (string) $request->input('otp', ''));

        if (strlen($phone) !== 10 || strlen($otp) !== 4) {
            return response()->json([
                'ok' => false,
                'message' => 'Please provide valid mobile number and 4-digit OTP.',
            ], 422);
        }

        $customer = Customer::query()->where('phone', $phone)->first();

        if (! $customer || ! $customer->otp_code || ! $customer->otp_expires_at || $customer->otp_expires_at->isPast()) {
            return response()->json([
                'ok' => false,
                'message' => 'OTP has expired or was not requested. Please tap Resend Code.',
            ], 422);
        }

        if (! Hash::check($otp, $customer->otp_code)) {
            return response()->json([
                'ok' => false,
                'message' => 'Incorrect OTP. Please try again.',
            ], 422);
        }

        $guestCart = $request->input('guest_cart');
        $mergedCart = $this->mergeCartItems(
            is_array($customer->cart_json) ? $customer->cart_json : [],
            is_array($guestCart) ? $guestCart : []
        );

        $customer->update([
            'otp_code' => null,
            'otp_expires_at' => null,
            'last_login_at' => now(),
            'cart_json' => $mergedCart,
        ]);

        // Link any prior orders with this phone number to this customer account
        Order::query()
            ->whereNull('customer_id')
            ->where('customer_phone', 'like', '%'.$phone.'%')
            ->update(['customer_id' => $customer->id]);

        self::ensureSubscriptionsFromOrders($customer);
        $customer->refresh();

        $request->session()->put('orelli_customer_id', $customer->id);

        return response()->json([
            'ok' => true,
            'customer' => $customer->toAccountPayload(),
            'cart' => $mergedCart,
            'orders' => self::ordersForCustomerPayload($customer),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $customer = $this->currentCustomer($request);
        if (! $customer) {
            return response()->json([
                'ok' => true,
                'authenticated' => false,
                'customer' => null,
            ]);
        }

        self::ensureSubscriptionsFromOrders($customer);
        $customer->refresh();

        return response()->json([
            'ok' => true,
            'authenticated' => true,
            'customer' => $customer->toAccountPayload(),
            'cart' => is_array($customer->cart_json) ? $customer->cart_json : [],
            'orders' => self::ordersForCustomerPayload($customer),
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $customer = $this->currentCustomer($request);
        if (! $customer) {
            return response()->json(['ok' => false, 'message' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:120'],
            'shipping_address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'string', 'max:20'],
        ]);

        $addresses = $customer->resolvedAddresses();
        if ($addresses === []) {
            $addresses = [[
                'id' => 'primary-home',
                'label' => 'Home',
                'name' => $validated['name'],
                'phone' => '+91 '.$customer->phone,
                'address_line' => $validated['shipping_address'],
                'landmark' => '',
                'city' => $validated['city'],
                'pincode' => $validated['pincode'],
                'is_default' => true,
            ]];
        } else {
            foreach ($addresses as &$addr) {
                if (! empty($addr['is_default'])) {
                    $addr['name'] = $validated['name'];
                    $addr['address_line'] = $validated['shipping_address'];
                    $addr['city'] = $validated['city'];
                    $addr['pincode'] = $validated['pincode'];
                    break;
                }
            }
            unset($addr);
        }

        $customer->update([
            ...$validated,
            'addresses_json' => $addresses,
        ]);

        return response()->json([
            'ok' => true,
            'customer' => $customer->fresh()?->toAccountPayload() ?? $customer->toAccountPayload(),
        ]);
    }

    public function saveAddress(Request $request): JsonResponse
    {
        $customer = $this->currentCustomer($request);
        if (! $customer) {
            return response()->json(['ok' => false, 'message' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'id' => ['nullable', 'string', 'max:60'],
            'label' => ['required', 'string', 'max:40'],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'address_line' => ['required', 'string', 'max:500'],
            'landmark' => ['nullable', 'string', 'max:160'],
            'city' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'string', 'max:20'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $addresses = $customer->resolvedAddresses();
        $addrId = trim((string) ($validated['id'] ?? '')) ?: 'addr-'.Str::lower(Str::random(6));
        $makeDefault = (bool) ($validated['is_default'] ?? false) || $addresses === [];

        $record = [
            'id' => $addrId,
            'label' => trim($validated['label']),
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
            'address_line' => trim($validated['address_line']),
            'landmark' => trim((string) ($validated['landmark'] ?? '')),
            'city' => trim($validated['city']),
            'pincode' => trim($validated['pincode']),
            'is_default' => $makeDefault,
        ];

        $replaced = false;
        foreach ($addresses as &$existing) {
            if ($makeDefault) {
                $existing['is_default'] = false;
            }
            if (($existing['id'] ?? '') === $addrId) {
                $existing = $record;
                $replaced = true;
            }
        }
        unset($existing);

        if (! $replaced) {
            $addresses[] = $record;
        }

        $defaultAddr = collect($addresses)->firstWhere('is_default', true) ?? $addresses[0];
        $customer->update([
            'addresses_json' => array_values($addresses),
            'name' => (string) ($defaultAddr['name'] ?? $customer->name),
            'shipping_address' => (string) ($defaultAddr['address_line'] ?? $customer->shipping_address),
            'city' => (string) ($defaultAddr['city'] ?? $customer->city),
            'pincode' => (string) ($defaultAddr['pincode'] ?? $customer->pincode),
        ]);

        return response()->json([
            'ok' => true,
            'customer' => $customer->fresh()?->toAccountPayload() ?? $customer->toAccountPayload(),
        ]);
    }

    public function deleteAddress(Request $request, string $addressId): JsonResponse
    {
        $customer = $this->currentCustomer($request);
        if (! $customer) {
            return response()->json(['ok' => false, 'message' => 'Unauthenticated'], 401);
        }

        $addresses = array_values(array_filter(
            $customer->resolvedAddresses(),
            fn (array $addr): bool => ($addr['id'] ?? '') !== $addressId
        ));

        if ($addresses !== [] && ! collect($addresses)->contains('is_default', true)) {
            $addresses[0]['is_default'] = true;
        }

        $defaultAddr = $addresses[0] ?? null;
        $customer->update([
            'addresses_json' => $addresses,
            'shipping_address' => $defaultAddr ? (string) ($defaultAddr['address_line'] ?? '') : null,
            'city' => $defaultAddr ? (string) ($defaultAddr['city'] ?? '') : null,
            'pincode' => $defaultAddr ? (string) ($defaultAddr['pincode'] ?? '') : null,
        ]);

        return response()->json([
            'ok' => true,
            'customer' => $customer->fresh()?->toAccountPayload() ?? $customer->toAccountPayload(),
        ]);
    }

    public function updateSubscription(Request $request): JsonResponse
    {
        $customer = $this->currentCustomer($request);
        if (! $customer) {
            return response()->json(['ok' => false, 'message' => 'Unauthenticated'], 401);
        }

        $validated = $request->validate([
            'id' => ['required', 'string', 'max:80'],
            'status' => ['nullable', 'in:Active,Paused,Cancelled'],
            'frequency' => ['nullable', 'string', 'max:100'],
        ]);

        $subs = is_array($customer->subscriptions_json) ? $customer->subscriptions_json : [];
        foreach ($subs as &$sub) {
            if (($sub['id'] ?? '') === $validated['id']) {
                if (! empty($validated['status'])) {
                    $sub['status'] = $validated['status'];
                }
                if (! empty($validated['frequency'])) {
                    $sub['frequency'] = $validated['frequency'];
                }
                $sub['updated_at'] = now()->timezone('Asia/Kolkata')->format('d M Y');
                break;
            }
        }
        unset($sub);

        $customer->update(['subscriptions_json' => array_values($subs)]);

        return response()->json([
            'ok' => true,
            'customer' => $customer->fresh()?->toAccountPayload() ?? $customer->toAccountPayload(),
        ]);
    }

    public function cancelOrder(Request $request, string $orderNumber): JsonResponse
    {
        $customer = $this->currentCustomer($request);
        if (! $customer) {
            return response()->json(['ok' => false, 'message' => 'Unauthenticated'], 401);
        }

        $order = $this->findCustomerOrder($customer, $orderNumber);
        if (! $order) {
            return response()->json(['ok' => false, 'message' => 'Order not found.'], 404);
        }

        if ($order->status !== 'Processing (Express 1-2 Days)') {
            return response()->json([
                'ok' => false,
                'message' => 'Only orders currently in Processing can be cancelled online. Contact support for dispatched orders.',
            ], 422);
        }

        $reason = trim((string) $request->input('reason', ''));
        $note = 'Cancelled by customer on '.now()->timezone('Asia/Kolkata')->format('d M Y, h:i A').' IST'.($reason !== '' ? ' — '.$reason : '');

        $order->update([
            'status' => 'Cancelled',
            'notes' => trim(($order->notes ? $order->notes."\n" : '').$note),
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Order '.$order->order_number.' cancelled.',
            'orders' => self::ordersForCustomerPayload($customer),
        ]);
    }

    public function invoice(Request $request, string $orderNumber): View
    {
        $customer = $this->currentCustomer($request);
        if (! $customer) {
            abort(403, 'Please sign in with your mobile OTP to view your invoice.');
        }

        $order = $this->findCustomerOrder($customer, $orderNumber);
        if (! $order) {
            abort(404, 'Invoice not found for this account.');
        }

        return view('admin.order-invoice', [
            'order' => $order,
            'settings' => SiteSetting::allMap(),
            'backUrl' => route('home').'#account',
            'backLabel' => 'Back to My Account',
        ]);
    }

    public function syncCart(Request $request): JsonResponse
    {
        $customer = $this->currentCustomer($request);
        if (! $customer) {
            return response()->json(['ok' => false, 'synced' => false]);
        }

        $items = $request->input('cart', []);
        if (! is_array($items)) {
            $items = [];
        }

        $sanitized = $this->sanitizeCartItems($items);
        $customer->update(['cart_json' => $sanitized]);

        return response()->json([
            'ok' => true,
            'synced' => true,
            'cart' => $sanitized,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->session()->forget('orelli_customer_id');

        return response()->json(['ok' => true]);
    }

    public static function currentCustomerFromSession(Request $request): ?Customer
    {
        $id = $request->session()->get('orelli_customer_id');
        if (! is_numeric($id)) {
            return null;
        }

        return Customer::query()->find((int) $id);
    }

    /**
     * @return array<string, mixed>
     */
    public static function formatOrderPayload(Order $ord): array
    {
        $itemsSummary = collect($ord->items_json)
            ->map(fn (array $it): string => ((int) ($it['qty'] ?? 1)).' × '.((string) ($it['title'] ?? 'Item')))
            ->implode(', ');

        return [
            'id' => $ord->order_number,
            'db_id' => $ord->id,
            'date' => $ord->created_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A') ?? 'Recent',
            'created_iso' => $ord->created_at?->toIso8601String(),
            'items' => $itemsSummary,
            'items_json' => $ord->items_json,
            'subtotal' => $ord->subtotal,
            'discount_amount' => $ord->discount_amount,
            'coupon_code' => $ord->coupon_code,
            'shipping_fee' => $ord->shipping_fee,
            'total_amount' => $ord->total_amount,
            'total' => '₹'.number_format($ord->total_amount),
            'customer_name' => $ord->customer_name,
            'customer_phone' => $ord->customer_phone,
            'customer_email' => $ord->customer_email,
            'shipping_address' => $ord->shipping_address,
            'city' => $ord->city,
            'pincode' => $ord->pincode,
            'status' => $ord->status,
            'payment_method' => $ord->payment_method,
            'payment_status' => $ord->payment_status,
            'razorpay_payment_id' => $ord->razorpay_payment_id,
            'notes' => $ord->notes,
            'can_cancel' => $ord->status === 'Processing (Express 1-2 Days)',
            'invoice_url' => route('storefront.orders.invoice', ['orderNumber' => $ord->order_number]),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function ordersForCustomerPayload(Customer $customer): array
    {
        return Order::query()
            ->where(function ($q) use ($customer) {
                $q->where('customer_id', $customer->id)
                    ->orWhere('customer_phone', 'like', '%'.$customer->phone.'%');
            })
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (Order $ord): array => self::formatOrderPayload($ord))
            ->values()
            ->all();
    }

    /**
     * Ensure subscription plans ordered by the customer appear in their Manage Subscriptions ledger.
     *
     * @param  array<int, array<string, mixed>>|null  $itemsOverride
     */
    public static function ensureSubscriptionsFromOrders(Customer $customer, ?array $itemsOverride = null, ?string $sourceOrderNumber = null): void
    {
        $subs = is_array($customer->subscriptions_json) ? $customer->subscriptions_json : [];
        $byKey = [];
        foreach ($subs as $s) {
            if (! empty($s['id'])) {
                $byKey[(string) $s['id']] = $s;
            }
        }

        $ordersToScan = [];
        if ($itemsOverride !== null) {
            $ordersToScan[] = [
                'order_number' => $sourceOrderNumber ?? 'Recent',
                'date' => now()->timezone('Asia/Kolkata')->format('d M Y'),
                'items' => $itemsOverride,
            ];
        } else {
            $recentOrders = Order::query()
                ->where(function ($q) use ($customer) {
                    $q->where('customer_id', $customer->id)
                        ->orWhere('customer_phone', 'like', '%'.$customer->phone.'%');
                })
                ->where('status', '!=', 'Cancelled')
                ->latest()
                ->limit(25)
                ->get();

            foreach ($recentOrders as $ord) {
                $ordersToScan[] = [
                    'order_number' => $ord->order_number,
                    'date' => $ord->created_at?->timezone('Asia/Kolkata')->format('d M Y') ?? 'Recent',
                    'items' => $ord->items_json,
                ];
            }
        }

        $changed = false;
        foreach ($ordersToScan as $entry) {
            foreach ($entry['items'] as $it) {
                if (empty($it['isSub'])) {
                    continue;
                }
                $title = (string) ($it['title'] ?? 'Orelli Capsules');
                $variant = (string) ($it['variant'] ?? '');
                $subKey = 'sub-'.Str::slug($title.'-'.$entry['order_number'].'-'.substr(md5($variant), 0, 6));
                if (! isset($byKey[$subKey])) {
                    $freq = (string) ($it['subFreq'] ?? '');
                    if ($freq === '' && preg_match('/Every\s+\d+\s+weeks(?:\s*\([^)]+\))?/i', $variant, $m)) {
                        $freq = $m[0];
                    }
                    $byKey[$subKey] = [
                        'id' => $subKey,
                        'title' => $title,
                        'variant' => $variant,
                        'frequency' => $freq !== '' ? $freq : 'Every 4 weeks (Most Popular)',
                        'price' => (int) ($it['price'] ?? 499),
                        'qty' => max(1, (int) ($it['qty'] ?? 1)),
                        'color' => (string) ($it['color'] ?? '#154734'),
                        'status' => 'Active',
                        'source_order' => $entry['order_number'],
                        'started_at' => $entry['date'],
                        'updated_at' => $entry['date'],
                    ];
                    $changed = true;
                }
            }
        }

        if ($changed) {
            $customer->update(['subscriptions_json' => array_values($byKey)]);
        }
    }

    private function findCustomerOrder(Customer $customer, string $orderNumber): ?Order
    {
        return Order::query()
            ->where('order_number', $orderNumber)
            ->where(function ($q) use ($customer) {
                $q->where('customer_id', $customer->id)
                    ->orWhere('customer_phone', 'like', '%'.$customer->phone.'%');
            })
            ->first();
    }

    private function currentCustomer(Request $request): ?Customer
    {
        return self::currentCustomerFromSession($request);
    }

    /**
     * @param  array<int, array<string, mixed>>  $existing
     * @param  array<int, mixed>  $incoming
     * @return array<int, array<string, mixed>>
     */
    private function mergeCartItems(array $existing, array $incoming): array
    {
        $byId = [];
        foreach ($this->sanitizeCartItems($existing) as $item) {
            $byId[(string) $item['id']] = $item;
        }
        foreach ($this->sanitizeCartItems($incoming) as $item) {
            $id = (string) $item['id'];
            if (isset($byId[$id])) {
                $byId[$id]['qty'] = max((int) $byId[$id]['qty'], (int) $item['qty']);
            } else {
                $byId[$id] = $item;
            }
        }

        return array_values($byId);
    }

    /**
     * @param  array<int, mixed>  $items
     * @return array<int, array<string, mixed>>
     */
    private function sanitizeCartItems(array $items): array
    {
        $clean = [];
        foreach ($items as $raw) {
            if (! is_array($raw) || empty($raw['id']) || empty($raw['title'])) {
                continue;
            }
            $clean[] = [
                'id' => substr((string) $raw['id'], 0, 120),
                'title' => substr((string) $raw['title'], 0, 160),
                'variant' => substr((string) ($raw['variant'] ?? ''), 0, 200),
                'price' => max(1, (int) ($raw['price'] ?? 0)),
                'qty' => max(1, min(100, (int) ($raw['qty'] ?? 1))),
                'color' => substr((string) ($raw['color'] ?? '#154734'), 0, 30),
                'isSub' => (bool) ($raw['isSub'] ?? false),
                'subFreq' => ! empty($raw['subFreq']) ? substr((string) $raw['subFreq'], 0, 80) : null,
            ];
        }

        return $clean;
    }
}
