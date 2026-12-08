<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\Promotion;
use App\Models\Review;
use App\Models\Seller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SellerAnalyticsController extends Controller
{
    protected function getSeller(): ?Seller
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if (!$user) {
            return null;
        }
        return $user->seller ?: ($user->isSuperAdmin() ? Seller::first() : null);
    }

    public function index(Request $request): View
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403, 'Seller profile not found.');
        }

        $range = $request->query('range', '30days');
        $cutoff = match ($range) {
            '7days'  => now()->subDays(7),
            '30days' => now()->subDays(30),
            '90days' => now()->subDays(90),
            default  => null,
        };

        $ordersQuery = Order::where('seller_id', $seller->id)->where('status', '!=', 'cancelled');
        if ($cutoff) {
            $ordersQuery->where(function ($q) use ($cutoff) {
                $q->where('placed_at', '>=', $cutoff)->orWhere('created_at', '>=', $cutoff);
            });
        }
        $orders = $ordersQuery->latest('placed_at')->get();

        $promotions = Promotion::where('seller_id', $seller->id)->latest()->get();
        $reviews = Review::where('seller_id', $seller->id)->get();
        $conversations = Schema::hasTable('conversations')
            ? Conversation::where('seller_id', $seller->id)->get()
            : collect();

        $totalRevenue = (float) $orders->sum('amount');
        $totalOrders = $orders->count();
        $promoViews = (int) $promotions->sum('views_count');
        $promoClicks = (int) $promotions->sum('clicks_count');
        $avgRating = $reviews->count() > 0 ? round((float) $reviews->avg('rating'), 1) : 0.0;

        $kpis = [
            'revenue'       => $totalRevenue,
            'net_revenue'   => round($totalRevenue * 0.85, 2),
            'orders'        => $totalOrders,
            'promo_views'   => $promoViews,
            'promo_clicks'  => $promoClicks,
            'avg_rating'    => $avgRating,
            'reviews_count' => $reviews->count(),
            'inquiries'     => $conversations->count(),
        ];

        // 6-month revenue trend from orders
        $monthBuckets = [];
        for ($i = 5; $i >= 0; $i--) {
            $dt = now()->subMonths($i);
            $key = $dt->format('Y-m');
            $monthBuckets[$key] = ['label' => $dt->format('M Y'), 'revenue' => 0.0, 'orders' => 0];
        }
        foreach ($orders as $o) {
            $dt = $o->placed_at ?? $o->created_at;
            if (!$dt) continue;
            $k = $dt->format('Y-m');
            if (isset($monthBuckets[$k])) {
                $monthBuckets[$k]['revenue'] += (float) $o->amount;
                $monthBuckets[$k]['orders']++;
            }
        }
        $chartMonths = array_column($monthBuckets, 'label');
        $chartRevenues = array_map(fn($m) => round($m['revenue'], 2), array_values($monthBuckets));
        $chartOrders = array_column($monthBuckets, 'orders');

        // Breakdown by order_type
        $categoryTotals = [
            'Course'   => (float) $orders->where('order_type', 'Course')->sum('amount'),
            'Service'  => (float) $orders->where('order_type', 'Service')->sum('amount'),
            'Product'  => (float) $orders->where('order_type', 'Product')->sum('amount'),
            'Business' => (float) $orders->where('order_type', 'Business')->sum('amount'),
        ];

        // Top offerings by revenue
        $topOfferings = $orders->groupBy('item_title')->map(function ($grp, $title) {
            return [
                'title'   => $title ?: 'Offering',
                'type'    => $grp->first()->order_type ?? 'Course',
                'orders'  => $grp->count(),
                'revenue' => (float) $grp->sum('amount'),
            ];
        })->sortByDesc('revenue')->values();

        $kpiPopupsData = [
            'revenue' => $orders->map(fn($o) => [
                'col1' => $o->order_number,
                'col2' => $o->item_title,
                'col3' => $o->customer_name,
                'col4' => '₹' . number_format((float)$o->amount, 2),
                'col5' => ucfirst(str_replace('_', ' ', (string)$o->status)),
            ])->values()->all(),
            'orders' => $topOfferings->map(fn($item) => [
                'col1' => $item['type'],
                'col2' => $item['title'],
                'col3' => $item['orders'] . ' orders',
                'col4' => '₹' . number_format($item['revenue'], 2),
                'col5' => 'Top Item',
            ])->values()->all(),
            'promotions' => $promotions->map(fn($p) => [
                'col1' => $p->promotion_code,
                'col2' => $p->listing_title,
                'col3' => $p->views_count . ' views / ' . $p->clicks_count . ' clicks',
                'col4' => '₹' . number_format((float)$p->revenue_generated, 2),
                'col5' => $p->status,
            ])->values()->all(),
            'reviews' => $reviews->map(fn($r) => [
                'col1' => number_format((float)$r->rating, 1) . ' ★',
                'col2' => $r->item_title ?: 'Store',
                'col3' => $r->user_name ?: 'Customer',
                'col4' => \Illuminate\Support\Str::limit((string)$r->review_text, 60),
                'col5' => $r->created_at ? $r->created_at->format('d M Y') : '',
            ])->values()->all(),
        ];

        return view('seller.analytics.index', compact(
            'seller',
            'range',
            'kpis',
            'chartMonths',
            'chartRevenues',
            'chartOrders',
            'categoryTotals',
            'topOfferings',
            'promotions',
            'kpiPopupsData'
        ));
    }
}
