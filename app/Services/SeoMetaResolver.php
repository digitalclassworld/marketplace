<?php

namespace App\Services;

use App\Models\SeoSetting;
use Illuminate\Support\Str;

class SeoMetaResolver
{
    public static function globalDefaults(): array
    {
        $seo = SeoSetting::current();

        $sameAs = array_values(array_filter(array_map('trim', preg_split('/\r?\n|,/', (string) ($seo->schema_same_as ?? '')) ?: [])));

        return [
            'site_title'          => $seo->site_title ?: "Digital Class — India's #1 Educational Marketplace, Courses, Coaching Institutes & Services",
            'site_tagline'        => $seo->site_tagline ?: 'Learn. Teach. Buy. Hire. All in One Educational Marketplace.',
            'meta_description'    => Str::limit(strip_tags((string) $seo->meta_description), 160),
            'default_keywords'    => (string) $seo->default_keywords,
            'social_image_url'    => $seo->social_image_url ?: asset('images/digital-class-banner.jpg'),
            'favicon_url'         => (!empty($seo->favicon_url) && !str_contains((string) $seo->favicon_url, 'unsplash')) ? $seo->favicon_url : asset('images/favicon.png'),
            'meta_robots'         => $seo->meta_robots ?: 'Index, Follow',
            'canonical_mode'      => $seo->canonical_mode ?: 'Auto Generated',
            'enable_open_graph'   => (bool) $seo->enable_open_graph,
            'enable_twitter_card' => (bool) $seo->enable_twitter_card,
            'enable_breadcrumbs'  => (bool) $seo->enable_breadcrumbs,
            'enable_json_ld'      => (bool) $seo->enable_json_ld,
            'schema_org_name'     => $seo->schema_org_name ?: 'Digital Class',
            'schema_org_phone'    => $seo->schema_org_phone ?: '+919173860404',
            'schema_org_email'    => $seo->schema_org_email ?: 'support@digitalclassworldin.com',
            'schema_same_as'      => $sameAs !== [] ? $sameAs : [
                'https://www.facebook.com/digitalclassworld',
                'https://www.instagram.com/digitalclassworld',
                'https://www.linkedin.com/company/digitalclassworld',
                'https://twitter.com/digitalclassw',
            ],
        ];
    }

    /**
     * Resolve dynamic SEO tags for a Course or E-Learning course page.
     */
    public static function forCourse(object $course): array
    {
        $seo = SeoSetting::current();

        $title = $course->title ?? $course->course_name ?? 'Online Course';
        $institute = $course->instructor_name
            ?? ($course->seller?->businessDetail?->business_name ?? ($course->seller?->user?->name ?? 'Digital Class'));
        $category = $course->category ?? 'Online Courses';
        $subCategory = $course->sub_category ?? $course->level ?? '';
        $rawDuration = method_exists($course, 'getRawOriginal') ? ($course->getRawOriginal('duration') ?? null) : null;
        $duration = !empty($rawDuration)
            ? (string) $rawDuration
            : (!empty($course->access_type) ? (string) $course->access_type : (!empty($course->duration) ? (string) $course->duration : 'Self-Paced'));
        $effectivePrice = ($course->is_free ?? false)
            ? 'Free'
            : ((isset($course->discount_price) && (float) $course->discount_price > 0)
                ? '₹' . number_format((float) $course->discount_price)
                : ((isset($course->price) && (float) $course->price > 0) ? '₹' . number_format((float) $course->price) : 'Free'));
        $slug = $course->slug ?? Str::slug($title);

        $vars = [
            '{course_name}'       => $title,
            '{institute_name}'    => $institute,
            '{category_name}'     => $category,
            '{sub_category_name}' => $subCategory ?: $category,
            '{duration}'          => $duration,
            '{price}'             => $effectivePrice,
            '{course_slug}'       => $slug,
            '{site_title}'        => $seo->site_title ?: 'Digital Class',
        ];

        $metaTitle = self::renderTemplate((string) $seo->course_title_template, $vars, $title . ' | Digital Class');
        $customDesc = !empty($course->meta_description) ? strip_tags((string) $course->meta_description) : null;
        $metaDesc = $customDesc
            ? Str::limit($customDesc, 160)
            : Str::limit(self::renderTemplate((string) $seo->course_description_template, $vars, $course->short_description ?? ''), 160);
        $customKeywords = !empty($course->meta_keywords) ? (string) $course->meta_keywords : null;
        $metaKeywords = $customKeywords
            ?: self::renderTemplate((string) $seo->course_focus_keywords, $vars, "{$title}, {$category}, Digital Class");

        $canonical = self::buildCanonical((string) $seo->course_url_template, $vars, $seo->canonical_mode);
        $image = !empty($course->thumbnail) ? (string) $course->thumbnail : (string) $seo->social_image_url;

        return [
            'title'          => $metaTitle,
            'description'    => $metaDesc,
            'keywords'       => $metaKeywords,
            'canonical'      => $canonical,
            'og_title'       => $metaTitle,
            'og_description' => $metaDesc,
            'og_image'       => $image,
            'og_type'        => 'article',
            'enable_og'      => (bool) $seo->enable_open_graph,
            'enable_twitter' => (bool) $seo->enable_twitter_card,
            'enable_json_ld' => (bool) $seo->enable_json_ld,
        ];
    }

