<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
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

        $request->session()->put('orelli_customer_id', $customer->id);

        return response()->json([
            'ok' => true,
            'customer' => $customer->toAccountPayload(),
            'cart' => $mergedCart,
            'orders' => $this->ordersForCustomer($customer),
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

        return response()->json([
            'ok' => true,
            'authenticated' => true,
            'customer' => $customer->toAccountPayload(),
            'cart' => is_array($customer->cart_json) ? $customer->cart_json : [],
            'orders' => $this->ordersForCustomer($customer),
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

        $customer->update($validated);

        return response()->json([
            'ok' => true,
            'customer' => $customer->toAccountPayload(),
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
            ];
        }

        return $clean;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function ordersForCustomer(Customer $customer): array
    {
        return Order::query()
            ->where(function ($q) use ($customer) {
                $q->where('customer_id', $customer->id)
                    ->orWhere('customer_phone', 'like', '%'.$customer->phone.'%');
            })
            ->latest()
            ->limit(25)
            ->get()
            ->map(function (Order $ord): array {
                $itemsSummary = collect($ord->items_json)
                    ->map(fn (array $it) => ($it['qty'] ?? 1).' × '.($it['title'] ?? 'Item'))
                    ->implode(', ');

                return [
                    'id' => $ord->order_number,
                    'date' => $ord->created_at?->format('d M Y, h:i A') ?? 'Recent',
                    'items' => $itemsSummary,
                    'total' => '₹'.number_format($ord->total_amount),
                    'status' => $ord->status,
                    'payment_method' => $ord->payment_method,
                    'payment_status' => $ord->payment_status,
                    'razorpay_payment_id' => $ord->razorpay_payment_id,
                ];
            })
            ->values()
            ->all();
    }
}
