<?php

namespace App\Http\Controllers;

use App\Models\Blend;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Faq;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Origin;
use App\Models\QuizQuestion;
use App\Models\SiteSetting;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Throwable;

class StorefrontController extends Controller
{
    public function index(): View
    {
        OrelliDataSeeder::ensureSeeded();

        $settings = SiteSetting::allMap();
        $blends = Blend::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $origins = Origin::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $faqs = Faq::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
        $coupons = Coupon::query()->where('is_active', true)->get();
        $quizQuestions = QuizQuestion::query()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();

        $blendsForJs = $blends->map(fn (Blend $b) => $b->toStorefrontArray())->values()->all();

        $quizBlendsMap = [];
        $quizFallbackOrder = [];
        foreach ($blends as $b) {
            if ($b->quiz_key) {
                $quizBlendsMap[$b->quiz_key] = [
                    'id' => $b->slug,
                    'name' => $b->name,
                    'price' => $b->price,
                    'intensity' => $b->intensity.'/13',
                    'roast' => $b->roast,
                    'color' => $b->color,
                    'pillBg' => 'bg-['.$b->color.']',
                    'badge' => $b->quiz_badge ?: $b->tag,
                    'notes' => $b->quiz_notes ?: $b->tasting_notes,
                    'desc' => $b->quiz_desc ?: $b->description,
                    'inStock' => $b->in_stock,
                ];
                $quizFallbackOrder[] = $b->quiz_key;
            }
        }

        // Preserve preferred fallback order if those defaults exist
        $defaultPriority = ['andes', 'torino', 'lisboa', 'nordic', 'sidamo'];
        $orderedFallback = array_values(array_unique(array_merge(
            array_values(array_intersect($defaultPriority, $quizFallbackOrder)),
            $quizFallbackOrder
        )));

        $quizScoring = [];
        $quizQuestionsForJs = [];
        foreach ($quizQuestions as $qq) {
            $opts = [];
            $qScoring = [];
            foreach ($qq->options_json as $opt) {
                $code = (string) ($opt['code'] ?? 'A');
                $opts[] = [
                    'code' => $code,
                    'title' => (string) ($opt['title'] ?? ''),
                    'subtitle' => (string) ($opt['subtitle'] ?? ''),
                ];
                $qScoring[$code] = $opt['scores'] ?? [];
            }
            $quizQuestionsForJs[] = [
                'id' => $qq->question_key,
                'topic' => $qq->topic,
                'category' => $qq->category_label,
                'question' => $qq->question_text,
                'options' => $opts,
            ];
            $quizScoring[$qq->question_key] = $qScoring;
        }

        $homeFaqs = $faqs->where('show_on_home', true)->values();
        if ($homeFaqs->isEmpty()) {
            $homeFaqs = $faqs->take(4)->values();
        }

        $customer = CustomerAuthController::currentCustomerFromSession(request());
        $authOrders = [];
        if ($customer) {
            CustomerAuthController::ensureSubscriptionsFromOrders($customer);
            $customer->refresh();
            $authOrders = CustomerAuthController::ordersForCustomerPayload($customer);
        }

        // Never expose server secret keys to public storefront Blade
        unset($settings['razorpay_key_secret'], $settings['otp_sms_webhook_url']);

        return view('storefront', [
            'settings' => $settings,
            'authCustomer' => $customer?->toAccountPayload(),
            'authCustomerCart' => is_array($customer?->cart_json) ? $customer->cart_json : null,
            'authCustomerOrders' => $authOrders,
            'blends' => $blends,
            'blendsForJs' => $blendsForJs,
            'origins' => $origins,
            'originsForJs' => $origins->map(fn (Origin $o) => [
                'country' => $o->country,
                'flag' => $o->flag,
                'region' => $o->region,
                'elevation' => $o->elevation,
                'soil' => $o->soil,
                'character' => $o->character,
                'blends' => $o->blends_used,
                'badge' => $o->badge,
                'pin_x' => $o->pin_x,
                'pin_y' => $o->pin_y,
                'pin_label' => $o->pin_label ?: ($o->flag.' '.$o->country),
            ])->values()->all(),
            'faqs' => $faqs,
            'homeFaqs' => $homeFaqs,
            'coupons' => $coupons,
            'quizBlendsMap' => $quizBlendsMap,
            'quizQuestionsForJs' => $quizQuestionsForJs,
            'quizScoring' => $quizScoring,
            'quizFallbackOrder' => $orderedFallback,
        ]);
    }

