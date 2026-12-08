<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSeller
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $previousGuard = Auth::getDefaultDriver();

        // Priority 1: Dedicated seller session guard (keeps Customer 'web' session untouched across tabs)
        $sellerUser = Auth::guard('seller')->user();
        if ($sellerUser && ($sellerUser->isSeller() || $sellerUser->isSuperAdmin())) {
            Auth::shouldUse('seller');
            try {
                return $this->authorizeSellerAccess($request, $next, $sellerUser, 'seller');
            } finally {
                Auth::shouldUse($previousGuard);
            }
        }

        // Priority 2: Legacy/test web guard ONLY if authenticated user on web is actually a Seller or Super Admin
        $webUser = Auth::guard('web')->user();
        if ($webUser && ($webUser->isSeller() || $webUser->isSuperAdmin())) {
            Auth::shouldUse('web');
            try {
                return $this->authorizeSellerAccess($request, $next, $webUser, 'web');
            } finally {
                Auth::shouldUse($previousGuard);
            }
        }

        // Priority 3: Super Admin logged in on admin guard
        $admin = Auth::guard('admin')->user();
        if ($admin && $admin->isSuperAdmin()) {
            Auth::shouldUse('admin');
            try {
                $this->ensureSuperAdminSellerProfile($admin);
                return $next($request);
            } finally {
                Auth::shouldUse($previousGuard);
            }
        }

        // Do NOT log out 'web' Customer session if a Customer is active in another tab!
        return redirect()->route('seller.login')
            ->with('error', 'Please log in with your seller account to access the Seller Dashboard.');
    }

    protected function authorizeSellerAccess(Request $request, Closure $next, $user, string $guard): Response
    {
        if ($user->isSeller()) {
            $seller = $user->seller;
            if (!$seller) {
                $seller = \App\Models\Seller::firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'seller_code'         => 'DC-SELL-' . str_pad((string)$user->id, 6, '0', STR_PAD_LEFT),
                        'account_type'        => \App\Models\Seller::ACCOUNT_TYPE_INDIVIDUAL,
                        'seller_status'       => \App\Models\Seller::STATUS_ACTIVE,
                        'verification_status' => \App\Models\Seller::VERIFICATION_VERIFIED,
                        'registration_date'   => now(),
                        'approved_at'         => now(),
                    ]
                );
                \App\Models\SellerBusinessDetail::firstOrCreate(
                    ['seller_id' => $seller->id],
                    [
                        'business_name' => $user->name . "'s Store",
                        'city'          => 'Ahmedabad',
                    ]
                );
            }

            if ($seller->isInactive()) {
                Auth::guard($guard)->logout();

                return redirect()->route('seller.login')
                    ->with('error', 'Your seller account has been deactivated. Please contact support.');
            }

            return $next($request);
        }

        if ($user->isSuperAdmin()) {
            $this->ensureSuperAdminSellerProfile($user);
            return $next($request);
        }

        return redirect()->route('seller.login')
            ->with('error', 'Access restricted. Only seller accounts can access this portal.');
    }

    protected function ensureSuperAdminSellerProfile($user): void
    {
        $seller = $user->seller;
        if (!$seller) {
            try {
                $seller = \App\Models\Seller::firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'seller_code'         => 'DC-ADMIN-000001',
                        'account_type'        => \App\Models\Seller::ACCOUNT_TYPE_INSTITUTE,
                        'seller_status'       => \App\Models\Seller::STATUS_ACTIVE,
                        'verification_status' => \App\Models\Seller::VERIFICATION_VERIFIED,
                        'registration_date'   => now(),
                        'approved_at'         => now(),
                        'approved_by'         => $user->id,
                    ]
                );
                \App\Models\SellerBusinessDetail::firstOrCreate(
                    ['seller_id' => $seller->id],
                    [
                        'business_name' => 'Digital Class Official Store',
                        'category'      => 'Technology & Education',
                        'city'          => 'Ahmedabad',
                    ]
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Error creating seller profile for superadmin: ' . $e->getMessage());
            }
        }
    }
}
