<?php

namespace App\Http\Middleware;

use App\Services\AdminRbacService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $previousGuard = Auth::getDefaultDriver();

        $admin = Auth::guard('admin')->user();
        if ($admin && $admin->isAdmin() && !$admin->is_blocked) {
            if ($denied = $this->checkPermission($request, $admin)) {
                return $denied;
            }
            Auth::shouldUse('admin');
            try {
                return $next($request);
            } finally {
                Auth::shouldUse($previousGuard);
            }
        }

        $webUser = Auth::guard('web')->user();
        if ($webUser && $webUser->isAdmin() && !$webUser->is_blocked) {
            if ($denied = $this->checkPermission($request, $webUser)) {
                return $denied;
            }
            Auth::guard('admin')->login($webUser);
            Auth::shouldUse('admin');
            try {
                return $next($request);
            } finally {
                Auth::shouldUse($previousGuard);
            }
        }

        return redirect()->route('admin.login')
            ->with('error', 'Please log in to access the Super Admin Portal.');
    }

    protected function checkPermission(Request $request, $user): ?Response
    {
        $perm = AdminRbacService::permissionForRoute($request->route()?->getName());
        if ($perm !== null && !AdminRbacService::userHasPermission($user, $perm)) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'You do not have permission for this module.'], 403);
            }
            if ($request->route()?->getName() !== 'admin.dashboard') {
                return redirect()->route('admin.dashboard')
                    ->with('error', 'Access denied: your assigned role does not include permission for that section.');
            }
        }

        return null;
    }
}