    public function submitInquiry(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:120'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $ticketNo = 'ORL-'.random_int(2000, 9999);

        Inquiry::query()->create([
            'type' => 'contact',
            'ticket_no' => $ticketNo,
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'],
            'message' => $validated['message'],
            'status' => 'New',
        ]);

        return response()->json([
            'ok' => true,
            'ticket_no' => $ticketNo,
        ]);
    }

    public function submitCorporateQuote(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'monthly_requirement' => ['nullable', 'string', 'max:160'],
        ]);

        Inquiry::query()->create([
            'type' => 'corporate',
            'ticket_no' => 'B2B-'.random_int(1000, 9999),
            'company' => $validated['company'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'monthly_requirement' => $validated['monthly_requirement'] ?? '300 - 1,000 capsules / month',
            'status' => 'New',
        ]);

        return response()->json(['ok' => true]);
    }

    public function submitNewsletter(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:120'],
        ]);

        Inquiry::query()->firstOrCreate(
            ['type' => 'newsletter', 'email' => strtolower($validated['email'])],
            ['status' => 'Subscribed', 'ticket_no' => 'NEWS-'.random_int(1000, 9999)]
        );

        $promoCode = Coupon::query()->where('is_active', true)->value('code') ?? 'WELCOME10';

        return response()->json([
            'ok' => true,
            'code' => $promoCode,
        ]);
    }

    public function submitNotifyStock(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:120'],
            'blend_name' => ['required', 'string', 'max:120'],
        ]);

        Inquiry::query()->create([
            'type' => 'notify',
            'email' => $validated['email'],
            'blend_name' => $validated['blend_name'],
            'status' => 'Waiting Stock',
        ]);

        return response()->json(['ok' => true]);
    }

    public function applyCoupon(Request $request): JsonResponse
    {
        $code = strtoupper(trim((string) $request->input('code', '')));
        $subtotal = (int) $request->input('subtotal', 0);

        if ($code === '') {
            return response()->json([
                'valid' => true,
                'cleared' => true,
                'code' => null,
                'discount_rate' => 0,
                'discount_percent' => 0,
                'message' => '',
            ]);
        }

        $coupon = Coupon::query()->whereRaw('UPPER(code) = ?', [$code])->where('is_active', true)->first();

        if (! $coupon) {
            return response()->json([
                'valid' => false,
                'message' => '✕ Invalid or inactive coupon code.',
            ], 422);
        }

        if ($error = $coupon->validationError($subtotal)) {
            return response()->json([
                'valid' => false,
                'message' => $error,
            ], 422);
        }

        $discountAmount = $coupon->calculateDiscount($subtotal);
        $label = $coupon->discount_type === 'fixed'
            ? '₹'.number_format($coupon->discount_percent).' OFF'
            : $coupon->discount_percent.'% OFF'.($coupon->max_discount_amount ? ' up to ₹'.number_format($coupon->max_discount_amount) : '');

        return response()->json([
            'valid' => true,
            'cleared' => false,
            'code' => $coupon->code,
            'discount_type' => $coupon->discount_type,
            'discount_rate' => $coupon->discount_type === 'percent' ? ($coupon->discount_percent / 100) : 0,
            'discount_percent' => $coupon->discount_percent,
            'max_discount_amount' => $coupon->max_discount_amount,
            'discount_amount' => $discountAmount,
            'message' => '✓ '.$coupon->code.' applied ('.$label.')',
        ]);
    }

    public function placeOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'customer_email' => ['required', 'email', 'max:120'],
            'shipping_address' => ['required', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'string', 'max:20'],
            'payment_method' => ['nullable', 'string', 'max:60'],
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'use_beans' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.title' => ['required', 'string', 'max:200'],
            'items.*.variant' => ['nullable', 'string', 'max:500'],
            'items.*.price' => ['required', 'integer', 'min:1'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:100'],
            'items.*.isSub' => ['nullable', 'boolean'],
            'items.*.subFreq' => ['nullable', 'string', 'max:80'],
            'items.*.color' => ['nullable', 'string', 'max:30'],
        ]);

        $settings = SiteSetting::allMap();
        $freeShipMin = (int) ($settings['free_shipping_threshold'] ?? 899);
        $stdShipFee = (int) ($settings['standard_shipping_fee'] ?? 139);

        $subEnabled = array_key_exists('subscription_enabled', $settings) ? (bool) $settings['subscription_enabled'] : true;
        $subSinglePct = (int) ($settings['subscription_discount_percent'] ?? 10);
        $subGroupPct = (int) ($settings['subscription_group_discount_percent'] ?? $subSinglePct);
        $subBuilderPct = (int) ($settings['subscription_builder_discount_percent'] ?? $subSinglePct);
        $packOptions = is_array($settings['pack_options_json'] ?? null) ? $settings['pack_options_json'] : [
            ['n' => 10, 'm' => 1.0],
            ['n' => 30, 'm' => 2.7],
            ['n' => 55, 'm' => 4.5],
        ];
        $builderSizes = is_array($settings['builder_sizes_json'] ?? null) ? $settings['builder_sizes_json'] : [
            ['n' => 20, 'd' => 0.05],
            ['n' => 30, 'd' => 0.10],
            ['n' => 50, 'd' => 0.15],
        ];
        $blendsByName = Blend::query()->get()->keyBy(fn (Blend $b): string => mb_strtolower(trim($b->name)));

        $subtotal = 0;
        foreach ($validated['items'] as $idx => $it) {
            $authPrice = $this->resolveAuthoritativeItemPrice(
                $it,
                $blendsByName,
                $packOptions,
                $builderSizes,
                $subEnabled,
                $subSinglePct,
                $subGroupPct,
                $subBuilderPct,
            );
            if ($authPrice === null || $authPrice < 1) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Invalid cart item or pricing mismatch detected for "'.$it['title'].'". Please refresh your cart.',
                ], 422);
            }
            $validated['items'][$idx]['price'] = $authPrice;
            $subtotal += $authPrice * ((int) $it['qty']);
        }

        $discountAmount = 0;
        $appliedCode = null;
        if (! empty($validated['coupon_code'])) {
            $coupon = Coupon::query()
                ->whereRaw('UPPER(code) = ?', [strtoupper(trim($validated['coupon_code']))])
                ->where('is_active', true)
                ->first();
            if ($coupon && $coupon->validationError($subtotal) === null) {
                $appliedCode = $coupon->code;
                $discountAmount = $coupon->calculateDiscount($subtotal);
                $coupon->increment('used_count');
            }
        }

        $shippingFee = ($subtotal - $discountAmount >= $freeShipMin || $subtotal === 0) ? 0 : $stdShipFee;
        $totalAmount = max(0, $subtotal - $discountAmount + $shippingFee);

        $orderNumber = 'ORL-'.random_int(1000, 9999);
        while (Order::query()->where('order_number', $orderNumber)->exists()) {
            $orderNumber = 'ORL-'.random_int(1000, 9999);
        }

        $cleanPhone = preg_replace('/[^0-9]/', '', (string) $validated['customer_phone']);
        $phone10 = strlen($cleanPhone) >= 10 ? substr($cleanPhone, -10) : $cleanPhone;
        $sessionCustomer = CustomerAuthController::currentCustomerFromSession($request);
        $customer = $sessionCustomer ?? (strlen($phone10) === 10
            ? Customer::query()->firstOrCreate(['phone' => $phone10], ['beans_balance' => 150])
            : null);

        if ($customer) {
            $customer->update([
                'name' => $validated['customer_name'],
                'email' => $validated['customer_email'],
                'shipping_address' => $validated['shipping_address'],
                'city' => $validated['city'],
                'pincode' => $validated['pincode'],
            ]);
            if (! is_array($customer->addresses_json) || $customer->addresses_json === []) {
                $customer->update([
                    'addresses_json' => [[
                        'id' => 'primary-home',
                        'label' => 'Home',
                        'name' => $validated['customer_name'],
                        'phone' => '+91 '.$phone10,
                        'address_line' => $validated['shipping_address'],
                        'landmark' => '',
                        'city' => $validated['city'],
                        'pincode' => $validated['pincode'],
                        'is_default' => true,
                    ]],
                ]);
            }
        }

        $payMethod = $validated['payment_method'] ?? 'UPI';

        $beansRedeemed = 0;
        $beansEnabled = ! array_key_exists('beans_enabled', $settings) || (bool) $settings['beans_enabled'];
        if ($beansEnabled && ! empty($validated['use_beans']) && $customer && $customer->beans_balance > 0 && $totalAmount > 0) {
            $beansRedeemed = min($totalAmount, (int) $customer->beans_balance);
            $totalAmount -= $beansRedeemed;
            $customer->decrement('beans_balance', $beansRedeemed);
        }
        $isCod = strtoupper($payMethod) === 'COD';
        $codEnabled = array_key_exists('checkout_enable_cod', $settings) && (bool) $settings['checkout_enable_cod'];

        if ($isCod && ! $codEnabled) {
            return response()->json([
                'ok' => false,
                'message' => 'Cash on Delivery (COD) is disabled. Please pay online via Razorpay (UPI / Cards / NetBanking).',
            ], 422);
        }

        $rzpConfig = $this->resolveRazorpayConfig($settings);
        $useRazorpay = ! $isCod && $rzpConfig['enabled'] && $rzpConfig['key_id'] !== '' && $rzpConfig['key_secret'] !== '' && $totalAmount > 0;

        $rzpOrderId = null;
        if ($useRazorpay) {
            try {
                $rzpResponse = Http::withBasicAuth($rzpConfig['key_id'], $rzpConfig['key_secret'])
                    ->timeout(10)
                    ->post('https://api.razorpay.com/v1/orders', [
                        'amount' => $totalAmount * 100,
                        'currency' => 'INR',
                        'receipt' => $orderNumber,
                        'payment_capture' => 1,
                        'notes' => [
                            'order_number' => $orderNumber,
                            'customer_phone' => $phone10,
                            'customer_name' => $validated['customer_name'],
                        ],
                    ]);

                if (! $rzpResponse->successful()) {
                    return response()->json([
                        'ok' => false,
                        'message' => 'Could not initialize Razorpay checkout. Please verify your Razorpay Key ID & Secret.',
                    ], 502);
                }

                $rzpOrderId = (string) $rzpResponse->json('id', '');
                if ($rzpOrderId === '') {
                    return response()->json([
                        'ok' => false,
                        'message' => 'Invalid Razorpay order response.',
                    ], 502);
                }
            } catch (Throwable) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Unable to reach Razorpay servers right now. Please try again shortly.',
                ], 502);
            }
        }

        $order = Order::query()->create([
            'customer_id' => $customer?->id,
            'order_number' => $orderNumber,
            'customer_name' => $validated['customer_name'],
            'customer_phone' => $validated['customer_phone'],
            'customer_email' => $validated['customer_email'],
            'shipping_address' => $validated['shipping_address'],
            'city' => $validated['city'],
            'pincode' => $validated['pincode'],
            'payment_method' => $useRazorpay ? 'Razorpay ('.$payMethod.')' : $payMethod,
            'payment_status' => $useRazorpay ? 'Awaiting Payment' : ($isCod ? 'COD' : 'Pending Verification'),
            'razorpay_order_id' => $rzpOrderId,
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'beans_redeemed' => $beansRedeemed,
            'coupon_code' => $appliedCode,
            'shipping_fee' => $shippingFee,
            'total_amount' => $totalAmount,
            'status' => $useRazorpay ? 'Awaiting Razorpay Payment' : 'Processing (Express 1-2 Days)',
            'items_json' => $validated['items'],
        ]);

        if (! $useRazorpay && $customer) {
            CustomerAuthController::ensureSubscriptionsFromOrders($customer, $validated['items'], $order->order_number);
            $customer->update([
                'cart_json' => [],
                'beans_balance' => $customer->beans_balance + 10,
            ]);
        }

        $payload = [
            'ok' => true,
            'requires_razorpay' => $useRazorpay,
            'order_number' => $order->order_number,
            'status' => $order->status,
            'payment_status' => $order->payment_status,
            'total_formatted' => '₹'.number_format($order->total_amount),
            'created_at' => $order->created_at?->format('d M Y') ?? 'Today',
            'order' => CustomerAuthController::formatOrderPayload($order),
        ];

        if ($useRazorpay) {
            $payload['razorpay'] = [
                'key' => $rzpConfig['key_id'],
                'order_id' => $rzpOrderId,
                'amount' => $totalAmount * 100,
                'currency' => 'INR',
                'name' => (string) ($settings['brand_full_name'] ?? 'Orelli Coffee'),
                'description' => 'Order #'.$order->order_number,
                'preferred_method' => strtolower($payMethod) === 'card' ? 'card' : 'upi',
                'prefill' => [
                    'name' => $validated['customer_name'],
                    'email' => $validated['customer_email'],
                    'contact' => '+91'.$phone10,
                ],
                'theme_color' => (string) ($settings['color_brand'] ?? '#154734'),
            ];
        }

        return response()->json($payload);
    }

    public function verifyRazorpayPayment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_number' => ['required', 'string', 'max:40'],
            'razorpay_order_id' => ['required', 'string', 'max:100'],
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'max:200'],
        ]);

        $order = Order::query()
            ->where('order_number', $validated['order_number'])
            ->where('razorpay_order_id', $validated['razorpay_order_id'])
            ->first();

        if (! $order) {
            return response()->json(['ok' => false, 'message' => 'Matching order not found.'], 404);
        }

        $settings = SiteSetting::allMap();
        $rzpConfig = $this->resolveRazorpayConfig($settings);
        $secret = $rzpConfig['key_secret'];

        if ($secret === '') {
            return response()->json(['ok' => false, 'message' => 'Razorpay secret is not configured.'], 422);
        }

        $expected = hash_hmac(
            'sha256',
            $validated['razorpay_order_id'].'|'.$validated['razorpay_payment_id'],
            $secret
        );

        if (! hash_equals($expected, $validated['razorpay_signature'])) {
            $order->update(['payment_status' => 'Signature Mismatch']);

            return response()->json(['ok' => false, 'message' => 'Payment signature verification failed.'], 422);
        }

        $order->update([
            'payment_status' => 'Paid',
            'razorpay_payment_id' => $validated['razorpay_payment_id'],
            'razorpay_signature' => $validated['razorpay_signature'],
            'status' => 'Processing (Express 1-2 Days)',
        ]);

        if ($order->customer_id) {
            $customer = Customer::query()->find($order->customer_id);
            if ($customer) {
                CustomerAuthController::ensureSubscriptionsFromOrders(
                    $customer,
                    $order->items_json,
                    $order->order_number
                );
                $customer->update([
                    'cart_json' => [],
                    'beans_balance' => $customer->beans_balance + 10,
                ]);
            }
        }

        return response()->json([
            'ok' => true,
            'order_number' => $order->order_number,
            'status' => $order->status,
            'payment_status' => $order->payment_status,
            'razorpay_payment_id' => $order->razorpay_payment_id,
            'total_formatted' => '₹'.number_format($order->total_amount),
            'created_at' => $order->created_at?->format('d M Y') ?? 'Today',
            'order' => CustomerAuthController::formatOrderPayload($order),
        ]);
    }

    public function lookupOrdersByPhone(Request $request): JsonResponse
    {
        $raw = preg_replace('/[^0-9]/', '', (string) $request->input('phone', ''));
        $last10 = strlen($raw) >= 10 ? substr($raw, -10) : $raw;

        $orders = [];
        if (strlen($last10) >= 6) {
            $orders = Order::query()
                ->where('customer_phone', 'like', '%'.$last10.'%')
                ->latest()
                ->limit(15)
                ->get()
                ->map(function (Order $ord) {
                    $itemsSummary = collect($ord->items_json)
                        ->map(fn (array $it) => ($it['qty'] ?? 1).' × '.($it['title'] ?? 'Item'))
                        ->implode(', ');

                    return [
                        'id' => $ord->order_number,
                        'date' => $ord->created_at?->format('d M Y') ?? 'Recent',
                        'items' => $itemsSummary,
                        'total' => '₹'.number_format($ord->total_amount),
                        'status' => $ord->status,
                    ];
                })->values()->all();
        }

        return response()->json([
            'ok' => true,
            'orders' => $orders,
        ]);
    }

    /**
     * Recompute the authoritative INR unit price of a cart item from database
     * catalog & settings so client-tampered prices are always ignored.
     *
     * @param  array<string, mixed>  $item
     * @param  Collection<string, Blend>  $blendsByName
     * @param  array<int, array<string, mixed>>  $packOptions
     * @param  array<int, array<string, mixed>>  $builderSizes
     */
    private function resolveAuthoritativeItemPrice(
        array $item,
        Collection $blendsByName,
        array $packOptions,
        array $builderSizes,
        bool $subEnabled,
        int $subSinglePct,
        int $subGroupPct,
        int $subBuilderPct,
    ): ?int {
        $title = trim((string) ($item['title'] ?? ''));
        $variant = trim((string) ($item['variant'] ?? ''));
        $isSub = ! empty($item['isSub']) && $subEnabled;

        // 1. Custom Capsule Pack: "Custom 30-Capsule Pack"
        if (preg_match('/^Custom\s+(\d+)-Capsule\s+Pack$/i', $title, $m)) {
            $targetPods = (int) $m[1];
            $matchedSize = null;
            foreach ($builderSizes as $sz) {
                if ((int) ($sz['n'] ?? 0) === $targetPods) {
                    $matchedSize = $sz;
                    break;
                }
            }
            if (! $matchedSize) {
                return null;
            }

            // Breakdown appears before the first "(" e.g. "10× Torino Cacao, 20× Nordic Biscotti (One-time)"
            $breakdownStr = preg_replace('/\s*\([^)]*\)\s*$/', '', $variant) ?? $variant;
            $parts = array_filter(array_map('trim', explode(',', $breakdownStr)));
            if ($parts === []) {
                return null;
            }

            $sumPods = 0;
            $subtotal = 0.0;
            foreach ($parts as $part) {
                if (! preg_match('/^(\d+)\s*[×xX]\s*(.+)$/u', $part, $pm)) {
                    return null;
                }
                $podQty = (int) $pm[1];
                $blendName = mb_strtolower(trim($pm[2]));
                $blend = $blendsByName->get($blendName);
                if (! $blend || $podQty <= 0) {
                    return null;
                }
                $sumPods += $podQty;
                $subtotal += $podQty * ($blend->price / 10);
            }

            if ($sumPods !== $targetPods) {
                return null;
            }

            $packDiscount = (int) round($subtotal * (float) ($matchedSize['d'] ?? 0));
            $packPrice = (int) round($subtotal) - $packDiscount;

            if ($isSub) {
                return max(1, $packPrice - (int) round($packPrice * ($subBuilderPct / 100)));
            }

            return max(1, $packPrice);
        }

        // 2. Signature Blend or Bundle: title matches a Blend name
        $blend = $blendsByName->get(mb_strtolower($title));
        if (! $blend) {
            return null;
        }

        $blendPieces = max(1, (int) ($blend->pieces_count ?: 10));
        $pods = $blendPieces;
        if (preg_match('/^(\d+)\s+(?:pods|capsules|pcs)/i', $variant, $vm)) {
            $pods = (int) $vm[1];
        }

        if ($blend->product_type === 'bundle' || $pods === $blendPieces) {
            $basePrice = (float) $blend->price;
        } else {
            $matchedPack = null;
            foreach ($packOptions as $pk) {
                if ((int) ($pk['n'] ?? 0) === $pods) {
                    $matchedPack = $pk;
                    break;
                }
            }
            if (! $matchedPack) {
                return null;
            }
            $basePrice = $blend->price * (float) ($matchedPack['m'] ?? 1.0);
        }

        if ($isSub) {
            $fallbackPct = $pods > $blendPieces ? $subGroupPct : $subSinglePct;
            $subPct = $blend->resolveSubDiscountPercent(
                (string) ($item['subFreq'] ?? $variant),
                $fallbackPct
            );

            return max(1, (int) round($basePrice * (1 - ($subPct / 100))));
        }

        return max(1, (int) round($basePrice));
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array{enabled: bool, key_id: string, key_secret: string}
     */
    private function resolveRazorpayConfig(array $settings): array
    {
        $enabled = ! array_key_exists('razorpay_enabled', $settings) || (bool) $settings['razorpay_enabled'];
        $keyId = trim((string) ($settings['razorpay_key_id'] ?? ''));
        $secret = trim((string) ($settings['razorpay_key_secret'] ?? ''));

        if ($keyId === '') {
            $keyId = trim((string) config('services.razorpay.key_id', ''));
        }
        if ($secret === '') {
            $secret = trim((string) config('services.razorpay.key_secret', ''));
        }

        return [
            'enabled' => $enabled,
            'key_id' => $keyId,
            'key_secret' => $secret,
        ];
    }
}
