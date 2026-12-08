<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Seller;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SellerPlanController extends Controller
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

    public static function ensurePlanSchema(): void
    {
        if (!Schema::hasTable('seller_subscriptions')) {
            Schema::create('seller_subscriptions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('seller_id')->index();
                $table->string('subscription_code', 40)->unique();
                $table->string('plan_slug', 40);
                $table->string('plan_name', 80);
                $table->string('billing_cycle', 20)->default('monthly');
                $table->decimal('price', 10, 2)->default(0);
                $table->decimal('commission_rate', 5, 2)->default(15.00);
                $table->string('status', 30)->default('Active');
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public static function availablePlans(): array
    {
        return [
            'starter' => [
                'slug'            => 'starter',
                'name'            => 'Starter Free',
                'badge'           => 'Free Forever',
                'tagline'         => 'Essential tools to start selling online',
                'monthly_price'   => 0,
                'yearly_price'    => 0,
                'commission_rate' => 15,
                'is_popular'      => false,
                'accent'          => '#64748b',
                'features'        => [
                    'Up to 3 active Courses, Services & Products',
                    '1 Standard Business Directory Listing',
                    'Standard marketplace search ranking',
                    'Seller Messenger & Order management dashboard',
                    '15% platform commission on completed sales',
                ],
            ],
            'pro' => [
                'slug'            => 'pro',
                'name'            => 'Pro Growth',
                'badge'           => 'Most Popular',
                'tagline'         => 'Get more visibility and higher sales',
                'monthly_price'   => 1499,
                'yearly_price'    => 14990,
                'commission_rate' => 10,
                'is_popular'      => true,
                'accent'          => '#0066ff',
                'features'        => [
                    'Unlimited Courses, Services & Digital Products',
                    'Priority search boost across Marketplace categories',
                    'PRO Verified Storefront Crown Badge',
                    '₹1,000 Monthly Promotional Ad Credits included',
                    'Reduced 10% platform commission (keep 90% revenue)',
                    'Full Funnel Analytics & Priority Admin Approval',
                ],
            ],
            'enterprise' => [
                'slug'            => 'enterprise',
                'name'            => 'Enterprise Academy',
                'badge'           => 'Maximum Reach',
                'tagline'         => 'Built for top coaching institutes & agencies',
                'monthly_price'   => 3499,
                'yearly_price'    => 34990,
                'commission_rate' => 5,
                'is_popular'      => false,
                'accent'          => '#d97706',
                'features'        => [
                    'Everything in Pro Growth + Multi-Branch Support',
                    'Lowest 5% platform commission (keep 95% revenue)',
                    'Homepage Featured Banner & Top Directory Spot',
                    '₹2,500 Monthly Promotional Ad Credits included',
                    'Instant WhatsApp Lead Alerts & Dedicated Manager',
                    'Custom Branded Certificates & Bulk Coupon Tools',
                ],
            ],
        ];
    }

    public static function getActivePlanForSeller(?Seller $seller): array
    {
        $plans = static::availablePlans();
        if (!$seller) {
            return $plans['starter'] + ['billing_cycle' => 'monthly', 'ends_at' => null, 'status' => 'Active', 'subscription_code' => null];
        }

        try {
            static::ensurePlanSchema();
            $sub = DB::table('seller_subscriptions')
                ->where('seller_id', $seller->id)
                ->where('status', 'Active')
                ->orderByDesc('id')
                ->first();

            if ($sub && isset($plans[$sub->plan_slug])) {
                return array_merge($plans[$sub->plan_slug], [
                    'billing_cycle'     => $sub->billing_cycle,
                    'paid_price'        => (float) $sub->price,
                    'ends_at'           => $sub->ends_at,
                    'starts_at'         => $sub->starts_at,
                    'status'            => $sub->status,
                    'subscription_code' => $sub->subscription_code,
                ]);
            }
        } catch (\Throwable $e) {
        }

        return array_merge($plans['starter'], [
            'billing_cycle'     => 'monthly',
            'paid_price'        => 0,
            'ends_at'           => null,
            'starts_at'         => null,
            'status'            => 'Active',
            'subscription_code' => null,
        ]);
    }

    public function index(): View
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403, 'Seller profile not found.');
        }

        static::ensurePlanSchema();
        $plans = static::availablePlans();
        $activePlan = static::getActivePlanForSeller($seller);

        $history = DB::table('seller_subscriptions')
            ->where('seller_id', $seller->id)
            ->orderByDesc('id')
            ->get();

        $grossSales = (float) Order::where('seller_id', $seller->id)
            ->where('status', '!=', 'cancelled')
            ->sum('amount');

        $currentCommissionPct = (float) ($activePlan['commission_rate'] ?? 15);
        $monthlySavingsOnCurrentSales = round($grossSales * max(0, (15 - $currentCommissionPct) / 100), 2);
        $proEstimatedSavings = round($grossSales * 0.05, 2);

        $kpiPopupsData = [
            'history' => $history->map(fn($h) => [
                'code'   => $h->subscription_code,
                'plan'   => $h->plan_name,
                'cycle'  => ucfirst($h->billing_cycle),
                'price'  => '₹' . number_format((float) $h->price, 2),
                'fee'    => number_format((float) $h->commission_rate, 0) . '%',
                'status' => $h->status,
                'period' => ($h->starts_at ? date('d M Y', strtotime((string) $h->starts_at)) : '-') . ' → ' . ($h->ends_at ? date('d M Y', strtotime((string) $h->ends_at)) : 'Ongoing'),
            ])->values()->all(),
            'comparison' => array_values(array_map(fn($p) => [
                'code'   => strtoupper($p['slug']),
                'plan'   => $p['name'],
                'cycle'  => 'Monthly / Yearly',
                'price'  => '₹' . number_format($p['monthly_price']) . ' / ₹' . number_format($p['yearly_price']),
                'fee'    => $p['commission_rate'] . '%',
                'status' => $p['slug'] === $activePlan['slug'] ? 'Current Plan' : 'Available',
                'period' => $p['tagline'],
            ], $plans)),
        ];

        return view('seller.plans.index', compact(
            'seller',
            'plans',
            'activePlan',
            'history',
            'grossSales',
            'monthlySavingsOnCurrentSales',
            'proEstimatedSavings',
            'kpiPopupsData'
        ));
    }

    public function subscribe(Request $request): RedirectResponse
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403);
        }

        static::ensurePlanSchema();
        $plans = static::availablePlans();

        $validated = $request->validate([
            'plan_slug'     => ['required', 'string', 'in:starter,pro,enterprise'],
            'billing_cycle' => ['required', 'string', 'in:monthly,yearly'],
        ]);

        $plan = $plans[$validated['plan_slug']];
        $cycle = $validated['billing_cycle'];
        $price = $cycle === 'yearly' ? $plan['yearly_price'] : $plan['monthly_price'];

        // Mark existing active plans as Superseded
        DB::table('seller_subscriptions')
            ->where('seller_id', $seller->id)
            ->where('status', 'Active')
            ->update([
                'status'     => 'Superseded',
                'updated_at' => now(),
            ]);

        $startsAt = now();
        $endsAt = $plan['slug'] === 'starter'
            ? null
            : ($cycle === 'yearly' ? now()->addYear() : now()->addMonth());

        $code = 'SUB-' . strtoupper(Str::random(7));
        DB::table('seller_subscriptions')->insert([
            'seller_id'         => $seller->id,
            'subscription_code' => $code,
            'plan_slug'         => $plan['slug'],
            'plan_name'         => $plan['name'],
            'billing_cycle'     => $cycle,
            'price'             => $price,
            'commission_rate'   => $plan['commission_rate'],
            'status'            => 'Active',
            'starts_at'         => $startsAt,
            'ends_at'           => $endsAt,
            'created_at'        => now(),
            'updated_at'        => now(),
        ]);

        return redirect()->route('seller.plans.index')
            ->with('success', "Successfully activated {$plan['name']} (" . ucfirst($cycle) . ")! Platform fee is now {$plan['commission_rate']}%.");
    }

    public function cancel(): RedirectResponse
    {
        $seller = $this->getSeller();
        if (!$seller) {
            abort(403);
        }

        static::ensurePlanSchema();

        DB::table('seller_subscriptions')
            ->where('seller_id', $seller->id)
            ->where('status', 'Active')
            ->update([
                'status'     => 'Cancelled',
                'updated_at' => now(),
            ]);

        return redirect()->route('seller.plans.index')
            ->with('info', 'Your paid plan has been cancelled and reverted to Starter Free.');
    }
}
