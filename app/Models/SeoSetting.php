<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SeoSetting extends Model
{
    use HasFactory;

    public const CACHE_KEY = 'seo_settings.current.v1';

    protected $table = 'seo_settings';

    protected $fillable = [
        'site_title',
        'site_tagline',
        'meta_description',
        'default_keywords',
        'social_image_url',
        'favicon_url',
        'meta_robots',
        'canonical_mode',
        'enable_open_graph',
        'enable_twitter_card',
        'enable_breadcrumbs',
        'enable_json_ld',
        'course_title_template',
        'course_description_template',
        'course_url_template',
        'course_focus_keywords',
        'service_title_template',
        'service_description_template',
        'service_url_template',
        'service_focus_keywords',
        'product_title_template',
        'product_description_template',
        'product_url_template',
        'product_focus_keywords',
        'business_title_template',
        'business_description_template',
        'business_url_template',
        'business_focus_keywords',
        'category_title_template',
        'category_description_template',
        'category_url_template',
        'category_focus_keywords',
        'blog_title_template',
        'blog_description_template',
        'blog_url_template',
        'blog_focus_keywords',
        'schema_org_name',
        'schema_org_phone',
        'schema_org_email',
        'schema_same_as',
        'indexed_pages_count',
        'total_seo_pages_count',
        'seo_score',
        'organic_traffic',
        'sitemap_last_generated',
        'robots_txt_content',
    ];

    protected $casts = [
        'enable_open_graph'      => 'boolean',
        'enable_twitter_card'    => 'boolean',
        'enable_breadcrumbs'     => 'boolean',
        'enable_json_ld'         => 'boolean',
        'sitemap_last_generated' => 'datetime',
        'indexed_pages_count'    => 'integer',
        'total_seo_pages_count'  => 'integer',
        'seo_score'              => 'integer',
    ];

    /**
     * Canonical default values for global SEO and all page template sections.
     */
    public static function defaultAttributes(): array
    {
        return [
            'site_title'                    => 'Digital Class - Courses, Services, Products & Business Listings',
            'site_tagline'                  => 'Learn. Teach. Buy. Hire. All in One Educational Marketplace.',
            'meta_description'              => 'Digital Class is an online marketplace for courses, services, products and business listings. Discover, learn, buy and grow with trusted educators and businesses across India.',
            'default_keywords'              => 'online courses, professional services, educational products, business listings, skill development, digital marketplace',
            'social_image_url'              => 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&w=1200&q=80',
            'favicon_url'                   => '/images/favicon.png',
            'meta_robots'                   => 'Index, Follow',
            'canonical_mode'                => 'Auto Generated',
            'enable_open_graph'             => true,
            'enable_twitter_card'           => true,
            'enable_breadcrumbs'            => true,
            'enable_json_ld'                => true,
            'course_title_template'         => '{course_name} Online Course | {institute_name} | Digital Class',
            'course_description_template'   => 'Learn {course_name} online from {institute_name}. Course duration: {duration}. Fees: {price}. Enroll now on Digital Class.',
            'course_url_template'           => '/course/{course_slug}',
            'course_focus_keywords'         => '{course_name}, online course, {category_name}, {sub_category_name}',
            'service_title_template'        => '{service_name} Services | {seller_name} | Digital Class',
            'service_description_template'  => 'Hire verified {seller_name} for {service_name} in {category_name}. Delivery in {delivery_days} days starting at {price} on Digital Class.',
            'service_url_template'          => '/service/{service_slug}',
            'service_focus_keywords'        => '{service_name}, {category_name}, {seller_name}, professional services India, Digital Class',
            'product_title_template'        => '{product_name} | {brand_name} | Buy Online | Digital Class',
            'product_description_template'  => 'Buy {product_name} ({product_type}) by {brand_name} at {price} on Digital Class. {category_name} with verified seller assurance & GST invoice.',
            'product_url_template'          => '/product/{product_slug}',
            'product_focus_keywords'        => '{product_name}, {brand_name}, {category_name}, buy online India, Digital Class',
            'business_title_template'       => '{business_name} in {city} - {category_name}, Courses & Reviews | Digital Class',
            'business_description_template' => '{business_name} is a verified {category_name} in {city}, {state}. Explore courses, fees, reviews & direct contact on Digital Class.',
            'business_url_template'         => '/business-listing/{category_slug}/{business_slug}',
            'business_focus_keywords'       => '{business_name}, {category_name}, {business_name} {city}, institutes in {city}, Digital Class',
            'category_title_template'       => 'Best {category_name} {section_name} in {city} | Digital Class',
            'category_description_template' => 'Explore top {total_count}+ {category_name} {section_name} in {city}. Compare pricing, ratings & verified providers on Digital Class.',
            'category_url_template'         => '/{section_slug}?category={category_slug}',
            'category_focus_keywords'       => '{category_name}, {section_name}, best {category_name} {city}, Digital Class',
            'blog_title_template'           => '{post_title} | {category_name} Guide ({published_year}) | Digital Class',
            'blog_description_template'     => 'Read {post_title} under {category_name} by {author_name}. Expert insights and learning resources on Digital Class.',
            'blog_url_template'             => '/blog/{post_slug}',
            'blog_focus_keywords'           => '{post_title}, {category_name}, education blog, Digital Class',
            'schema_org_name'               => 'Digital Class',
            'schema_org_phone'              => '+919173860404',
            'schema_org_email'              => 'support@digitalclassworldin.com',
            'schema_same_as'                => "https://www.facebook.com/digitalclassworld\nhttps://www.instagram.com/digitalclassworld\nhttps://www.linkedin.com/company/digitalclassworld",
            'indexed_pages_count'           => 0,
            'total_seo_pages_count'         => 0,
            'seo_score'                     => 92,
            'organic_traffic'               => '3.2M',
            'sitemap_last_generated'        => now(),
            'robots_txt_content'            => "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /seller/dashboard\nDisallow: /checkout/\nSitemap: https://web.digitalclassworld.in/sitemap.xml",
        ];
    }

    /**
     * Filter attributes to columns that actually exist in seo_settings.
     */
    public static function filterExistingColumns(array $attributes): array
    {
        if (!Schema::hasTable('seo_settings')) {
            return [];
        }

        $columns = array_flip(Schema::getColumnListing('seo_settings'));

        return array_intersect_key($attributes, $columns);
    }

    /**
     * Fetch current SEO settings with non-null defaults merged for empty template fields.
     */
    public static function current(): self
    {
        $defaults = self::defaultAttributes();

        try {
            if (!Schema::hasTable('seo_settings')) {
                return new self($defaults);
            }

            $record = Cache::remember(self::CACHE_KEY, now()->addMinutes(10), function () use ($defaults) {
                $row = self::first();
                if (!$row) {
                    $row = self::create(self::filterExistingColumns($defaults));
                }

                return $row;
            });

            foreach ($defaults as $key => $value) {
                $current = $record->getAttribute($key);
                if ($current === null || $current === '') {
                    $record->setAttribute($key, $value);
                }
            }

            if (str_contains((string) $record->getAttribute('favicon_url'), 'unsplash.com')) {
                $record->setAttribute('favicon_url', $defaults['favicon_url']);
            }

            return $record;
        } catch (\Throwable $e) {
            return new self($defaults);
        }
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}

