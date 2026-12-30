<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Seller;
use App\Models\Service;
use App\Services\SellerLegacyDataService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SellerDashboardController extends Controller
{
    /**
     * Display the initial seller dashboard.
     */
    public function index(): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $seller = SellerLegacyDataService::resolveSellerForUser($user);
        $sellerIds = $seller ? SellerLegacyDataService::relatedSellerIds($seller) : [];

        $unifiedCourses = $seller ? SellerLegacyDataService::getUnifiedCourses($seller) : collect();
        $unifiedListings = $seller ? SellerLegacyDataService::getUnifiedBusinessListings($seller) : collect();
        $unifiedOrders = $seller ? SellerLegacyDataService::getUnifiedOrders($seller) : collect();
        $unifiedEnrollments = $seller ? SellerLegacyDataService::getSellerEnrollments($seller) : collect();
        $unifiedReviews = $seller ? SellerLegacyDataService::getUnifiedReviews($seller) : collect();

        $services = !empty($sellerIds) && Schema::hasTable('services')
            ? Service::whereIn('seller_id', $sellerIds)->get()
            : collect();
        $products = !empty($sellerIds) && Schema::hasTable('products')
            ? Product::whereIn('seller_id', $sellerIds)->get()
            : collect();

        // Real Database Metric Aggregations across modern + legacy seller records
        $ordersCount = $unifiedOrders->count();
        $activeOrders = $unifiedOrders->where('status', '!=', 'cancelled');
        $totalEarnings = (float) $activeOrders->sum('amount');

        $monthStart = now()->startOfMonth();
        $thisMonthOrdersList = $unifiedOrders->filter(fn ($o) => ($o->placed_at ?? $o->created_at)?->gte($monthStart));
        $thisMonthOrders = $thisMonthOrdersList->count();
        $thisMonthEarnings = (float) $thisMonthOrdersList->where('status', '!=', 'cancelled')->sum('amount');

        $customerKeys = collect();
        $thisMonthCustomerKeys = collect();
        foreach ($unifiedOrders as $o) {
            $key = strtolower(trim((string) ($o->customer_email ?: ($o->customer_name ?? ''))));
            if ($key !== '') {
                $customerKeys->push($key);
                if (($o->placed_at ?? $o->created_at)?->gte($monthStart)) {
                    $thisMonthCustomerKeys->push($key);
                }
            }
        }
        foreach ($unifiedEnrollments as $enr) {
            $key = strtolower(trim((string) ($enr->user?->email ?: ($enr->user?->name ?? ''))));
            if ($key !== '') {
                $customerKeys->push($key);
                if (($enr->enrolled_at ?? $enr->created_at)?->gte($monthStart)) {
                    $thisMonthCustomerKeys->push($key);
                }
            }
        }
        $totalCustomers = $customerKeys->unique()->count();
        $thisMonthCustomers = $thisMonthCustomerKeys->unique()->count();

        $coursesCount = $unifiedCourses->count();
        $coursesPendingCount = $unifiedCourses->where('status', 'pending')->count();
        $servicesCount = $services->count();
        $servicesPendingCount = $services->where('status', 'pending')->count();
        $productsCount = $products->count();
        $productsPendingCount = $products->where('status', 'pending')->count();
        $listingsCount = $unifiedListings->count();
        $listingsPendingCount = $unifiedListings->where('status', 'pending')->count();

        $promoViews = !empty($sellerIds) && Schema::hasTable('promotions')
            ? (int) Promotion::whereIn('seller_id', $sellerIds)->sum('views_count')
            : 0;
        $totalViews = $promoViews + (int) $unifiedCourses->sum('views');

        // Real Category Earnings
        $courseRevenue = (float) $activeOrders->where('order_type', 'Course')->sum('amount');
        $serviceRevenue = (float) $activeOrders->where('order_type', 'Service')->sum('amount');
        $productRevenue = (float) $activeOrders->where('order_type', 'Product')->sum('amount');
        $listingRevenue = (float) $activeOrders->where('order_type', 'Business')->sum('amount');

        $categoryStats = [
            'courses' => [
                'amount'  => $courseRevenue,
                'percent' => $totalEarnings > 0 ? round(($courseRevenue / $totalEarnings) * 100) : 0,
            ],
            'services' => [
                'amount'  => $serviceRevenue,
                'percent' => $totalEarnings > 0 ? round(($serviceRevenue / $totalEarnings) * 100) : 0,
            ],
            'products' => [
                'amount'  => $productRevenue,
                'percent' => $totalEarnings > 0 ? round(($productRevenue / $totalEarnings) * 100) : 0,
            ],
            'listings' => [
                'amount'  => $listingRevenue,
                'percent' => $totalEarnings > 0 ? round(($listingRevenue / $totalEarnings) * 100) : 0,
            ],
        ];

        // 7-day sales timeline for chart
        $chartLabels = [];
        $chartCourses = [];
        $chartServices = [];
        $chartProducts = [];
        $chartListings = [];

        for ($i = 6; $i >= 0; $i--) {
            $dayStr = now()->subDays($i)->toDateString();
            $chartLabels[] = now()->subDays($i)->format('M d');

            if ($ordersCount > 0) {
                $dayOrders = $activeOrders->filter(fn ($o) => ($o->placed_at ?? $o->created_at)?->toDateString() === $dayStr);
                $chartCourses[]  = (float) $dayOrders->where('order_type', 'Course')->sum('amount');
                $chartServices[] = (float) $dayOrders->where('order_type', 'Service')->sum('amount');
                $chartProducts[] = (float) $dayOrders->where('order_type', 'Product')->sum('amount');
                $chartListings[] = (float) $dayOrders->where('order_type', 'Business')->sum('amount');
            } else {
                $chartCourses[]  = 0;
                $chartServices[] = 0;
                $chartProducts[] = 0;
                $chartListings[] = 0;
            }
        }

        $chartData = [
            'labels'   => $chartLabels,
            'courses'  => $chartCourses,
            'services' => $chartServices,
            'products' => $chartProducts,
            'listings' => $chartListings,
        ];

        $avgRating = $unifiedReviews->count() > 0 ? round((float) $unifiedReviews->avg('rating'), 1) : 0.0;

        $stats = [
            'total_orders'      => $ordersCount,
            'orders_growth'     => $ordersCount > 0 ? '+0%' : '0%',
            'orders_sub'        => $thisMonthOrders . ' this month',
            'total_earnings'    => $totalEarnings,
            'earnings_growth'   => $totalEarnings > 0 ? '+0%' : '0%',
            'earnings_sub'      => '₹' . number_format($thisMonthEarnings) . ' this month',
            'total_views'       => $totalViews,
            'views_growth'      => $totalViews > 0 ? 'Live' : '0%',
            'views_sub'         => number_format($unifiedEnrollments->count()) . ' enrolled learners',
            'total_customers'   => $totalCustomers,
            'customers_growth'  => $totalCustomers > 0 ? '+0%' : '0%',
            'customers_sub'     => $thisMonthCustomers . ' this month',
            'courses_count'     => $coursesCount,
            'courses_pending'   => $coursesPendingCount,
            'services_count'    => $servicesCount,
            'services_pending'  => $servicesPendingCount,
            'products_count'    => $productsCount,
            'products_pending'  => $productsPendingCount,
            'listings_count'    => $listingsCount,
            'listings_pending'  => $listingsPendingCount,
            'avg_rating'        => $avgRating,
            'reviews_count'     => $unifiedReviews->count(),
            'enrollments_count' => $unifiedEnrollments->count(),
        ];

        $recentOrders = $unifiedOrders->take(5)->values();
        $recentReviews = $unifiedReviews->take(4)->values();
        $recentCourses = $unifiedCourses->take(5)->values();
        $storePublicUrl = $seller ? SellerLegacyDataService::getSellerPublicUrl($seller) : route('home');

        return view('seller.dashboard', [
            'seller'         => $seller,
            'user'           => $user,
            'stats'          => $stats,
            'categoryStats'  => $categoryStats,
            'chartData'      => $chartData,
            'recentOrders'   => $recentOrders,
            'recentReviews'  => $recentReviews,
            'recentCourses'  => $recentCourses,
            'storePublicUrl' => $storePublicUrl,
        ]);
    }

    /**
     * Render the seller's own Store Preview page (never redirects to homepage).
     */
    public function storePreview(): View
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $seller = SellerLegacyDataService::resolveSellerForUser($user);
        $sellerIds = $seller ? SellerLegacyDataService::relatedSellerIds($seller) : [];

        $unifiedCourses = $seller ? SellerLegacyDataService::getUnifiedCourses($seller) : collect();
        $unifiedListings = $seller ? SellerLegacyDataService::getUnifiedBusinessListings($seller) : collect();
        $unifiedEnrollments = $seller ? SellerLegacyDataService::getSellerEnrollments($seller) : collect();
        $unifiedReviews = $seller ? SellerLegacyDataService::getUnifiedReviews($seller) : collect();

        $services = !empty($sellerIds) && Schema::hasTable('services')
            ? Service::whereIn('seller_id', $sellerIds)->latest('id')->get()
            : collect();
        $products = !empty($sellerIds) && Schema::hasTable('products')
            ? Product::whereIn('seller_id', $sellerIds)->latest('id')->get()
            : collect();

        $storePublicUrl = $seller ? SellerLegacyDataService::getSellerPublicUrl($seller) : null;
        if ($storePublicUrl === route('home')) {
            $storePublicUrl = null;
        }

        return view('seller.store-preview', [
            'seller'           => $seller,
            'user'             => $user,
            'courses'          => $unifiedCourses,
            'listings'         => $unifiedListings,
            'services'         => $services,
            'products'         => $products,
            'reviews'          => $unifiedReviews,
            'avgRating'        => $unifiedReviews->count() > 0 ? round((float) $unifiedReviews->avg('rating'), 1) : 0.0,
            'learnersCount'    => $unifiedEnrollments->count(),
            'storePublicUrl'   => $storePublicUrl,
        ]);
    }

    /**
     * Protected selling operations - Protected by EnsureSellerApproved middleware
     */
    public function createCourse(): View
    {
        return view('seller.listings-placeholder', [
            'type'  => 'Course',
            'title' => 'Create & Upload Online Course',
        ]);
    }

    public function createService(): View
    {
        return view('seller.listings-placeholder', [
            'type'  => 'Service',
            'title' => 'List Professional Service',
        ]);
    }

    public function createProduct(): View
    {
        return view('seller.listings-placeholder', [
            'type'  => 'Product',
            'title' => 'Add Marketplace Product',
        ]);
    }

    public function createListing(): View
    {
        return view('seller.listings-placeholder', [
            'type'  => 'Business Listing',
            'title' => 'Publish Business Listing',
        ]);
    }
}
