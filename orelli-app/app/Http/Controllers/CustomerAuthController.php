<?php

namespace App\Http\Controllers;

use App\Models\Blend;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;
use App\Models\SiteSetting;
use App\Models\Subscription;
use App\Services\OrderWhatsApp;
use App\Services\WhatsAppOtp;
use App\Support\IndianAddress;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class CustomerAuthController extends Controller
{
    /** Wrong OTP entries allowed before the code is invalidated. */
    public const OTP_MAX_ATTEMPTS = 5;

    /** OTP sends allowed per phone number per 10 minutes. */
    public const OTP_SENDS_PER_WINDOW = 5;

    /** Payment statuses for which an order is considered genuinely placed. */
    public const CONFIRMED_PAYMENT_STATUSES = ['Paid', 'COD'];

    public const REFILL_PAYMENT_METHOD = 'Subscription Auto-Refill';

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

        // Per-phone send limit (in addition to the per-IP route throttle)
        $sendKey = 'otp-send:'.$phone;
        if (RateLimiter::tooManyAttempts($sendKey, self::OTP_SENDS_PER_WINDOW)) {
            return response()->json([
                'ok' => false,
                'message' => 'Too many OTP requests for this number. Please try again in a few minutes.',
            ], 429);
        }
        RateLimiter::hit($sendKey, 600);

        $otp = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);

        $customer = Customer::query()->firstOrCreate(
            ['phone' => $phone],
            ['beans_balance' => 150]
        );

        $customer->update([
            'otp_code' => Hash::make($otp),
            'otp_expires_at' => now()->addMinutes(10),
            'otp_attempts' => 0,
        ]);

        $settings = SiteSetting::allMap();
        $webhookUrl = trim((string) ($settings['otp_sms_webhook_url'] ?? ''));
        $whatsApp = new WhatsAppOtp($settings);
        $onWhatsApp = $whatsApp->isEnabled();

        if ($onWhatsApp) {
            try {
                $whatsApp->send($phone, $otp);
            } catch (RuntimeException $e) {
                Log::warning('WhatsApp OTP could not be sent: '.$e->getMessage());
                $customer->update(['otp_code' => null, 'otp_expires_at' => null]);

                return response()->json([
                    'ok' => false,
                    'message' => 'We could not send the OTP on WhatsApp. Please try again in a minute.',
                ], 502);
            }
        } elseif ($webhookUrl !== '') {
            try {
                Http::timeout(4)->post($webhookUrl, [
                    'phone' => '91'.$phone,
                    'otp' => $otp,
                    'brand' => (string) ($settings['brand_full_name'] ?? 'Orelli Coffee'),
                ]);
            } catch (Throwable) {
                // Keep OTP verification non-blocking if external SMS hook fails transiently
            }
        } elseif (app()->isProduction()) {
            return response()->json([
                'ok' => false,
                'message' => 'Login is not available right now. You can still place your order without logging in.',
            ], 503);
        }

        // Test mode must be explicitly enabled; a missing setting means OFF.
        $testMode = array_key_exists('otp_test_mode', $settings) && (bool) $settings['otp_test_mode'];

        $payload = [
            'ok' => true,
            'phone' => '+91 '.$phone,
            'message' => ($onWhatsApp ? 'OTP sent on WhatsApp to +91 ' : 'OTP sent to +91 ').$phone,
        ];

        // Never reveal the OTP in production or once WhatsApp delivers it. Otherwise show it when
        // test mode is on or when no SMS gateway is configured (local login is impossible without it).
        if (! $onWhatsApp && ! app()->isProduction() && ($testMode || $webhookUrl === '')) {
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

        if ((int) $customer->otp_attempts >= self::OTP_MAX_ATTEMPTS) {
            $customer->update(['otp_code' => null, 'otp_expires_at' => null, 'otp_attempts' => 0]);

            return response()->json([
                'ok' => false,
                'message' => 'Too many incorrect attempts. Please request a new OTP.',
            ], 422);
        }

        if (! Hash::check($otp, $customer->otp_code)) {
            $customer->increment('otp_attempts');
            $attempts = (int) $customer->fresh()?->otp_attempts;

            if ($attempts >= self::OTP_MAX_ATTEMPTS) {
                $customer->update(['otp_code' => null, 'otp_expires_at' => null, 'otp_attempts' => 0]);

                return response()->json([
                    'ok' => false,
                    'message' => 'Too many incorrect attempts. Please request a new OTP.',
                ], 422);
            }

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
            'otp_attempts' => 0,
            'last_login_at' => now(),
            'cart_json' => $mergedCart,
        ]);

        // Link any prior orders with this phone number to this customer account
        self::wherePhoneMatches(Order::query()->whereNull('customer_id'), $phone)
            ->update(['customer_id' => $customer->id]);

        self::ensureSubscriptionsFromOrders($customer);
        $customer->refresh();

        // Prevent session fixation: issue a fresh session id on login
        $request->session()->regenerate();
        $request->session()->put('orelli_customer_id', $customer->id);

        return response()->json([
            'ok' => true,
            'customer' => $customer->toAccountPayload(),
            'cart' => $mergedCart,
            'orders' => self::ordersForCustomerPayload($customer),
            'csrf_token' => csrf_token(),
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
            ...IndianAddress::rules(),
        ], IndianAddress::messages());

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
                'state' => $validated['state'],
                'pincode' => $validated['pincode'],
                'is_default' => true,
            ]];
        } else {
            foreach ($addresses as &$addr) {
                if (! empty($addr['is_default'])) {
                    $addr['name'] = $validated['name'];
                    $addr['address_line'] = $validated['shipping_address'];
                    $addr['city'] = $validated['city'];
                    $addr['state'] = $validated['state'];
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
            'phone' => ['required', 'string', 'max:30', IndianAddress::mobileRule()],
            'address_line' => ['required', 'string', 'max:500'],
            'landmark' => ['nullable', 'string', 'max:160'],
            ...IndianAddress::rules(),
            'is_default' => ['nullable', 'boolean'],
        ], IndianAddress::messages());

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
            'state' => $validated['state'],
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
            'state' => ($defaultAddr['state'] ?? '') ?: null,
            'pincode' => (string) ($defaultAddr['pincode'] ?? $customer->pincode),
        ]);

        if ($makeDefault) {
            Subscription::query()
                ->where('customer_id', $customer->id)
                ->whereIn('status', ['Active', 'Paused'])
                ->update([
                    'customer_name' => (string) ($defaultAddr['name'] ?? $customer->name ?? 'Customer'),
                    'shipping_address' => (string) ($defaultAddr['address_line'] ?? ''),
                    'city' => (string) ($defaultAddr['city'] ?? ''),
                    'state' => ($defaultAddr['state'] ?? '') ?: null,
                    'pincode' => (string) ($defaultAddr['pincode'] ?? ''),
                ]);
        }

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

        $defaultAddr = collect($addresses)->firstWhere('is_default', true) ?? ($addresses[0] ?? null);
        $customer->update([
            'addresses_json' => $addresses,
            'shipping_address' => $defaultAddr ? (string) ($defaultAddr['address_line'] ?? '') : null,
            'city' => $defaultAddr ? (string) ($defaultAddr['city'] ?? '') : null,
            'state' => ($defaultAddr['state'] ?? '') ?: null,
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
            'id' => ['required', 'string', 'max:100'],
            'action' => ['nullable', 'in:skip'],
            'status' => ['nullable', 'in:Active,Paused,Cancelled'],
            'frequency' => ['nullable', 'string', 'max:100'],
        ]);

        self::ensureSubscriptionsFromOrders($customer);

        $sub = Subscription::query()
            ->where('customer_id', $customer->id)
            ->where('subscription_key', $validated['id'])
            ->first();

        if (! $sub) {
            return response()->json(['ok' => false, 'message' => 'Subscription not found.'], 404);
        }

        if ($sub->status === 'Cancelled') {
            $wantsChange = ($validated['action'] ?? null) === 'skip'
                || ! empty($validated['frequency'])
                || (! empty($validated['status']) && $validated['status'] !== 'Cancelled');
            if ($wantsChange) {
                return response()->json([
                    'ok' => false,
                    'message' => 'This subscription has been cancelled and can no longer be changed. Please place a new subscription order.',
                ], 422);
            }
        }

        $newFrequency = null;
        if (! empty($validated['frequency'])) {
            $newFrequency = $this->matchAllowedFrequency($sub, (string) $validated['frequency']);
            if ($newFrequency === null) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Please choose one of the available delivery frequencies.',
                ], 422);
            }
        }

        $updates = [];
        if (($validated['action'] ?? null) === 'skip' && $sub->status !== 'Cancelled') {
            $updates['next_dispatch_date'] = $sub->next_dispatch_date->copy()->addDays(max(1, $sub->interval_days))->format('Y-m-d');
            $updates['status'] = 'Active';
        }
        if (! empty($validated['status'])) {
            $updates['status'] = $validated['status'];
        }
        if ($newFrequency !== null) {
            $days = Subscription::parseIntervalDays($newFrequency);
            $updates['frequency'] = $newFrequency;
            $updates['interval_days'] = $days;
            $newUnitPrice = $this->repriceForFrequency($sub, $newFrequency);
            if ($newUnitPrice !== null) {
                $updates['unit_price'] = $newUnitPrice;
            }
            $baseDate = $sub->last_dispatched_at ?? $sub->started_at;
            $nextCandidate = $baseDate->copy()->addDays($days);
            $today = Carbon::today('Asia/Kolkata');
            $updates['next_dispatch_date'] = ($nextCandidate->lt($today) ? $today->addDays(1) : $nextCandidate)->format('Y-m-d');
        }

        if ($updates !== []) {
            $sub->update($updates);
        }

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

        if ($order->shiprocket_order_id) {
            return response()->json([
                'ok' => false,
                'message' => 'This order is already booked with our courier. Please contact support to cancel it.',
            ], 422);
        }

        $reason = mb_substr(trim((string) $request->input('reason', '')), 0, 300);
        $note = 'Cancelled by customer on '.now()->timezone('Asia/Kolkata')->format('d M Y, h:i A').' IST'.($reason !== '' ? ' — '.$reason : '');

        $cancelled = DB::transaction(function () use ($order, $customer, $note): bool {
            // Atomic transition so a double-submit can't refund twice
            $affected = Order::query()
                ->whereKey($order->id)
                ->where('status', 'Processing (Express 1-2 Days)')
                ->whereNull('shiprocket_order_id')
                ->update([
                    'status' => 'Cancelled',
                    'notes' => trim(($order->notes ? $order->notes."\n" : '').$note),
                ]);
            if ($affected === 0) {
                return false;
            }

            // Beans were deducted from / awarded to the account that placed the order
            $beansOwner = $order->customer_id ? Customer::query()->find($order->customer_id) : $customer;
            if ($beansOwner) {
                if ((int) $order->beans_redeemed > 0) {
                    $beansOwner->increment('beans_balance', (int) $order->beans_redeemed);
                }
                $earned = (int) ($order->beans_earned ?? 0);
                if ($earned > 0) {
                    $balance = (int) Customer::query()->whereKey($beansOwner->id)->value('beans_balance');
                    Customer::query()->whereKey($beansOwner->id)->update([
                        'beans_balance' => max(0, $balance - $earned),
                    ]);
                    Order::query()->whereKey($order->id)->update(['beans_earned' => 0]);
                }
            }

            if ($order->coupon_code) {
                Coupon::releaseUsage($order->coupon_code);
            }

            Subscription::query()
                ->where('source_order_id', $order->id)
                ->update(['status' => 'Cancelled']);

            return true;
        });

        if (! $cancelled) {
            return response()->json([
                'ok' => false,
                'message' => 'Only orders currently in Processing can be cancelled online. Contact support for dispatched orders.',
            ], 422);
        }

        OrderWhatsApp::orderChanged($order->refresh(), [...$order->getAttributes(), 'status' => 'Processing (Express 1-2 Days)']);

        return response()->json([
            'ok' => true,
            'message' => 'Order '.$order->order_number.' cancelled.',
            'orders' => self::ordersForCustomerPayload($customer),
            'customer' => $customer->fresh()?->toAccountPayload() ?? $customer->toAccountPayload(),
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
        // Only drop the customer identity; a full invalidate() would also log out
        // an admin signed in on the same browser.
        $request->session()->forget('orelli_customer_id');
        $request->session()->migrate(true);
        $request->session()->regenerateToken();

        return response()->json([
            'ok' => true,
            'csrf_token' => csrf_token(),
        ]);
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
            'state' => $ord->state,
            'pincode' => $ord->pincode,
            'status' => $ord->status,
            'payment_method' => $ord->payment_method,
            'payment_status' => $ord->payment_status,
            'razorpay_payment_id' => $ord->razorpay_payment_id,
            'notes' => $ord->notes,
            'can_cancel' => $ord->status === 'Processing (Express 1-2 Days)' && ! $ord->shiprocket_order_id,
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
                $q->where('customer_id', $customer->id);
                if (strlen((string) $customer->phone) === 10) {
                    $q->orWhere('customer_phone', 'like', '%'.$customer->phone);
                }
            })
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (Order $ord): array => self::formatOrderPayload($ord))
            ->values()
            ->all();
    }

    /**
     * Ensure subscription plans ordered by the customer appear as trackable rows in subscriptions table.
     *
     * @param  array<int, array<string, mixed>>|null  $itemsOverride
     */
    public static function ensureSubscriptionsFromOrders(Customer $customer, ?array $itemsOverride = null, ?string $sourceOrderNumber = null): void
    {
        $legacyMap = [];
        if (is_array($customer->subscriptions_json)) {
            foreach ($customer->subscriptions_json as $legacy) {
                if (! empty($legacy['id'])) {
                    $legacyMap[(string) $legacy['id']] = $legacy;
                }
            }
        }

        $ordersToScan = [];
        if ($itemsOverride !== null) {
            $ord = $sourceOrderNumber
                ? Order::query()->where('order_number', $sourceOrderNumber)->first()
                : null;
            if ($ord instanceof Order && ! self::orderQualifiesForSubscription($ord)) {
                return;
            }
            if ($ord instanceof Order) {
                $ordersToScan[] = [
                    'order_id' => $ord->id,
                    'order_number' => $ord->order_number,
                    'date_carbon' => $ord->created_at?->copy()->timezone('Asia/Kolkata') ?? now('Asia/Kolkata'),
                    'name' => $ord->customer_name,
                    'phone' => $ord->customer_phone,
                    'email' => $ord->customer_email,
                    'address' => $ord->shipping_address,
                    'city' => $ord->city,
                    'state' => $ord->state,
                    'pincode' => $ord->pincode,
                    'items' => $itemsOverride,
                ];
            } else {
                $ordersToScan[] = [
                    'order_id' => null,
                    'order_number' => $sourceOrderNumber ?: 'Recent',
                    'date_carbon' => now('Asia/Kolkata'),
                    'name' => $customer->name ?: 'Customer',
                    'phone' => $customer->phone,
                    'email' => $customer->email,
                    'address' => $customer->shipping_address ?? '',
                    'city' => $customer->city ?? '',
                    'state' => $customer->state,
                    'pincode' => $customer->pincode ?? '',
                    'items' => $itemsOverride,
                ];
            }
        } else {
            $recentOrders = Order::query()
                ->where(function ($q) use ($customer) {
                    $q->where('customer_id', $customer->id);
                    if (strlen((string) $customer->phone) === 10) {
                        $q->orWhere('customer_phone', 'like', '%'.$customer->phone);
                    }
                })
                ->where('status', '!=', 'Cancelled')
                ->whereIn('payment_status', self::CONFIRMED_PAYMENT_STATUSES)
                ->where('payment_method', '!=', self::REFILL_PAYMENT_METHOD)
                ->latest()
                ->limit(30)
                ->get();

            foreach ($recentOrders as $ord) {
                $ordersToScan[] = [
                    'order_id' => $ord->id,
                    'order_number' => $ord->order_number,
                    'date_carbon' => $ord->created_at?->copy()->timezone('Asia/Kolkata') ?? now('Asia/Kolkata'),
                    'name' => $ord->customer_name,
                    'phone' => $ord->customer_phone,
                    'email' => $ord->customer_email,
                    'address' => $ord->shipping_address,
                    'city' => $ord->city,
                    'state' => $ord->state,
                    'pincode' => $ord->pincode,
                    'items' => $ord->items_json,
                ];
            }
        }

        foreach ($ordersToScan as $entry) {
            foreach ($entry['items'] as $it) {
                if (empty($it['isSub'])) {
                    continue;
                }
                $title = (string) ($it['title'] ?? 'Orelli Capsules');
                $variant = (string) ($it['variant'] ?? '');
                $subKey = 'sub-'.Str::slug($title.'-'.$entry['order_number'].'-'.substr(md5($variant), 0, 6));

                if (Subscription::query()->where('subscription_key', $subKey)->exists()) {
                    continue;
                }

                $legacy = $legacyMap[$subKey] ?? null;
                $freq = (string) (($legacy['frequency'] ?? null) ?: ($it['subFreq'] ?? ''));
                if ($freq === '' && preg_match('/Every\s+\d+\s+(?:week|day|month)s?(?:\s*\([^)]+\))?/i', $variant, $m)) {
                    $freq = $m[0];
                }
                if ($freq === '') {
                    $freq = 'Every 4 weeks (Most Popular)';
                }

                $intervalDays = Subscription::parseIntervalDays($freq);
                $startedAt = $entry['date_carbon']->copy()->startOfDay();
                $nextDispatch = $startedAt->copy()->addDays($intervalDays);

                Subscription::query()->create([
                    'subscription_key' => $subKey,
                    'customer_id' => $customer->id,
                    'source_order_id' => $entry['order_id'],
                    'source_order_number' => $entry['order_number'],
                    'customer_name' => (string) $entry['name'],
                    'customer_phone' => (string) $entry['phone'],
                    'customer_email' => $entry['email'],
                    'shipping_address' => (string) $entry['address'],
                    'city' => (string) $entry['city'],
                    'state' => $entry['state'],
                    'pincode' => (string) $entry['pincode'],
                    'title' => $title,
                    'variant' => $variant,
                    'color' => (string) ($it['color'] ?? '#154734'),
                    'qty' => max(1, (int) ($it['qty'] ?? 1)),
                    'unit_price' => (int) ($it['price'] ?? 499),
                    'frequency' => $freq,
                    'interval_days' => $intervalDays,
                    'status' => (string) ($legacy['status'] ?? 'Active'),
                    'started_at' => $startedAt->format('Y-m-d'),
                    'last_dispatched_at' => $startedAt->format('Y-m-d'),
                    'next_dispatch_date' => $nextDispatch->format('Y-m-d'),
                    'total_dispatches' => 1,
                ]);
            }
        }
    }

    public static function syncAllSubscriptionsFromOrders(): void
    {
        $orders = Order::query()
            ->where('status', '!=', 'Cancelled')
            ->whereIn('payment_status', self::CONFIRMED_PAYMENT_STATUSES)
            ->where('payment_method', '!=', self::REFILL_PAYMENT_METHOD)
            ->whereNotNull('customer_id')
            ->latest()
            ->limit(250)
            ->get();

        foreach ($orders as $ord) {
            if (! $ord->customer_id) {
                continue;
            }
            $hasSub = collect($ord->items_json)->contains(fn (array $it): bool => ! empty($it['isSub']));
            if (! $hasSub) {
                continue;
            }
            $customer = Customer::query()->find($ord->customer_id);
            if ($customer) {
                self::ensureSubscriptionsFromOrders($customer, $ord->items_json, $ord->order_number);
            }
        }
    }

    public static function orderQualifiesForSubscription(Order $order): bool
    {
        return $order->status !== 'Cancelled'
            && in_array((string) $order->payment_status, self::CONFIRMED_PAYMENT_STATUSES, true)
            && (string) $order->payment_method !== self::REFILL_PAYMENT_METHOD;
    }

    /**
     * Normalise a phone number to its last 10 digits ('' when fewer than 10 digits).
     */
    public static function phone10(string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', $raw) ?? '';

        return strlen($digits) >= 10 ? substr($digits, -10) : '';
    }

    /**
     * Restrict an order query to rows whose customer_phone ends with the given 10-digit number.
     *
     * @template TQuery of \Illuminate\Database\Eloquent\Builder<Order>
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    public static function wherePhoneMatches($query, string $phone10)
    {
        if (strlen($phone10) !== 10) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('customer_phone', 'like', '%'.$phone10);
    }

    /**
     * Resolve a requested frequency to a configured label (admin cadences or the blend's own plans).
     */
    private function matchAllowedFrequency(Subscription $sub, string $requested): ?string
    {
        $needle = mb_strtolower(trim($requested));
        if ($needle === '') {
            return null;
        }

        $candidates = Subscription::configuredFrequencyLabels();
        $blend = Blend::query()->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($sub->title))])->first();
        if ($blend && is_array($blend->sub_plans)) {
            foreach ($blend->sub_plans as $plan) {
                if (($plan['active'] ?? true) && ! empty($plan['label'])) {
                    $candidates[] = trim((string) $plan['label']);
                }
            }
        }

        foreach ($candidates as $label) {
            if (mb_strtolower($label) === $needle) {
                return $label;
            }
        }

        return null;
    }

    /**
     * Recalculate a subscription's unit price when its frequency changes and the blend
     * (or, for custom packs, the cadence settings) defines per-frequency discounts. Returns null when the price should stay as-is.
     */
    private function repriceForFrequency(Subscription $sub, string $newFrequency): ?int
    {
        if (preg_match('/^Custom\s+\d+-Capsule\s+Pack$/i', trim($sub->title)) === 1) {
            $settings = SiteSetting::allMap();
            $default = (float) ($settings['subscription_builder_discount_percent'] ?? $settings['subscription_discount_percent'] ?? 10);
            $oldPct = Subscription::builderDiscountPercent($sub->frequency, $default);
            $newPct = Subscription::builderDiscountPercent($newFrequency, $default);

            return $oldPct === $newPct
                ? null
                : max(1, (int) round($sub->unit_price * (100 - $newPct) / (100 - $oldPct)));
        }

        $blend = Blend::query()->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($sub->title))])->first();
        if (! $blend || ! is_array($blend->sub_plans) || $blend->sub_plans === []) {
            return null;
        }

        $settings = SiteSetting::allMap();
        $fallbackPct = (int) ($settings['subscription_discount_percent'] ?? 10);
        $oldPct = $blend->resolveSubDiscountPercent($sub->frequency, $fallbackPct);
        $newPct = $blend->resolveSubDiscountPercent($newFrequency, $fallbackPct);
        if ($oldPct === $newPct || $oldPct >= 100) {
            return null;
        }

        $basePrice = $sub->unit_price / (1 - ($oldPct / 100));

        return max(1, (int) round($basePrice * (1 - ($newPct / 100))));
    }

    private function findCustomerOrder(Customer $customer, string $orderNumber): ?Order
    {
        return Order::query()
            ->where('order_number', $orderNumber)
            ->where(function ($q) use ($customer) {
                $q->where('customer_id', $customer->id);
                if (strlen((string) $customer->phone) === 10) {
                    $q->orWhere('customer_phone', 'like', '%'.$customer->phone);
                }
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
                'variant' => substr((string) ($raw['variant'] ?? ''), 0, 500),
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
