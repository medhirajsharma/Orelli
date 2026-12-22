<?php

use App\Http\Controllers\Admin\AbandonedCartController;
use App\Http\Controllers\Admin\BlendController;
use App\Http\Controllers\Admin\BlogPostController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FaqController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\OriginController;
use App\Http\Controllers\Admin\QuizController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\SubscriptionController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

// Public Blade Storefront & Dynamic Storefront APIs
Route::get('/', [StorefrontController::class, 'index'])->name('home');
Route::get('/{section}', [StorefrontController::class, 'index'])
    ->where('section', 'blends|coffee-beans|custom-pack|origins|our-story|sustainability|faqs|contact|quiz')
    ->name('home.section');
Route::get('/product/{slug}', [StorefrontController::class, 'product'])
    ->where('slug', '[A-Za-z0-9\-_]+')
    ->name('product.show');
Route::get('/blog', [StorefrontController::class, 'blog'])->name('blog');
Route::get('/blog/{slug}', [StorefrontController::class, 'blogPost'])
    ->where('slug', '[A-Za-z0-9\-]+')
    ->name('blog.show');

Route::get('/track/{orderNumber}', [OrderController::class, 'track'])
    ->where('orderNumber', '[A-Za-z0-9\-]+')
    ->middleware('throttle:30,1')
    ->name('orders.track');

Route::prefix('storefront')->name('storefront.')->group(function () {
    Route::post('/inquiries', [StorefrontController::class, 'submitInquiry'])->name('inquiries');
    Route::post('/corporate-quotes', [StorefrontController::class, 'submitCorporateQuote'])->name('corporate');
    Route::post('/newsletter', [StorefrontController::class, 'submitNewsletter'])->name('newsletter');
    Route::post('/notify-stock', [StorefrontController::class, 'submitNotifyStock'])->name('notify');
    Route::post('/coupon/check', [StorefrontController::class, 'applyCoupon'])
        ->middleware('throttle:30,1,coupon-check')
        ->name('coupon');
    Route::post('/orders', [StorefrontController::class, 'placeOrder'])
        ->middleware('throttle:20,1,orders-place')
        ->name('orders');
    Route::post('/razorpay/verify', [StorefrontController::class, 'verifyRazorpayPayment'])->name('razorpay.verify');
    Route::post('/auth/lookup', [StorefrontController::class, 'lookupOrdersByPhone'])
        ->middleware('throttle:20,1,orders-lookup')
        ->name('auth.lookup');
    Route::post('/auth/send-otp', [CustomerAuthController::class, 'sendOtp'])
        ->middleware(['throttle:5,1,otp-send', 'throttle:30,60,otp-send-hour'])
        ->name('auth.send');
    Route::post('/auth/verify-otp', [CustomerAuthController::class, 'verifyOtp'])
        ->middleware('throttle:10,1,otp-verify')
        ->name('auth.verify');
    Route::get('/auth/me', [CustomerAuthController::class, 'me'])->name('auth.me');
    Route::post('/auth/profile', [CustomerAuthController::class, 'updateProfile'])->name('auth.profile');
    Route::post('/auth/addresses', [CustomerAuthController::class, 'saveAddress'])->name('auth.addresses.save');
    Route::delete('/auth/addresses/{addressId}', [CustomerAuthController::class, 'deleteAddress'])->name('auth.addresses.delete');
    Route::post('/auth/subscriptions', [CustomerAuthController::class, 'updateSubscription'])->name('auth.subscriptions.update');
    Route::post('/auth/orders/{orderNumber}/cancel', [CustomerAuthController::class, 'cancelOrder'])->name('auth.orders.cancel');
    Route::get('/orders/{orderNumber}/invoice', [CustomerAuthController::class, 'invoice'])->name('orders.invoice');
    Route::post('/auth/cart', [CustomerAuthController::class, 'syncCart'])->name('auth.cart');
    Route::post('/auth/logout', [CustomerAuthController::class, 'logout'])->name('auth.logout');
});

// Public Shiprocket Webhook (CSRF-exempt). Shiprocket refuses webhook URLs that contain
// "shiprocket", "kartrocket", "sr" or "kr", so the address to give them is /webhooks/courier.
Route::post('/webhooks/courier', [OrderController::class, 'shiprocketWebhook'])
    ->withoutMiddleware([ValidateCsrfToken::class])
    ->name('webhooks.courier');
Route::post('/webhooks/shiprocket', [OrderController::class, 'shiprocketWebhook'])
    ->withoutMiddleware([ValidateCsrfToken::class])
    ->name('webhooks.shiprocket');