    /**
     * Resolve dynamic SEO tags for a Service detail page.
     */
    public static function forService(object $service, array $serviceData = []): array
    {
        $seo = SeoSetting::current();

        $name = $serviceData['title'] ?? $service->title ?? 'Professional Service';
        $sellerName = $serviceData['provider']['name']
            ?? ($service->seller?->businessDetail?->business_name ?? ($service->seller?->user?->name ?? 'Verified Expert'));
        $category = $serviceData['category'] ?? $service->category ?? 'Business Services';
        $days = (string) ($service->delivery_days ?? 7);
        $price = '₹' . number_format((float) ($service->price ?? 0));
        $city = $service->seller?->businessDetail?->city ?? ($service->seller?->user?->city ?? 'India');
        $slug = $service->slug ?? Str::slug($name);

        $vars = [
            '{service_name}'  => $name,
            '{seller_name}'   => $sellerName,
            '{category_name}' => $category,
            '{delivery_days}' => $days,
            '{price}'         => $price,
            '{city}'          => $city ?: 'India',
            '{service_slug}'  => $slug,
            '{site_title}'    => $seo->site_title ?: 'Digital Class',
        ];

        $metaTitle = self::renderTemplate((string) $seo->service_title_template, $vars, $name . ' Services | Digital Class');
        $fallbackDesc = strip_tags((string) ($service->short_description ?: $service->description ?: ''));
        $metaDesc = Str::limit(self::renderTemplate((string) $seo->service_description_template, $vars, $fallbackDesc), 160);
        $metaKeywords = self::renderTemplate((string) $seo->service_focus_keywords, $vars, "{$name}, {$category}, {$sellerName}, Digital Class");

        $canonical = self::buildCanonical((string) $seo->service_url_template, $vars, $seo->canonical_mode);
        $image = !empty($serviceData['gallery'][0])
            ? (string) $serviceData['gallery'][0]
            : (!empty($service->thumbnail) ? (string) $service->thumbnail : (string) $seo->social_image_url);

        return [
            'title'          => $metaTitle,
            'description'    => $metaDesc,
            'keywords'       => $metaKeywords,
            'canonical'      => $canonical,
            'og_title'       => $metaTitle,
            'og_description' => $metaDesc,
            'og_image'       => $image,
            'og_type'        => 'website',
            'enable_og'      => (bool) $seo->enable_open_graph,
            'enable_twitter' => (bool) $seo->enable_twitter_card,
            'enable_json_ld' => (bool) $seo->enable_json_ld,
        ];
    }

    /**
     * Resolve dynamic SEO tags for a Product detail page.
     */
    public static function forProduct(object $product, array $productData = []): array
    {
        $seo = SeoSetting::current();

        $name = $product->title ?? 'Educational Product';
        $brand = $productData['brand']
            ?? ($product->seller?->businessDetail?->business_name ?? ($product->seller?->user?->name ?? 'Digital Class'));
        $sellerName = $product->seller_name ?? $brand;
        $category = $product->category ?? 'Educational Products';
        $price = '₹' . number_format((float) ($product->price ?? 0));
        $type = $product->product_type ?: 'Physical Product';
        $slug = $product->slug ?? Str::slug($name);

        $vars = [
            '{product_name}'  => $name,
            '{brand_name}'    => $brand,
            '{seller_name}'   => $sellerName,
            '{category_name}' => $category,
            '{price}'         => $price,
            '{product_type}'  => $type,
            '{product_slug}'  => $slug,
            '{site_title}'    => $seo->site_title ?: 'Digital Class',
        ];

        $metaTitle = self::renderTemplate((string) $seo->product_title_template, $vars, $name . ' | Buy Online | Digital Class');
        $fallbackDesc = strip_tags((string) ($product->description ?? ''));
        $metaDesc = Str::limit(self::renderTemplate((string) $seo->product_description_template, $vars, $fallbackDesc), 160);
        $metaKeywords = self::renderTemplate((string) $seo->product_focus_keywords, $vars, "{$name}, {$brand}, {$category}, Digital Class");

        $canonical = self::buildCanonical((string) $seo->product_url_template, $vars, $seo->canonical_mode);
        $image = !empty($product->display_thumbnail)
            ? (string) $product->display_thumbnail
            : (!empty($product->thumbnail) ? (string) $product->thumbnail : (string) $seo->social_image_url);

        return [
            'title'          => $metaTitle,
            'description'    => $metaDesc,
            'keywords'       => $metaKeywords,
            'canonical'      => $canonical,
            'og_title'       => $metaTitle,
            'og_description' => $metaDesc,
            'og_image'       => $image,
            'og_type'        => 'product',
            'enable_og'      => (bool) $seo->enable_open_graph,
            'enable_twitter' => (bool) $seo->enable_twitter_card,
            'enable_json_ld' => (bool) $seo->enable_json_ld,
        ];
    }

