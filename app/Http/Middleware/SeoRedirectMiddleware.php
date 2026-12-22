<?php

namespace App\Http\Middleware;

use App\Models\SeoRedirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SeoRedirectMiddleware
{
    /**
     * Handle dynamic 301/302 SEO redirects configured in /admin/seo?tab=redirects.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $next($request);
        }

        if ($request->is('admin*') || $request->is('super/admin*') || $request->is('api/*')) {
            return $next($request);
        }

        $path = SeoRedirect::normalizePath('/' . ltrim($request->path(), '/'));
        $map = SeoRedirect::activeMap();

        if (isset($map[$path])) {
            $rule = $map[$path];
            $target = (string) ($rule['target_url'] ?? '');
            if ($target !== '' && SeoRedirect::normalizePath($target) !== $path) {
                try {
                    SeoRedirect::where('id', $rule['id'])->increment('hits');
                } catch (\Throwable $e) {
                    // Never block redirect if hit counter write fails
                }

                $dest = (str_starts_with($target, 'http://') || str_starts_with($target, 'https://'))
                    ? $target
                    : url('/' . ltrim($target, '/'));

                return redirect()->to($dest, $rule['status_code'] ?? 301);
            }
        }

        return $next($request);
    }
}
