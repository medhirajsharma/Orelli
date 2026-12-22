<?php

namespace App\Http\Controllers;

use App\Models\Blend;
use App\Models\BlogPost;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Faq;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Origin;
use App\Models\QuizQuestion;
use App\Models\SiteSetting;
use App\Models\Subscription;
use App\Services\InquiryMailer;
use App\Services\OrderWhatsApp;
use App\Support\IndianAddress;
use Database\Seeders\OrelliDataSeeder;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class StorefrontController extends Controller
{
    /** Custom packs are filled in steps of this many capsules per blend. */
    public const BUILDER_STEP = 10;

    /** Loyalty beans awarded for each confirmed (COD / paid) order placed by a signed-in customer. */
    public const BEANS_PER_ORDER = 10;

    public function product(string $slug): View
    {
        OrelliDataSeeder::ensureSeeded();

        $product = Blend::query()->where('is_active', true)->where('slug', $slug)->first();
        abort_if(! $product, 404);

        return $this->storefront(product: $product);
    }

    public function blog(Request $request): View
    {
        $category = trim($request->string('category')->toString());
        $posts = BlogPost::query()->published()
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(10)->withQueryString();

        return $this->storefront(blog: [
            'post' => null,
            'posts' => $posts,
            'category' => $category,
            'categories' => BlogPost::query()->published()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'related' => collect(),
        ]);
    }

    public function blogPost(Request $request, string $slug): View
    {
        $post = BlogPost::query()->where('slug', $slug)->first();
        // Drafts open only for a signed-in admin, as a preview.
        abort_if(! $post || (! $post->isPublished() && ! $request->user()), 404);

        $related = BlogPost::query()->published()->whereKeyNot($post->id)
            ->orderByRaw('CASE WHEN category = ? THEN 0 ELSE 1 END', [(string) $post->category])
            ->orderByDesc('published_at')->limit(3)->get();

        return $this->storefront(blog: ['post' => $post, 'related' => $related]);
    }

    public function index(): View
    {
        return $this->storefront();
    }

    /**
     * Every public page is the same Blade document: the header, cart and footer stay identical everywhere.
     *
     * @param  array<string, mixed>|null  $blog
     */
    private function storefront(?Blend $product = null, ?array $blog = null): View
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
        unset($settings['razorpay_key_secret'], $settings['otp_sms_webhook_url'], $settings['wbjet_api_token']);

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
            'blogPage' => $blog,
            'productPage' => $product ? [
                'slug' => $product->slug,
                'name' => $product->name,
                'description' => (string) ($product->description ?: $product->tasting_notes),
                'image' => $product->displayImage(),
            ] : null,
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

        $inquiry = Inquiry::query()->create([
            'type' => 'contact',
            'ticket_no' => $ticketNo,
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'],
            'message' => $validated['message'],
            'status' => 'New',
        ]);
        InquiryMailer::sendAfterResponse($inquiry);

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

        $inquiry = Inquiry::query()->create([
            'type' => 'corporate',
            'ticket_no' => 'B2B-'.random_int(1000, 9999),
            'company' => $validated['company'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'monthly_requirement' => $validated['monthly_requirement'] ?? '300 - 1,000 capsules / month',
            'status' => 'New',
        ]);
        InquiryMailer::sendAfterResponse($inquiry);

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

        // Only hand out the admin-designated signup coupon, and only while it is actually redeemable.
        $settings = SiteSetting::allMap();
        $configured = strtoupper(trim((string) ($settings['newsletter_coupon_code'] ?? '')));
        if ($configured === '') {
            $configured = strtoupper(trim((string) ($settings['announcement_code'] ?? '')));
        }
        $promoCode = null;
        if ($configured !== '') {
            $coupon = Coupon::query()->whereRaw('UPPER(code) = ?', [$configured])->where('is_active', true)->first();
            if ($coupon && $coupon->validationError(0) === null) {
                $promoCode = $coupon->code;
            }
        }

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
                'ok' => true,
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
                'ok' => false,
                'valid' => false,
                'message' => '✕ Invalid or inactive coupon code.',
            ], 422);
        }

        if ($error = $coupon->validationError($subtotal)) {
            return response()->json([
                'ok' => false,
                'valid' => false,
                'message' => $error,
            ], 422);
        }

        $discountAmount = $coupon->calculateDiscount($subtotal);
        $label = $coupon->discount_type === 'fixed'
            ? '₹'.number_format($coupon->discount_percent).' OFF'
            : $coupon->discount_percent.'% OFF'.($coupon->max_discount_amount ? ' up to ₹'.number_format($coupon->max_discount_amount) : '');

        return response()->json([
            'ok' => true,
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
            'customer_phone' => ['required', 'string', 'max:30', IndianAddress::mobileRule()],
            'customer_email' => ['required', 'email', 'max:120'],
            'shipping_address' => ['required', 'string', 'max:500'],
            ...IndianAddress::rules(),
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
        ], IndianAddress::messages());

        $settings = SiteSetting::allMap();
        $freeShipMin = (int) ($settings['free_shipping_threshold'] ?? 899);
        $stdShipFee = (int) ($settings['standard_shipping_fee'] ?? 139);

        $subEnabled = array_key_exists('subscription_enabled', $settings) ? (bool) $settings['subscription_enabled'] : true;
        $subSinglePct = (int) ($settings['subscription_discount_percent'] ?? 10);
        $subGroupPct = (int) ($settings['subscription_group_discount_percent'] ?? $subSinglePct);
        $subBuilderPct = (float) ($settings['subscription_builder_discount_percent'] ?? $subSinglePct);
        $builderSizes = is_array($settings['builder_sizes_json'] ?? null) ? $settings['builder_sizes_json'] : [
            ['n' => 20, 'd' => 0.05],
            ['n' => 30, 'd' => 0.10],
            ['n' => 50, 'd' => 0.15],
        ];
        $blendsByName = Blend::query()->get()->keyBy(fn (Blend $b): string => mb_strtolower(trim($b->name)));

        // ---- 1. Validation & pricing (no side effects) ----
        $subtotal = 0;
        $couponSubtotal = 0; // Subscription items already carry their own discount, so coupons skip them.
        foreach ($validated['items'] as $idx => $it) {
            $authPrice = $this->resolveAuthoritativeItemPrice(
                $it,
                $blendsByName,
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
            if (empty($it['isSub'])) {
                $couponSubtotal += $authPrice * ((int) $it['qty']);
            }
        }

        $payMethod = trim((string) ($validated['payment_method'] ?? '')) ?: 'UPI';
        $isCod = strtoupper($payMethod) === 'COD';
        $codEnabled = array_key_exists('checkout_enable_cod', $settings) && (bool) $settings['checkout_enable_cod'];

        if ($isCod && ! $codEnabled) {
            return response()->json([
                'ok' => false,
                'message' => 'Cash on Delivery (COD) is disabled. Please pay online via Razorpay (UPI / Cards / NetBanking).',
            ], 422);
        }

        $coupon = null;
        $discountAmount = 0;
        $appliedCode = null;
        if (! empty($validated['coupon_code']) && $couponSubtotal > 0) {
            $candidate = Coupon::query()
                ->whereRaw('UPPER(code) = ?', [strtoupper(trim($validated['coupon_code']))])
                ->where('is_active', true)
                ->first();
            if ($candidate && $candidate->validationError($couponSubtotal) === null) {
                $coupon = $candidate;
                $appliedCode = $candidate->code;
                $discountAmount = $candidate->calculateDiscount($couponSubtotal);
            }
        }

        $shippingFee = ($subtotal - $discountAmount >= $freeShipMin || $subtotal === 0) ? 0 : $stdShipFee;
        $totalAmount = max(0, $subtotal - $discountAmount + $shippingFee);

        $phone10 = CustomerAuthController::phone10((string) $validated['customer_phone']);

        // Only an OTP-authenticated customer may redeem / earn beans or have their profile updated.
        // Guests never create, modify or draw from an account matched by phone number.
        $customer = CustomerAuthController::currentCustomerFromSession($request);

        $beansRedeemed = 0;
        $beansEnabled = ! array_key_exists('beans_enabled', $settings) || (bool) $settings['beans_enabled'];
        if ($beansEnabled && ! empty($validated['use_beans']) && $customer && $customer->beans_balance > 0 && $totalAmount > 0) {
            $beansRedeemed = min($totalAmount, (int) $customer->beans_balance);
            $totalAmount -= $beansRedeemed;
        }

        $rzpConfig = $this->resolveRazorpayConfig($settings);
        $razorpayReady = $rzpConfig['enabled'] && $rzpConfig['key_id'] !== '' && $rzpConfig['key_secret'] !== '';
        $useRazorpay = ! $isCod && $totalAmount > 0;

        if ($useRazorpay && ! $razorpayReady) {
            return response()->json([
                'ok' => false,
                'message' => 'Online payment is not available right now. Please try again later or contact support to complete your order.',
            ], 422);
        }

        $orderNumber = $this->generateOrderNumber();

        // ---- 2. External payment order (before any local side effects) ----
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
                    Log::warning('Razorpay order creation failed', [
                        'order_number' => $orderNumber,
                        'status' => $rzpResponse->status(),
                        'error' => $rzpResponse->json('error.description') ?? mb_substr($rzpResponse->body(), 0, 300),
                    ]);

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
            } catch (Throwable $e) {
                // e.g. "cURL error 60: SSL certificate problem" when PHP has no CA bundle (curl.cainfo)
                Log::warning('Razorpay unreachable', ['order_number' => $orderNumber, 'error' => mb_substr($e->getMessage(), 0, 300)]);

                return response()->json([
                    'ok' => false,
                    'message' => 'Unable to reach Razorpay servers right now. Please try again shortly.',
                ], 502);
            }
        }

        // ---- 3. Persist atomically ----
        // COD / fully-covered orders consume the coupon and beans now; Razorpay orders defer
        // that until the payment signature is verified.
        $applyNow = ! $useRazorpay;
        $beansAward = ($applyNow && $customer) ? self::BEANS_PER_ORDER : 0;

        try {
            $order = DB::transaction(function () use (
                $validated, $customer, $coupon, $applyNow, $beansRedeemed, $beansAward, $phone10,
                $orderNumber, $useRazorpay, $isCod, $payMethod, $rzpOrderId, $subtotal,
                $discountAmount, $appliedCode, $shippingFee, $totalAmount
            ): Order {
                if ($applyNow && $coupon && ! $coupon->claimUsage()) {
                    throw new HttpException(422, '✕ This coupon has reached its usage limit.');
                }

                if ($applyNow && $customer && $beansRedeemed > 0) {
                    $deducted = Customer::query()
                        ->whereKey($customer->id)
                        ->where('beans_balance', '>=', $beansRedeemed)
                        ->decrement('beans_balance', $beansRedeemed);
                    if ($deducted === 0) {
                        throw new HttpException(422, 'Your Orelli Beans balance changed. Please review your cart and try again.');
                    }
                }

                if ($customer) {
                    $profile = [
                        'name' => $validated['customer_name'],
                        'email' => $validated['customer_email'],
                        'shipping_address' => $validated['shipping_address'],
                        'city' => $validated['city'],
                        'state' => $validated['state'],
                        'pincode' => $validated['pincode'],
                    ];
                    if (! is_array($customer->addresses_json) || $customer->addresses_json === []) {
                        $profile['addresses_json'] = [[
                            'id' => 'primary-home',
                            'label' => 'Home',
                            'name' => $validated['customer_name'],
                            'phone' => '+91 '.($phone10 !== '' ? $phone10 : $customer->phone),
                            'address_line' => $validated['shipping_address'],
                            'landmark' => '',
                            'city' => $validated['city'],
                            'state' => $validated['state'],
                            'pincode' => $validated['pincode'],
                            'is_default' => true,
                        ]];
                    }
                    $customer->update($profile);
                }

                $order = $this->createOrderWithUniqueNumber($orderNumber, [
                    'customer_id' => $customer?->id,
                    'customer_name' => $validated['customer_name'],
                    'customer_phone' => trim((string) $validated['customer_phone']),
                    'customer_email' => $validated['customer_email'],
                    'shipping_address' => $validated['shipping_address'],
                    'city' => $validated['city'],
                    'state' => $validated['state'],
                    'pincode' => $validated['pincode'],
                    'payment_method' => $useRazorpay ? 'Razorpay ('.$payMethod.')' : $payMethod,
                    'payment_status' => $useRazorpay ? 'Awaiting Payment' : ($isCod ? 'COD' : 'Paid'),
                    'razorpay_order_id' => $rzpOrderId,
                    'subtotal' => $subtotal,
                    'discount_amount' => $discountAmount,
                    'beans_redeemed' => $beansRedeemed,
                    'beans_earned' => $beansAward,
                    'coupon_code' => $appliedCode,
                    'shipping_fee' => $shippingFee,
                    'total_amount' => $totalAmount,
                    'status' => $useRazorpay ? 'Awaiting Razorpay Payment' : 'Processing (Express 1-2 Days)',
                    'items_json' => $validated['items'],
                ]);

                if ($applyNow && $customer) {
                    Customer::query()->whereKey($customer->id)->update(['cart_json' => json_encode([])]);
                    if ($beansAward > 0) {
                        Customer::query()->whereKey($customer->id)->increment('beans_balance', $beansAward);
                    }
                }

                return $order;
            });
        } catch (HttpException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        if ($applyNow && $customer) {
            CustomerAuthController::ensureSubscriptionsFromOrders($customer, $validated['items'], $order->order_number);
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
            // Do not mutate the order: a forged request must not be able to alter its state.
            return response()->json(['ok' => false, 'message' => 'Payment signature verification failed.'], 422);
        }

        // Idempotent: a repeated verification of an already-paid order just returns success.
        if ($order->payment_status === 'Paid') {
            return $this->razorpayVerifiedResponse($order);
        }

        $result = DB::transaction(function () use ($order, $validated): string {
            // Only transition from the awaiting-payment state; never re-open cancelled orders.
            $affected = Order::query()
                ->whereKey($order->id)
                ->where('payment_status', 'Awaiting Payment')
                ->where('status', '!=', 'Cancelled')
                ->update([
                    'payment_status' => 'Paid',
                    'razorpay_payment_id' => $validated['razorpay_payment_id'],
                    'razorpay_signature' => $validated['razorpay_signature'],
                    'status' => 'Processing (Express 1-2 Days)',
                ]);

            if ($affected === 0) {
                return Order::query()->whereKey($order->id)->value('payment_status') === 'Paid' ? 'already_paid' : 'invalid_state';
            }

            // Deferred side effects: consume coupon, deduct redeemed beans, award loyalty beans.
            if ($order->coupon_code) {
                // Payment is already captured, so the usage is recorded even if the limit was reached meanwhile.
                Coupon::query()->whereRaw('UPPER(code) = ?', [strtoupper((string) $order->coupon_code)])->increment('used_count');
            }

            $customer = $order->customer_id ? Customer::query()->find($order->customer_id) : null;
            if ($customer) {
                $redeem = (int) $order->beans_redeemed;
                if ($redeem > 0) {
                    $deducted = Customer::query()
                        ->whereKey($customer->id)
                        ->where('beans_balance', '>=', $redeem)
                        ->decrement('beans_balance', $redeem);
                    if ($deducted === 0) {
                        Customer::query()->whereKey($customer->id)->update(['beans_balance' => 0]);
                    }
                }

                Customer::query()->whereKey($customer->id)->update(['cart_json' => json_encode([])]);
                Customer::query()->whereKey($customer->id)->increment('beans_balance', self::BEANS_PER_ORDER);
                Order::query()->whereKey($order->id)->update(['beans_earned' => self::BEANS_PER_ORDER]);
            }

            return 'paid';
        });

        $order->refresh();

        if ($result === 'invalid_state') {
            return response()->json([
                'ok' => false,
                'message' => 'This order can no longer be paid online. If you were charged, please contact support with your payment ID.',
            ], 409);
        }

        if ($result === 'paid') {
            OrderWhatsApp::orderChanged($order, ['payment_status' => 'Awaiting Payment', 'shiprocket_status' => $order->shiprocket_status]);
        }

        if ($result === 'paid' && $order->customer_id) {
            $customer = Customer::query()->find($order->customer_id);
            if ($customer) {
                CustomerAuthController::ensureSubscriptionsFromOrders(
                    $customer,
                    $order->items_json,
                    $order->order_number
                );
            }
        }

        return $this->razorpayVerifiedResponse($order);
    }

    public function lookupOrdersByPhone(Request $request): JsonResponse
    {
        $customer = CustomerAuthController::currentCustomerFromSession($request);
        if (! $customer) {
            return response()->json([
                'ok' => false,
                'message' => 'Please sign in with your mobile OTP to view your orders.',
                'orders' => [],
            ], 401);
        }

        $phone10 = CustomerAuthController::phone10((string) $customer->phone);

        $orders = Order::query()
            ->where(function ($q) use ($customer, $phone10) {
                $q->where('customer_id', $customer->id);
                if ($phone10 !== '') {
                    $q->orWhere('customer_phone', 'like', '%'.$phone10);
                }
            })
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

        return response()->json([
            'ok' => true,
            'orders' => $orders,
        ]);
    }

    private function razorpayVerifiedResponse(Order $order): JsonResponse
    {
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

    private function generateOrderNumber(): string
    {
        for ($i = 0; $i < 10; $i++) {
            $candidate = 'ORL-'.now('Asia/Kolkata')->format('ymd').'-'.strtoupper(Str::random(6));
            if (! Order::query()->where('order_number', $candidate)->exists()) {
                return $candidate;
            }
        }

        return 'ORL-'.strtoupper(Str::random(16));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createOrderWithUniqueNumber(string $orderNumber, array $attributes): Order
    {
        for ($attempt = 0; ; $attempt++) {
            try {
                return Order::query()->create(['order_number' => $orderNumber, ...$attributes]);
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= 3) {
                    throw $e;
                }
                $orderNumber = $this->generateOrderNumber();
            }
        }
    }

    /**
     * Recompute the authoritative INR unit price of a cart item from database
     * catalog & settings so client-tampered prices are always ignored.
     *
     * @param  array<string, mixed>  $item
     * @param  Collection<string, Blend>  $blendsByName
     * @param  array<int, array<string, mixed>>  $builderSizes
     */
    private function resolveAuthoritativeItemPrice(
        array $item,
        Collection $blendsByName,
        array $builderSizes,
        bool $subEnabled,
        int $subSinglePct,
        int $subGroupPct,
        float $subBuilderPct,
    ): ?int {
        $title = trim((string) ($item['title'] ?? ''));
        $variant = trim((string) ($item['variant'] ?? ''));
        $wantsSub = ! empty($item['isSub']);

        // A subscription item is only accepted while subscriptions are enabled store-wide.
        if ($wantsSub && ! $subEnabled) {
            return null;
        }

        // 1. Custom Capsule Pack: "Custom 30-Capsule Pack" (also tolerates "Custom Pack 30 ...")
        if (preg_match('/^Custom\s+(\d+)-Capsule\s+Pack$/i', $title, $m) || preg_match('/^Custom\s+Pack\s+(\d+)\b/i', $title, $m)) {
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

            // Strip the trailing purchase-mode suffix, which may itself contain parentheses, e.g.
            // "5× Torino Cacao, 15× Nordic Biscotti (Every 4 weeks (Most Popular) • 10% Sub Off)" or "... (One-time)"
            $breakdownStr = preg_replace('/\s*\((?:One-time|.*Sub Off)\)\s*$/iu', '', $variant) ?? $variant;
            $parts = array_filter(array_map('trim', explode(',', $breakdownStr)));
            if ($parts === []) {
                return null;
            }

            $sumPods = 0;
            $subtotal = 0.0;
            foreach ($parts as $part) {
                if (preg_match('/^\d+\s*(?:capsules|pods|pcs)$/iu', $part)) {
                    continue; // size label, not a blend line
                }
                if (! preg_match('/^(\d+)\s*[×xX]\s*(.+)$/u', $part, $pm)) {
                    return null;
                }
                $podQty = (int) $pm[1];
                $blendName = mb_strtolower(trim($pm[2]));
                $blend = $blendsByName->get($blendName);
                if ($podQty % self::BUILDER_STEP !== 0) {
                    return null;
                }
                if (! $blend || $podQty <= 0 || ! $blend->is_active || ! $blend->in_stock || ! $blend->allow_in_builder) {
                    return null;
                }
                if ($wantsSub && ! $blend->allow_subscription) {
                    return null;
                }
                $sumPods += $podQty;
                $subtotal += $podQty * ($blend->price / max(1, (int) $blend->pieces_count));
            }

            if ($sumPods !== $targetPods) {
                return null;
            }

            // Admin enters 0-80%; clamp defensively so a bad value can never make the pack free.
            $packDiscount = (int) round($subtotal * max(0.0, min(0.8, (float) ($matchedSize['d'] ?? 0))));
            $packPrice = (int) round($subtotal) - $packDiscount;

            if ($wantsSub) {
                $pct = Subscription::builderDiscountPercent((string) ($item['subFreq'] ?? ''), $subBuilderPct);

                return max(1, $packPrice - (int) round($packPrice * $pct / 100));
            }

            return max(1, $packPrice);
        }

        // 2. Signature Blend or Bundle: title matches a Blend name
        $blend = $blendsByName->get(mb_strtolower($title));
        if (! $blend || ! $blend->is_active || ! $blend->in_stock) {
            return null;
        }
        if ($wantsSub && ! $blend->allow_subscription) {
            return null;
        }

        $blendPieces = max(1, (int) ($blend->pieces_count ?: 10));
        $pods = $blendPieces;
        if ($blend->isBeans()) {
            // Coffee beans: "500g • Espresso (One-time)" or "1kg • Whole Beans (Every 4 weeks • 10% Off)".
            if (! preg_match('/^\s*(\d+(?:\.\d+)?)\s*(kg|g)\b/iu', $variant, $wm)) {
                return null;
            }
            $pods = (int) round((float) $wm[1] * (strtolower($wm[2]) === 'kg' ? 1000 : 1));

            $grinds = array_map('mb_strtolower', Blend::grindSizeOptions());
            if ($grinds !== []) {
                $grind = preg_match('/^\s*[\d.]+\s*(?:kg|g)\s*•\s*([^(]+?)\s*(?:\(|$)/iu', $variant, $gm)
                    ? mb_strtolower(Blend::cleanGrindLabel($gm[1]))
                    : '';
                if (! in_array($grind, $grinds, true)) {
                    return null;
                }
            }
        } elseif (preg_match('/^(\d+)\s+(?:pods|capsules|pcs)/i', $variant, $vm)) {
            $pods = (int) $vm[1];
        }

        // Each pack size has its own admin-set price (Blend::packList()).
        $matchedPack = $blend->findPack($pods);
        if (! $matchedPack) {
            return null;
        }
        $basePrice = (float) $matchedPack['price'];

        if ($wantsSub) {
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