    /**
     * Resolve dynamic SEO tags for a Business Listing profile page.
     */
    public static function forBusiness(object $business): array
    {
        $seo = SeoSetting::current();

        $name = $business->business_name ?? 'Verified Institute';
        $category = $business->category ?? 'Coaching Institute';
        $city = $business->city ?: 'India';
        $state = $business->state ?: 'India';
        $slug = $business->clean_slug ?? ($business->slug ?: Str::slug($name));
        $categorySlug = $business->category_slug ?? 'coaching';

        $vars = [
            '{business_name}' => $name,
            '{category_name}' => $category,
            '{category_slug}' => $categorySlug,
            '{city}'          => $city,
            '{state}'         => $state,
            '{business_slug}' => $slug,
            '{site_title}'    => $seo->site_title ?: 'Digital Class',
        ];

        $metaTitle = self::renderTemplate((string) $seo->business_title_template, $vars, "{$name} in {$city} | Digital Class");
        $fallbackDesc = strip_tags((string) ($business->description ?? ''));
        $metaDesc = Str::limit(self::renderTemplate((string) $seo->business_description_template, $vars, $fallbackDesc), 160);
        $metaKeywords = self::renderTemplate((string) $seo->business_focus_keywords, $vars, "{$name}, {$category}, {$city}, Digital Class");

        $canonical = self::buildCanonical((string) $seo->business_url_template, $vars, $seo->canonical_mode);
        $image = !empty($business->cover_image)
            ? (string) $business->cover_image
            : (!empty($business->logo) ? (string) $business->logo : (string) $seo->social_image_url);

        return [
            'title'          => $metaTitle,
            'description'    => $metaDesc,
            'keywords'       => $metaKeywords,
            'canonical'      => $canonical,
            'og_title'       => $metaTitle,
            'og_description' => $metaDesc,
            'og_image'       => $image,
            'og_type'        => 'website',
            'enable_og'      => (bool) $seo->enable_open_graph,
            'enable_twitter' => (bool) $seo->enable_twitter_card,
            'enable_json_ld' => (bool) $seo->enable_json_ld,
        ];
    }

    /**
     * Resolve dynamic SEO tags for a Category / Filtered directory page.
     */
    public static function forCategory(string $sectionName, string $sectionSlug, string $categoryName, array $extra = []): array
    {
        $seo = SeoSetting::current();

        $city = !empty($extra['city']) && !in_array(strtolower((string) $extra['city']), ['all locations', 'all'], true)
            ? (string) $extra['city']
            : 'India';
        $totalCount = (string) ($extra['total_count'] ?? '500');
        $categorySlug = Str::slug($categoryName);

        $vars = [
            '{category_name}' => $categoryName,
            '{section_name}'  => $sectionName,
            '{section_slug}'  => $sectionSlug,
            '{category_slug}' => $categorySlug,
            '{city}'          => $city,
            '{total_count}'   => $totalCount,
            '{site_title}'    => $seo->site_title ?: 'Digital Class',
        ];

        $metaTitle = self::renderTemplate((string) $seo->category_title_template, $vars, "Best {$categoryName} {$sectionName} | Digital Class");
        $metaDesc = Str::limit(self::renderTemplate((string) $seo->category_description_template, $vars, ''), 160);
        $metaKeywords = self::renderTemplate((string) $seo->category_focus_keywords, $vars, "{$categoryName}, {$sectionName}, Digital Class");

        $canonical = self::buildCanonical((string) $seo->category_url_template, $vars, $seo->canonical_mode);

        return [
            'title'          => $metaTitle,
            'description'    => $metaDesc,
            'keywords'       => $metaKeywords,
            'canonical'      => $canonical,
            'og_title'       => $metaTitle,
            'og_description' => $metaDesc,
            'og_image'       => (string) ($seo->social_image_url ?: asset('images/digital-class-banner.jpg')),
            'og_type'        => 'website',
            'enable_og'      => (bool) $seo->enable_open_graph,
            'enable_twitter' => (bool) $seo->enable_twitter_card,
            'enable_json_ld' => (bool) $seo->enable_json_ld,
        ];
    }

