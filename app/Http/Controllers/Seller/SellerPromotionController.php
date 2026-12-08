<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\BusinessListing;
use App\Models\Course;
use App\Models\DiscountCoupon;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Seller;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SellerPromotionController extends Controller
{
    /**
     * Resolve current effective seller.
     */
    protected function getEffectiveSeller(): ?Seller
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        if (!$user) {
            return null;
        }

        if ($user->seller) {
            return $user->seller;
        }

        // Super Admin viewing seller portal
        return Seller::first();
    }

    /**
     * Display the Promotions center.
     */
    public function index(Request $request): View
    {
        $seller = $this->getEffectiveSeller();
        if (!$seller) {
            abort(403, 'Seller profile not found.');
        }

        $currentTab = $request->query('tab', 'create');

        // Dynamic KPI metrics directly from real database
        $activeCount = Promotion::where('seller_id', $seller->id)->where('status', 'Active')->count();
        $endingThisWeek = Promotion::where('seller_id', $seller->id)->where('status', 'Active')->whereBetween('end_date', [now(), now()->addDays(7)])->count();
        $totalViews = (int) Promotion::where('seller_id', $seller->id)->sum('views_count');
        $totalRevenue = (float) Promotion::where('seller_id', $seller->id)->sum('revenue_generated');
        $totalSales = (int) Promotion::where('seller_id', $seller->id)->sum('sales_count');
        $newCustomers = $seller->orders()->distinct('customer_email')->count('customer_email');

        $kpis = [
            'active_promotions' => $activeCount,
            'ending_this_week'  => $endingThisWeek,
            'total_views'       => number_format($totalViews),
            'views_growth'      => '0 this month',
            'sales_amount'      => '₹' . number_format($totalRevenue),
            'orders_count'      => $totalSales,
            'new_customers'     => $newCustomers,
        ];

        // Promotion Pricing Map requested by user:
        // 1000, 1500, 2000, 2500
        $pricing = [
            'Featured Listing' => 1000,
            'Banner Promotion' => 1500,
            'Discount Offer'   => 1000,
            'Social Media Kit' => 2000,
            'Email Campaign'   => 2500,
        ];

        // Available items to promote
        $courses = Course::where('seller_id', $seller->id)->get();
        $services = Service::where('seller_id', $seller->id)->get();
        $products = Product::where('seller_id', $seller->id)->get();
        $listings = BusinessListing::where('seller_id', $seller->id)->get();

        // Promotions and Coupons list
        $promotions = Promotion::where('seller_id', $seller->id)->latest()->get();
        $coupons = DiscountCoupon::where('seller_id', $seller->id)->latest()->get();

        $sellerOrders = $seller->orders()->latest('placed_at')->get();
        $distinctCustomers = $sellerOrders->groupBy(fn($o) => strtolower(trim((string) ($o->customer_email ?: $o->customer_name))))
            ->map(function ($grp) {
                $first = $grp->first();
                return [
                    'col1' => $first->customer_name ?: 'Customer',
                    'col2' => $first->customer_email ?: '-',
                    'col3' => $grp->count() . ' orders',
                    'col4' => '₹' . number_format((float) $grp->where('status', '!=', 'cancelled')->sum('amount'), 2),
                    'col5' => $first->placed_at ? $first->placed_at->format('d M Y') : '',
                ];
            })->values()->all();

        $mapPromo = static function ($p): array {
            return [
                'col1' => $p->promotion_code,
                'col2' => $p->listing_title . ' (' . $p->promotion_type . ')',
                'col3' => $p->views_count . ' views • ' . $p->clicks_count . ' clicks',
                'col4' => '₹' . number_format((float) $p->revenue_generated, 2),
                'col5' => $p->status,
            ];
        };

        $kpiPopupsData = [
            'active'    => $promotions->where('status', 'Active')->map($mapPromo)->values()->all(),
            'views'     => $promotions->sortByDesc('views_count')->map($mapPromo)->values()->all(),
            'sales'     => $promotions->sortByDesc('revenue_generated')->map($mapPromo)->values()->all(),
            'customers' => $distinctCustomers,
        ];

        return view('seller.promotions.index', [
            'seller'        => $seller,
            'currentTab'    => $currentTab,
            'kpis'          => $kpis,
            'kpiPopupsData' => $kpiPopupsData,
            'pricing'       => $pricing,
            'courses'       => $courses,
            'services'      => $services,
            'products'      => $products,
            'listings'      => $listings,
            'promotions'    => $promotions,
            'coupons'       => $coupons,
        ]);
    }

    /**
     * Store and launch a new promotion campaign.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'listing_type'   => 'required|string|in:Course,Service,Product,Business Listing',
            'promotion_type' => 'required|string|in:Featured Listing,Banner Promotion,Discount Offer,Social Media Kit,Email Campaign',
            'listing_title'  => 'required|string|max:255',
            'duration_days'  => 'required|integer|min:3|max:90',
            'discount_pct'   => 'nullable|integer|min:0|max:90',
            'original_price' => 'nullable|numeric|min:0',
        ]);

        $seller = $this->getEffectiveSeller();
        if (!$seller) {
            abort(403);
        }

        // Set price based on requested pricing structure:
        // 1000, 1500, 2000, 2500
        $chargeAmount = match ($request->promotion_type) {
            'Featured Listing' => 1000,
            'Banner Promotion' => 1500,
            'Social Media Kit' => 2000,
            'Email Campaign'   => 2500,
            default            => 1000,
        };

        $origPrice = (float) ($request->original_price ?: 2999);
        $discountPct = (int) ($request->discount_pct ?: 20);
        $offerPrice = $origPrice * (1 - ($discountPct / 100));

        $startDate = Carbon::today();
        $endDate = Carbon::today()->addDays((int) $request->duration_days);

        Promotion::create([
            'seller_id'           => $seller->id,
            'promotion_code'      => 'PRM-' . rand(10000, 99999),
            'listing_type'        => $request->listing_type,
            'listing_title'       => $request->listing_title,
            'listing_thumbnail'   => $request->listing_thumbnail ?: 'https://images.unsplash.com/photo-1432888622747-4eb9a8efeb07?auto=format&fit=crop&w=300&q=80',
            'original_price'      => $origPrice,
            'offer_price'         => $offerPrice,
            'discount_percentage' => $discountPct,
            'promotion_type'      => $request->promotion_type,
            'charge_amount'       => $chargeAmount,
            'duration_days'       => (int) $request->duration_days,
            'start_date'          => $startDate,
            'end_date'            => $endDate,
            'status'              => 'Active',
            'views_count'         => 0,
            'clicks_count'        => 0,
            'sales_count'         => 0,
            'revenue_generated'   => 0,
            'banner_template'     => $request->banner_template ?: 'purple_gradient',
            'target_audience'     => $request->target_audience ?: 'All Marketplace Visitors & Students',
            'payment_status'      => 'Paid',
        ]);

        return redirect()->route('seller.promotions.index', ['tab' => 'my-promotions'])
            ->with('success', "Promotion campaign launched successfully! Charged ₹{$chargeAmount} for {$request->promotion_type}.");
    }

    /**
     * Create a new discount coupon.
     */
    public function storeCoupon(Request $request): RedirectResponse
    {
        $request->validate([
            'coupon_code'      => 'required|string|max:30',
            'discount_type'    => 'required|in:percentage,flat',
            'discount_value'   => 'required|numeric|min:1',
            'min_order_amount' => 'nullable|numeric|min:0',
            'applicable_to'    => 'required|in:all,courses,services,products',
            'valid_until'      => 'required|date|after_or_equal:today',
        ]);

        $seller = $this->getEffectiveSeller();
        if (!$seller) {
            abort(403);
        }

        DiscountCoupon::create([
            'seller_id'        => $seller->id,
            'coupon_code'      => strtoupper(trim($request->coupon_code)),
            'discount_type'    => $request->discount_type,
            'discount_value'   => $request->discount_value,
            'min_order_amount' => $request->min_order_amount ?: 0,
            'applicable_to'    => $request->applicable_to,
            'usage_limit'      => $request->usage_limit ?: 100,
            'used_count'       => 0,
            'valid_from'       => Carbon::today(),
            'valid_until'      => $request->valid_until,
            'status'           => 'Active',
        ]);

        return redirect()->route('seller.promotions.index', ['tab' => 'coupons'])
            ->with('success', 'Discount coupon created successfully!');
    }

    /**
     * Pause / Resume an existing promotion.
     */
    public function toggleStatus(Promotion $promotion): RedirectResponse
    {
        $seller = $this->getEffectiveSeller();
        if (!$seller || $promotion->seller_id !== $seller->id) {
            abort(403);
        }

        $newStatus = ($promotion->status === 'Active') ? 'Paused' : 'Active';
        $promotion->update(['status' => $newStatus]);

        return back()->with('success', "Promotion campaign status updated to {$newStatus}.");
    }
}

