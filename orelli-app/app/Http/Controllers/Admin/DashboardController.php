<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Blend;
use App\Models\Faq;
use App\Models\Inquiry;
use App\Models\Order;
use App\Models\Origin;
use Database\Seeders\OrelliDataSeeder;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        OrelliDataSeeder::ensureSeeded();

        return Inertia::render('Dashboard', [
            'stats' => [
                'totalRevenue' => (int) Order::query()
                    ->where('status', '!=', 'Cancelled')
                    ->whereNotIn('payment_status', ['Payment Pending', 'Payment Failed'])
                    ->sum('total_amount'),
                'totalOrders' => Order::query()->count(),
                'activeBlends' => Blend::query()->where('is_active', true)->count(),
                'inStockBlends' => Blend::query()->where('is_active', true)->where('in_stock', true)->count(),
                'openInquiries' => Inquiry::query()->whereIn('type', ['contact', 'corporate'])->where('status', 'New')->count(),
                'newsletterSubscribers' => Inquiry::query()->where('type', 'newsletter')->count(),
                'totalOrigins' => Origin::query()->where('is_active', true)->count(),
                'totalFaqs' => Faq::query()->where('is_active', true)->count(),
            ],
            'recentOrders' => Order::query()->latest()->limit(6)->get(),
            'recentInquiries' => Inquiry::query()->latest()->limit(6)->get(),
        ]);
    }
}
