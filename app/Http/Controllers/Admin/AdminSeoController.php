<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessListing;
use App\Models\Course;
use App\Models\ElearnCourse;
use App\Models\Post;
use App\Models\Product;
use App\Models\SeoRedirect;
use App\Models\SeoSetting;
use App\Models\Service;
use App\Support\PersistentUpload;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminSeoController extends Controller
{
    public const ALLOWED_TABS = [
        'dashboard',
        'global',
        'categories',
        'listing',
        'sitemap',
        'redirects',
        'schema',
        'blog',
        'analytics',
    ];

    /**
     * Display SEO Management studio.
     */
    public function index(Request $request): View
    {
        $tab = in_array($request->query('tab'), self::ALLOWED_TABS, true)
            ? $request->query('tab')
            : 'global';

        $allowedSections = ['courses', 'services', 'products', 'businesses', 'categories'];
        $defaultSection = $tab === 'categories' ? 'categories' : 'courses';
        $section = in_array($request->query('section'), $allowedSections, true)
            ? $request->query('section')
            : $defaultSection;

        $defaults = SeoSetting::defaultAttributes();
        $seo = SeoSetting::first();
        if (!$seo) {
            $seo = SeoSetting::create(SeoSetting::filterExistingColumns($defaults));
        }

        foreach ($defaults as $key => $val) {
            $current = $seo->getAttribute($key);
            if ($current === null || $current === '') {
                $seo->setAttribute($key, $val);
            }
        }

        $counts = $this->computeCatalogCounts();
        $seoScore = $this->calculateSeoScore($seo);
        $scoreLabel = $seoScore >= 90 ? 'Excellent' : ($seoScore >= 75 ? 'Good' : 'Needs Review');

        $redirects = collect();
        $redirectHits = 0;
        try {
            if (Schema::hasTable('seo_redirects')) {
                $redirects = SeoRedirect::latest('id')->get();
                $redirectHits = (int) SeoRedirect::sum('hits');
            }
        } catch (\Throwable $e) {
            $redirects = collect();
        }

        $kpi = [
            'indexed_pages'   => number_format($counts['indexed']),
            'indexed_growth'  => 'Live DB',
            'indexed_sub'     => 'Active Public URLs',
            'total_seo_pages' => number_format($counts['total']),
            'total_seo_sub'   => number_format($counts['courses']) . ' Courses • ' . number_format($counts['services']) . ' Services • ' . number_format($counts['products']) . ' Products • ' . number_format($counts['businesses']) . ' Businesses',
            'sitemap_status'  => 'Active',
            'sitemap_sub'     => 'Last updated: ' . ($seo->sitemap_last_generated ? $seo->sitemap_last_generated->format('d M Y') : now()->format('d M Y')),
            'robots_status'   => str_contains(strtolower((string) $seo->robots_txt_content), 'disallow: /admin') ? 'Configured' : 'Custom',
            'robots_sub'      => $seo->meta_robots ?: 'Index, Follow',
            'seo_score'       => $seoScore . '/100',
            'seo_score_num'   => $seoScore,
            'seo_score_label' => $scoreLabel,
            'organic_traffic' => $seo->organic_traffic ?: '3.2M',
            'traffic_growth'  => '+18%',
            'traffic_sub'     => 'Estimated Monthly Reach',
        ];

        $auditItems = [
            ['label' => 'Global Site Title Configured', 'ok' => strlen((string) $seo->site_title) >= 20, 'tab' => 'global'],
            ['label' => 'Meta Description Optimal (50-160 chars)', 'ok' => strlen((string) $seo->meta_description) >= 50, 'tab' => 'global'],
            ['label' => 'Courses Dynamic Meta Template Ready', 'ok' => !empty($seo->course_title_template) && !empty($seo->course_description_template), 'tab' => 'listing'],
            ['label' => 'Services Dynamic Meta Template Ready', 'ok' => !empty($seo->service_title_template) && !empty($seo->service_description_template), 'tab' => 'listing'],
            ['label' => 'Products Dynamic Meta Template Ready', 'ok' => !empty($seo->product_title_template) && !empty($seo->product_description_template), 'tab' => 'listing'],
            ['label' => 'Business Directory Meta Template Ready', 'ok' => !empty($seo->business_title_template) && !empty($seo->business_description_template), 'tab' => 'listing'],
            ['label' => 'Category Directory SEO Template Ready', 'ok' => !empty($seo->category_title_template), 'tab' => 'categories'],
            ['label' => 'Blog SEO Template Ready', 'ok' => !empty($seo->blog_title_template), 'tab' => 'blog'],
            ['label' => 'Open Graph & Twitter Cards Enabled', 'ok' => (bool) ($seo->enable_open_graph && $seo->enable_twitter_card), 'tab' => 'global'],
            ['label' => 'JSON-LD Structured Schema Enabled', 'ok' => (bool) $seo->enable_json_ld, 'tab' => 'schema'],
        ];

        $sampleData = $this->loadLiveSampleData($counts);

        return view('admin.seo.index', [
            'seo'          => $seo,
            'tab'          => $tab,
            'section'      => $section,
            'kpi'          => $kpi,
            'counts'       => $counts,
            'redirects'    => $redirects,
            'redirectHits' => $redirectHits,
            'auditItems'   => $auditItems,
            'sampleData'   => $sampleData,
        ]);
    }

    /**
     * Update Global SEO, Section Templates, Schema, Blog Templates, Assets & Robots.txt.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'site_title'                    => 'nullable|string|max:160',
            'site_tagline'                  => 'nullable|string|max:160',
            'meta_description'              => 'nullable|string|max:250',
            'default_keywords'              => 'nullable|string|max:350',
            'social_image_url'              => 'nullable|string|max:500',
            'favicon_url'                   => 'nullable|string|max:500',
            'social_image_file'             => 'nullable|image|max:4096',
            'favicon_file'                  => 'nullable|image|max:2048',
            'meta_robots'                   => 'nullable|string|max:80',
            'canonical_mode'                => 'nullable|string|max:80',
            'robots_txt_content'            => 'nullable|string|max:3000',
            'course_title_template'         => 'nullable|string|max:200',
            'course_description_template'   => 'nullable|string|max:400',
            'course_url_template'           => 'nullable|string|max:150',
            'course_focus_keywords'         => 'nullable|string|max:300',
            'service_title_template'        => 'nullable|string|max:200',
            'service_description_template'  => 'nullable|string|max:400',
            'service_url_template'          => 'nullable|string|max:150',
            'service_focus_keywords'        => 'nullable|string|max:300',
            'product_title_template'        => 'nullable|string|max:200',
            'product_description_template'  => 'nullable|string|max:400',
            'product_url_template'          => 'nullable|string|max:150',
            'product_focus_keywords'        => 'nullable|string|max:300',
            'business_title_template'       => 'nullable|string|max:200',
            'business_description_template' => 'nullable|string|max:400',
            'business_url_template'         => 'nullable|string|max:150',
            'business_focus_keywords'       => 'nullable|string|max:300',
            'category_title_template'       => 'nullable|string|max:200',
            'category_description_template' => 'nullable|string|max:400',
            'category_url_template'         => 'nullable|string|max:150',
            'category_focus_keywords'       => 'nullable|string|max:300',
            'blog_title_template'           => 'nullable|string|max:200',
            'blog_description_template'     => 'nullable|string|max:400',
            'blog_url_template'             => 'nullable|string|max:150',
            'blog_focus_keywords'           => 'nullable|string|max:300',
            'schema_org_name'               => 'nullable|string|max:120',
            'schema_org_phone'              => 'nullable|string|max:40',
            'schema_org_email'              => 'nullable|string|max:120',
            'schema_same_as'                => 'nullable|string|max:600',
            'enable_open_graph'             => 'nullable|boolean',
            'enable_twitter_card'           => 'nullable|boolean',
            'enable_breadcrumbs'            => 'nullable|boolean',
            'enable_json_ld'                => 'nullable|boolean',
        ]);

        $seo = SeoSetting::first() ?? SeoSetting::create(SeoSetting::filterExistingColumns(SeoSetting::defaultAttributes()));
        $defaults = SeoSetting::defaultAttributes();

        $socialImg = $request->hasFile('social_image_file')
            ? PersistentUpload::storePublic($request->file('social_image_file'), 'uploads/seo_assets')
            : ($request->filled('social_image_url') ? $validated['social_image_url'] : ($seo->social_image_url ?: $defaults['social_image_url']));

        $existingFavicon = ($seo->favicon_url && !str_contains((string) $seo->favicon_url, 'unsplash'))
            ? $seo->favicon_url
            : $defaults['favicon_url'];

        $faviconImg = $request->hasFile('favicon_file')
            ? PersistentUpload::storePublic($request->file('favicon_file'), 'uploads/seo_assets')
            : ($request->filled('favicon_url') ? $validated['favicon_url'] : $existingFavicon);

        $payload = [
            'site_title'                    => $request->filled('site_title') ? $validated['site_title'] : ($seo->site_title ?: $defaults['site_title']),
            'site_tagline'                  => $request->exists('site_tagline') ? ($validated['site_tagline'] ?? '') : ($seo->site_tagline ?: $defaults['site_tagline']),
            'meta_description'              => $request->filled('meta_description') ? $validated['meta_description'] : ($seo->meta_description ?: $defaults['meta_description']),
            'default_keywords'              => $request->exists('default_keywords') ? ($validated['default_keywords'] ?? '') : ($seo->default_keywords ?: $defaults['default_keywords']),
            'social_image_url'              => $socialImg,
            'favicon_url'                   => $faviconImg,
            'meta_robots'                   => $request->input('meta_robots', $seo->meta_robots ?: 'Index, Follow'),
            'canonical_mode'                => $request->input('canonical_mode', $seo->canonical_mode ?: 'Auto Generated'),
            'robots_txt_content'            => $request->filled('robots_txt_content') ? $validated['robots_txt_content'] : ($seo->robots_txt_content ?: $defaults['robots_txt_content']),
            'course_title_template'         => $request->input('course_title_template') ?: ($seo->course_title_template ?: $defaults['course_title_template']),
            'course_description_template'   => $request->input('course_description_template') ?: ($seo->course_description_template ?: $defaults['course_description_template']),
            'course_url_template'           => $request->input('course_url_template') ?: ($seo->course_url_template ?: $defaults['course_url_template']),
            'course_focus_keywords'         => $request->input('course_focus_keywords') ?: ($seo->course_focus_keywords ?: $defaults['course_focus_keywords']),
            'service_title_template'        => $request->input('service_title_template') ?: ($seo->service_title_template ?: $defaults['service_title_template']),
            'service_description_template'  => $request->input('service_description_template') ?: ($seo->service_description_template ?: $defaults['service_description_template']),
            'service_url_template'          => $request->input('service_url_template') ?: ($seo->service_url_template ?: $defaults['service_url_template']),
            'service_focus_keywords'        => $request->input('service_focus_keywords') ?: ($seo->service_focus_keywords ?: $defaults['service_focus_keywords']),
            'product_title_template'        => $request->input('product_title_template') ?: ($seo->product_title_template ?: $defaults['product_title_template']),
            'product_description_template'  => $request->input('product_description_template') ?: ($seo->product_description_template ?: $defaults['product_description_template']),
            'product_url_template'          => $request->input('product_url_template') ?: ($seo->product_url_template ?: $defaults['product_url_template']),
            'product_focus_keywords'        => $request->input('product_focus_keywords') ?: ($seo->product_focus_keywords ?: $defaults['product_focus_keywords']),
            'business_title_template'       => $request->input('business_title_template') ?: ($seo->business_title_template ?: $defaults['business_title_template']),
            'business_description_template' => $request->input('business_description_template') ?: ($seo->business_description_template ?: $defaults['business_description_template']),
            'business_url_template'         => $request->input('business_url_template') ?: ($seo->business_url_template ?: $defaults['business_url_template']),
            'business_focus_keywords'       => $request->input('business_focus_keywords') ?: ($seo->business_focus_keywords ?: $defaults['business_focus_keywords']),
            'category_title_template'       => $request->input('category_title_template') ?: ($seo->category_title_template ?: $defaults['category_title_template']),
            'category_description_template' => $request->input('category_description_template') ?: ($seo->category_description_template ?: $defaults['category_description_template']),
            'category_url_template'         => $request->input('category_url_template') ?: ($seo->category_url_template ?: $defaults['category_url_template']),
            'category_focus_keywords'       => $request->input('category_focus_keywords') ?: ($seo->category_focus_keywords ?: $defaults['category_focus_keywords']),
            'blog_title_template'           => $request->input('blog_title_template') ?: ($seo->blog_title_template ?: $defaults['blog_title_template']),
            'blog_description_template'     => $request->input('blog_description_template') ?: ($seo->blog_description_template ?: $defaults['blog_description_template']),
            'blog_url_template'             => $request->input('blog_url_template') ?: ($seo->blog_url_template ?: $defaults['blog_url_template']),
            'blog_focus_keywords'           => $request->input('blog_focus_keywords') ?: ($seo->blog_focus_keywords ?: $defaults['blog_focus_keywords']),
            'schema_org_name'               => $request->input('schema_org_name') ?: ($seo->schema_org_name ?: $defaults['schema_org_name']),
            'schema_org_phone'              => $request->input('schema_org_phone') ?: ($seo->schema_org_phone ?: $defaults['schema_org_phone']),
            'schema_org_email'              => $request->input('schema_org_email') ?: ($seo->schema_org_email ?: $defaults['schema_org_email']),
            'schema_same_as'                => $request->exists('schema_same_as') ? ($validated['schema_same_as'] ?? '') : ($seo->schema_same_as ?: $defaults['schema_same_as']),
        ];

        if ($request->boolean('has_seo_toggles') || $request->hasAny(['site_title', 'enable_open_graph', 'enable_twitter_card', 'enable_breadcrumbs', 'enable_json_ld'])) {
            $payload['enable_open_graph'] = $request->boolean('enable_open_graph');
            $payload['enable_twitter_card'] = $request->boolean('enable_twitter_card');
            $payload['enable_breadcrumbs'] = $request->boolean('enable_breadcrumbs');
            $payload['enable_json_ld'] = $request->boolean('enable_json_ld');
        }

        $seo->update(SeoSetting::filterExistingColumns($payload));
        SeoSetting::clearCache();

        $activeTab = in_array($request->input('active_tab'), self::ALLOWED_TABS, true)
            ? $request->input('active_tab')
            : 'global';
        $activeSection = in_array($request->input('active_section'), ['courses', 'services', 'products', 'businesses', 'categories'], true)
            ? $request->input('active_section')
            : 'courses';

        return redirect()->route('admin.seo.index', ['tab' => $activeTab, 'section' => $activeSection])
            ->with('success', 'SEO settings and dynamic meta templates saved successfully!');
    }

    /**
     * Trigger XML Sitemap regeneration.
     */
    public function generateSitemap(Request $request): RedirectResponse
    {
        $seo = SeoSetting::first() ?? SeoSetting::create(SeoSetting::filterExistingColumns(SeoSetting::defaultAttributes()));
        $counts = $this->computeCatalogCounts();

        $seo->update(SeoSetting::filterExistingColumns([
            'sitemap_last_generated' => Carbon::now(),
            'indexed_pages_count'    => $counts['indexed'],
            'total_seo_pages_count'  => $counts['total'],
        ]));
        SeoSetting::clearCache();

        $tab = in_array($request->input('redirect_tab'), self::ALLOWED_TABS, true) ? $request->input('redirect_tab') : 'sitemap';

        return redirect()->route('admin.seo.index', ['tab' => $tab])
            ->with('success', 'Dynamic XML Sitemap refreshed with ' . number_format($counts['indexed']) . ' active Courses, Services, Products & Business pages!');
    }

    /**
     * Store a new 301/302 SEO redirect rule.
     */
    public function storeRedirect(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'source_path' => 'required|string|max:250',
            'target_url'  => 'required|string|max:500',
            'status_code' => 'required|in:301,302',
            'notes'       => 'nullable|string|max:250',
        ]);

        $source = SeoRedirect::normalizePath($validated['source_path']);
        $target = trim($validated['target_url']);
        if (!str_starts_with($target, 'http://') && !str_starts_with($target, 'https://')) {
            $target = SeoRedirect::normalizePath($target);
        }

        if ($source === $target) {
            return redirect()->route('admin.seo.index', ['tab' => 'redirects'])
                ->withErrors(['source_path' => 'Source path and target URL cannot be identical.']);
        }

        SeoRedirect::updateOrCreate(
            ['source_path' => $source],
            [
                'target_url'  => $target,
                'status_code' => (int) $validated['status_code'],
                'notes'       => $validated['notes'] ?? null,
                'is_active'   => true,
            ]
        );
        SeoRedirect::clearCache();

        return redirect()->route('admin.seo.index', ['tab' => 'redirects'])
            ->with('success', "Redirect {$source} -> {$target} ({$validated['status_code']}) activated.");
    }

    /**
     * Toggle a redirect rule active/paused.
     */
    public function toggleRedirect(int $id): RedirectResponse
    {
        $redirect = SeoRedirect::findOrFail($id);
        $redirect->is_active = !$redirect->is_active;
        $redirect->save();
        SeoRedirect::clearCache();

        return redirect()->route('admin.seo.index', ['tab' => 'redirects'])
            ->with('success', 'Redirect rule status updated.');
    }

    /**
     * Delete a redirect rule.
     */
    public function destroyRedirect(int $id): RedirectResponse
    {
        $redirect = SeoRedirect::findOrFail($id);
        $redirect->delete();
        SeoRedirect::clearCache();

        return redirect()->route('admin.seo.index', ['tab' => 'redirects'])
            ->with('success', 'Redirect rule deleted.');
    }

    /**
     * Export SEO coverage & templates report as CSV.
     */
    public function export(): StreamedResponse
    {
        $seo = SeoSetting::current();
        $counts = $this->computeCatalogCounts();

        $headers = [
            'Content-type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename=seo_audit_report_' . date('Y-m-d') . '.csv',
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($seo, $counts) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Section', 'Active Pages', 'Title Template', 'Description Template', 'URL Structure']);
            fputcsv($out, ['Courses', $counts['courses'], $seo->course_title_template, $seo->course_description_template, $seo->course_url_template]);
            fputcsv($out, ['Services', $counts['services'], $seo->service_title_template, $seo->service_description_template, $seo->service_url_template]);
            fputcsv($out, ['Products', $counts['products'], $seo->product_title_template, $seo->product_description_template, $seo->product_url_template]);
            fputcsv($out, ['Businesses', $counts['businesses'], $seo->business_title_template, $seo->business_description_template, $seo->business_url_template]);
            fputcsv($out, ['Categories', '-', $seo->category_title_template, $seo->category_description_template, $seo->category_url_template]);
            fputcsv($out, ['Blog Posts', $counts['posts'], $seo->blog_title_template, $seo->blog_description_template, $seo->blog_url_template]);
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function computeCatalogCounts(): array
    {
        $courses = 0;
        $services = 0;
        $products = 0;
        $businesses = 0;
        $posts = 0;

        try {
            if (Schema::hasTable('courses')) {
                $courses += Course::whereIn('status', ['approved', 'active', 'published'])->count();
            }
            if (Schema::hasTable('dc_elearn_course')) {
                $courses += ElearnCourse::count();
            }
            if (Schema::hasTable('services')) {
                $services = Service::whereIn('status', ['approved', 'active', 'published'])->count();
            }
            if (Schema::hasTable('products')) {
                $products = Product::whereIn('status', ['approved', 'active', 'published'])->count();
            }
            if (Schema::hasTable('business_listings')) {
                $businesses = BusinessListing::whereIn('status', ['approved', 'active', 'published'])->count();
            }
            if (Schema::hasTable('posts')) {
                $posts = Post::count();
            }
        } catch (\Throwable $e) {
        }

        $staticCount = 12;
        $indexed = $staticCount + $courses + $services + $products + $businesses + $posts;

        return [
            'courses'    => $courses,
            'services'   => $services,
            'products'   => $products,
            'businesses' => $businesses,
            'posts'      => $posts,
            'indexed'    => $indexed,
            'total'      => $indexed,
        ];
    }

    private function calculateSeoScore(SeoSetting $seo): int
    {
        $score = 40;
        if (!empty($seo->site_title) && strlen($seo->site_title) >= 20) $score += 8;
        if (!empty($seo->meta_description) && strlen($seo->meta_description) >= 50) $score += 8;
        if (!empty($seo->course_title_template) && !empty($seo->course_description_template)) $score += 7;
        if (!empty($seo->service_title_template) && !empty($seo->service_description_template)) $score += 7;
        if (!empty($seo->product_title_template) && !empty($seo->product_description_template)) $score += 7;
        if (!empty($seo->business_title_template) && !empty($seo->business_description_template)) $score += 7;
        if (!empty($seo->category_title_template) && !empty($seo->blog_title_template)) $score += 6;
        if ($seo->enable_open_graph) $score += 4;
        if ($seo->enable_twitter_card) $score += 3;
        if ($seo->enable_json_ld) $score += 3;

        return min(100, $score);
    }

    private function loadLiveSampleData(array $counts): array
    {
        $sampleCourse = [
            'name'      => 'Full Stack Web Development',
            'institute' => 'VCEC Academy',
            'category'  => 'Web Development',
            'duration'  => '3 Months',
            'price'     => '₹2,999',
        ];
        $sampleService = [
            'name'     => 'Institute Website Design & Setup',
            'seller'   => 'Digital Craft Studio',
            'category' => 'Web Development',
            'days'     => '7',
            'price'    => '₹4,999',
            'city'     => 'Ahmedabad',
        ];
        $sampleProduct = [
            'name'     => 'Complete Mathematics Hand-Written Notes',
            'brand'    => 'EdTech Publishers',
            'category' => 'Study Notes & PDFs',
            'type'     => 'Digital',
            'price'    => '₹499',
        ];
        $sampleBusiness = [
            'name'     => 'VCEC - Vinayak Computer Education Center',
            'category' => 'Coaching Institute',
            'city'     => 'Ahmedabad',
            'state'    => 'Gujarat',
        ];
        $sampleCategory = [
            'name'    => 'Digital Marketing',
            'section' => 'Courses',
            'city'    => 'India',
            'count'   => (string) max(25, $counts['courses']),
        ];
        $sampleBlog = [
            'title'    => 'Top 10 AI Tools for Students in 2026',
            'category' => 'AI & Technology',
            'author'   => 'Digital Class Editorial',
            'year'     => date('Y'),
        ];

        try {
            if (Schema::hasTable('courses')) {
                $c = Course::with('seller.businessDetail')->whereIn('status', ['approved', 'active'])->latest()->first();
                if ($c) {
                    $sampleCourse = [
                        'name'      => $c->title,
                        'institute' => $c->seller?->businessDetail?->business_name ?: 'Digital Class',
                        'category'  => $c->category ?: 'Online Courses',
                        'duration'  => $c->access_type ?: 'Lifetime Access',
                        'price'     => $c->is_free ? 'Free' : '₹' . number_format((float) ($c->discount_price > 0 ? $c->discount_price : $c->price)),
                    ];
                }
            }
            if (Schema::hasTable('services')) {
                $s = Service::with('seller.businessDetail')->whereIn('status', ['approved', 'active'])->latest()->first();
                if ($s) {
                    $sampleService = [
                        'name'     => $s->title,
                        'seller'   => $s->seller?->businessDetail?->business_name ?: 'Verified Provider',
                        'category' => $s->category ?: 'Services',
                        'days'     => (string) ($s->delivery_days ?: 7),
                        'price'    => '₹' . number_format((float) $s->price),
                        'city'     => $s->seller?->businessDetail?->city ?: 'India',
                    ];
                }
            }
            if (Schema::hasTable('products')) {
                $p = Product::with('seller.businessDetail')->whereIn('status', ['approved', 'active'])->latest()->first();
                if ($p) {
                    $sampleProduct = [
                        'name'     => $p->title,
                        'brand'    => $p->seller?->businessDetail?->business_name ?: 'Digital Class',
                        'category' => $p->category ?: 'Educational Products',
                        'type'     => $p->product_type ?: 'Physical',
                        'price'    => '₹' . number_format((float) $p->price),
                    ];
                }
            }
            if (Schema::hasTable('business_listings')) {
                $b = BusinessListing::whereIn('status', ['approved', 'active'])->latest()->first();
                if ($b) {
                    $sampleBusiness = [
                        'name'     => $b->business_name,
                        'category' => $b->category ?: 'Coaching Institute',
                        'city'     => $b->city ?: 'Ahmedabad',
                        'state'    => $b->state ?: 'Gujarat',
                    ];
                }
            }
            if (Schema::hasTable('posts')) {
                $post = Post::where('status', 'Published')->latest()->first();
                if ($post) {
                    $sampleBlog = [
                        'title'    => $post->title,
                        'category' => $post->category ?: 'Education',
                        'author'   => $post->author_name ?: 'Digital Class Editorial',
                        'year'     => $post->published_at ? date('Y', strtotime((string) $post->published_at)) : date('Y'),
                    ];
                }
            }
        } catch (\Throwable $e) {
        }

        return [
            'courses'    => $sampleCourse,
            'services'   => $sampleService,
            'products'   => $sampleProduct,
            'businesses' => $sampleBusiness,
            'categories' => $sampleCategory,
            'blog'       => $sampleBlog,
        ];
    }
}