// Vue 3 Admin Panel (Inertia)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('settings', [SiteSettingController::class, 'index'])->name('settings');
        Route::post('settings', [SiteSettingController::class, 'update'])->name('settings.update');
        Route::post('settings/test-mail', [SiteSettingController::class, 'testMail'])
            ->middleware('throttle:5,1')
            ->name('settings.test-mail');
        Route::post('settings/test-whatsapp', [SiteSettingController::class, 'testWhatsApp'])
            ->middleware('throttle:5,1')
            ->name('settings.test-whatsapp');
        Route::post('settings/test-whatsapp-orders', [SiteSettingController::class, 'testWhatsAppOrders'])
            ->middleware('throttle:5,1')
            ->name('settings.test-whatsapp-orders');

        Route::get('blends', [BlendController::class, 'index'])->name('blends');
        Route::post('blends', [BlendController::class, 'store'])->name('blends.store');
        Route::post('blends/{blend}', [BlendController::class, 'update'])->name('blends.update');
        Route::delete('blends/{blend}', [BlendController::class, 'destroy'])->name('blends.destroy');

        Route::get('origins', [OriginController::class, 'index'])->name('origins');
        Route::post('origins', [OriginController::class, 'store'])->name('origins.store');
        Route::put('origins/{origin}', [OriginController::class, 'update'])->name('origins.update');
        Route::delete('origins/{origin}', [OriginController::class, 'destroy'])->name('origins.destroy');

        Route::get('faqs', [FaqController::class, 'index'])->name('faqs');
        Route::post('faqs', [FaqController::class, 'store'])->name('faqs.store');
        Route::put('faqs/{faq}', [FaqController::class, 'update'])->name('faqs.update');
        Route::delete('faqs/{faq}', [FaqController::class, 'destroy'])->name('faqs.destroy');

        Route::get('blog', [BlogPostController::class, 'index'])->name('blog');
        Route::get('blog/create', [BlogPostController::class, 'create'])->name('blog.create');
        Route::post('blog', [BlogPostController::class, 'store'])->name('blog.store');
        Route::post('blog/images', [BlogPostController::class, 'uploadImage'])->name('blog.images');
        Route::get('blog/{post}/edit', [BlogPostController::class, 'edit'])->name('blog.edit');
        Route::post('blog/{post}', [BlogPostController::class, 'update'])->whereNumber('post')->name('blog.update');
        Route::delete('blog/{post}', [BlogPostController::class, 'destroy'])->name('blog.destroy');

        Route::get('quiz', [QuizController::class, 'index'])->name('quiz');
        Route::post('quiz', [QuizController::class, 'store'])->name('quiz.store');
        Route::put('quiz/{quizQuestion}', [QuizController::class, 'update'])->name('quiz.update');
        Route::delete('quiz/{quizQuestion}', [QuizController::class, 'destroy'])->name('quiz.destroy');
        Route::patch('quiz/mapping/{blend}', [QuizController::class, 'updateMapping'])->name('quiz.mapping');

        Route::get('coupons', [CouponController::class, 'index'])->name('coupons');
        Route::post('coupons', [CouponController::class, 'store'])->name('coupons.store');
        Route::put('coupons/{coupon}', [CouponController::class, 'update'])->name('coupons.update');
        Route::delete('coupons/{coupon}', [CouponController::class, 'destroy'])->name('coupons.destroy');

        Route::get('orders', [OrderController::class, 'index'])->name('orders');
        Route::get('orders/export', [OrderController::class, 'exportCsv'])->name('orders.export');
        Route::patch('orders/bulk-status', [OrderController::class, 'bulkStatus'])->name('orders.bulk-status');
        Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
        Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
        Route::post('orders/{order}/shiprocket', [OrderController::class, 'pushToShiprocket'])->name('orders.shiprocket');
        Route::post('orders/{order}/shiprocket/sync', [OrderController::class, 'syncShiprocketStatus'])->name('orders.shiprocket.sync');

        Route::get('abandoned-carts', [AbandonedCartController::class, 'index'])->name('abandoned-carts');
        Route::get('subscriptions', [SubscriptionController::class, 'index'])->name('subscriptions');
        Route::get('subscriptions/export', [SubscriptionController::class, 'exportCsv'])->name('subscriptions.export');
        Route::patch('subscriptions/bulk-status', [SubscriptionController::class, 'bulkStatus'])->name('subscriptions.bulk-status');
        Route::post('subscriptions/{subscription}/dispatch', [SubscriptionController::class, 'dispatchCycle'])->name('subscriptions.dispatch');
        Route::patch('subscriptions/{subscription}/skip', [SubscriptionController::class, 'skipCycle'])->name('subscriptions.skip');
        Route::patch('subscriptions/{subscription}', [SubscriptionController::class, 'update'])->name('subscriptions.update');

        Route::get('inquiries', [InquiryController::class, 'index'])->name('inquiries');
        Route::get('inquiries/export', [InquiryController::class, 'exportCsv'])->name('inquiries.export');
        Route::patch('inquiries/bulk-status', [InquiryController::class, 'bulkStatus'])->name('inquiries.bulk-status');
        Route::patch('inquiries/{inquiry}/status', [InquiryController::class, 'updateStatus'])->name('inquiries.status');
        Route::delete('inquiries/{inquiry}', [InquiryController::class, 'destroy'])->name('inquiries.destroy');
    });
});

require __DIR__.'/settings.php';