    /**
     * Resolve dynamic SEO tags for a Blog article page.
     */
    public static function forBlogPost(object $post): array
    {
        $seo = SeoSetting::current();

        $title = $post->meta_title ?: ($post->title ?? 'Knowledge Hub Article');
        $category = $post->category ?: 'Education';
        $author = $post->author_name ?: 'Digital Class Editorial';
        $year = !empty($post->published_at) ? date('Y', strtotime((string) $post->published_at)) : date('Y');
        $slug = $post->slug ?? Str::slug((string) ($post->title ?? 'article'));

        $vars = [
            '{post_title}'     => $title,
            '{category_name}'  => $category,
            '{author_name}'    => $author,
            '{published_year}' => $year,
            '{post_slug}'      => $slug,
            '{site_title}'     => $seo->site_title ?: 'Digital Class',
        ];

        $metaTitle = !empty($post->meta_title)
            ? (string) $post->meta_title
            : self::renderTemplate((string) $seo->blog_title_template, $vars, $title . ' - Digital Class');
        $customDesc = !empty($post->meta_description) ? strip_tags((string) $post->meta_description) : null;
        $metaDesc = $customDesc
            ? Str::limit($customDesc, 160)
            : Str::limit(self::renderTemplate((string) $seo->blog_description_template, $vars, strip_tags((string) ($post->excerpt ?: ($post->content ?? '')))), 160);
        $metaKeywords = !empty($post->meta_keywords)
            ? (string) $post->meta_keywords
            : self::renderTemplate((string) $seo->blog_focus_keywords, $vars, "{$title}, {$category}, Digital Class");

        $canonical = self::buildCanonical((string) $seo->blog_url_template, $vars, $seo->canonical_mode);
        $image = !empty($post->featured_image) ? (string) $post->featured_image : (string) ($seo->social_image_url ?: asset('images/digital-class-banner.jpg'));

        return [
            'title'          => $metaTitle,
            'description'    => $metaDesc,
            'keywords'       => $metaKeywords,
            'canonical'      => $canonical,
            'og_title'       => $metaTitle,
            'og_description' => $metaDesc,
            'og_image'       => $image,
            'og_type'        => 'article',
            'enable_og'      => (bool) $seo->enable_open_graph,
            'enable_twitter' => (bool) $seo->enable_twitter_card,
            'enable_json_ld' => (bool) $seo->enable_json_ld,
        ];
    }

    /**
     * Replace template placeholders cleanly and collapse extra punctuation/whitespace.
     */
    public static function renderTemplate(string $template, array $vars, string $fallback = ''): string
    {
        $source = trim($template) !== '' ? $template : $fallback;
        if ($source === '') {
            return '';
        }

        $rendered = strtr($source, $vars);
        $rendered = preg_replace('/\{[a-z0-9_]+\}/i', '', $rendered) ?? $rendered;
        $rendered = preg_replace('/\s*\|\s*(\|\s*)+/', ' | ', $rendered) ?? $rendered;
        $rendered = preg_replace('/\s*,\s*(,\s*)+/', ', ', $rendered) ?? $rendered;
        $rendered = preg_replace('/\s{2,}/', ' ', $rendered) ?? $rendered;
        $rendered = trim($rendered, " \t\n\r\0\x0B|,-");

        return $rendered !== '' ? $rendered : $fallback;
    }

    /**
     * Resolve a URL pattern into a full canonical URL when Auto Generated mode is active.
     */
    public static function buildCanonical(string $urlTemplate, array $vars, ?string $canonicalMode = 'Auto Generated'): string
    {
        if ($canonicalMode === 'Self Referencing' || trim($urlTemplate) === '') {
            return url()->current();
        }

        $path = self::renderTemplate($urlTemplate, $vars, '');
        if ($path === '') {
            return url()->current();
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return url('/' . ltrim($path, '/'));
    }
}
