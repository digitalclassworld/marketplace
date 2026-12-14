<?php

namespace Tests\Feature;

use App\Models\BusinessListing;
use App\Models\Course;
use App\Models\Product;
use App\Models\Seller;
use App\Models\SellerBusinessDetail;
use App\Models\SeoSetting;
use App\Models\Service;
use App\Models\User;
use App\Services\SellerIdService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeoTemplateTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        return User::create([
            'name'              => 'Super Admin SEO',
            'email'             => 'seo.admin@digitalclass.test',
            'password'          => Hash::make('AdminPass123!'),
            'role'              => 'admin',
            'email_verified_at' => now(),
        ]);
    }

    private function createApprovedSeller(string $businessName = 'Apex Digital Studio', string $city = 'Ahmedabad'): array
    {
        $user = User::create([
            'name'     => 'Seller Owner',
            'email'    => 'seller.' . uniqid() . '@digitalclass.test',
            'phone'    => '9876543210',
            'password' => Hash::make('Secret123!'),
            'role'     => 'seller',
            'city'     => $city,
        ]);

        $seller = Seller::create([
            'user_id'             => $user->id,
            'seller_code'         => SellerIdService::generateTempCode(),
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
        ]);

        SellerBusinessDetail::create([
            'seller_id'     => $seller->id,
            'business_name' => $businessName,
            'city'          => $city,
            'state'         => 'Gujarat',
        ]);

        return [$user, $seller->fresh('businessDetail')];
    }

    public function test_admin_seo_studio_displays_and_saves_all_section_templates(): void
    {
        $admin = $this->createSuperAdmin();

        $index = $this->actingAs($admin)->get('/admin/seo');
        $index->assertOk()
            ->assertSee('Course Page Template')
            ->assertSee('Service Page Template')
            ->assertSee('Product Page Template')
            ->assertSee('Business Listing Template')
            ->assertSee('Category Directory Template');

        $save = $this->actingAs($admin)->post('/admin/seo', [
            'active_section'                => 'services',
            'site_title'                    => 'Digital Class Global Title',
            'site_tagline'                  => 'Verified Marketplace',
            'meta_description'              => 'Global marketplace description updated by super admin.',
            'default_keywords'              => 'digital class, courses, services, products',
            'course_title_template'         => '{course_name} by {institute_name} ({price}) | {site_title}',
            'course_description_template'   => 'Study {course_name} in {category_name} from {institute_name} at {price}.',
            'course_url_template'           => '/course/{course_slug}',
            'course_focus_keywords'         => '{course_name}, {category_name}, {institute_name}',
            'service_title_template'        => 'Hire {service_name} by {seller_name} in {city} | Digital Class',
            'service_description_template'  => 'Book {service_name} ({category_name}) delivered in {delivery_days} days starting at {price}.',
            'service_url_template'          => '/service/{service_slug}',
            'service_focus_keywords'        => '{service_name}, {seller_name}, {city}',
            'product_title_template'        => 'Buy {product_name} ({product_type}) at {price} | {brand_name}',
            'product_description_template'  => 'Shop {product_name} in {category_name} from {brand_name} for {price}.',
            'product_url_template'          => '/product/{product_slug}',
            'product_focus_keywords'        => '{product_name}, {brand_name}, {category_name}',
            'business_title_template'       => '{business_name} - {category_name} in {city}, {state}',
            'business_description_template' => 'Explore {business_name} in {city}, {state} under {category_name}.',
            'business_url_template'         => '/business-listing/{category_slug}/{business_slug}',
            'business_focus_keywords'       => '{business_name}, {city}, {state}',
            'category_title_template'       => 'Top {category_name} {section_name} | {city} | Digital Class',
            'category_description_template' => 'Compare {total_count}+ {category_name} {section_name} in {city}.',
            'category_url_template'         => '/{section_slug}?category={category_slug}',
            'category_focus_keywords'       => '{category_name}, {section_name}',
            'enable_open_graph'             => '1',
            'enable_twitter_card'           => '1',
            'enable_breadcrumbs'            => '1',
            'enable_json_ld'                => '1',
        ]);

        $save->assertRedirect('/admin/seo?section=services');

        $this->assertDatabaseHas('seo_settings', [
            'service_title_template'  => 'Hire {service_name} by {seller_name} in {city} | Digital Class',
            'product_title_template'  => 'Buy {product_name} ({product_type}) at {price} | {brand_name}',
            'business_title_template' => '{business_name} - {category_name} in {city}, {state}',
            'category_title_template' => 'Top {category_name} {section_name} | {city} | Digital Class',
        ]);
    }

    public function test_saved_seo_templates_generate_real_time_meta_tags_across_all_marketplace_pages(): void
    {
        $admin = $this->createSuperAdmin();
        [$user, $seller] = $this->createApprovedSeller('VCEC Coaching Hub', 'Surat');

        $course = Course::create([
            'seller_id'      => $seller->id,
            'title'          => 'Mastering Laravel Architecture',
            'slug'           => 'mastering-laravel-architecture',
            'category'       => 'Web Development',
            'language'       => 'English',
            'level'          => 'Intermediate',
            'price'          => 3999,
            'discount_price' => 2499,
            'access_type'    => '6 Months',
            'status'         => 'approved',
            'approved_at'    => now(),
        ]);

        $service = Service::create([
            'seller_id'     => $seller->id,
            'title'         => 'Custom LMS Development',
            'slug'          => 'custom-lms-development',
            'category'      => 'Software Engineering',
            'delivery_days' => 10,
            'price'         => 14999,
            'status'        => 'approved',
            'approved_at'   => now(),
        ]);

        $product = Product::create([
            'seller_id'      => $seller->id,
            'title'          => 'Physics Formula Handbook',
            'slug'           => 'physics-formula-handbook',
            'category'       => 'Study Notes',
            'product_type'   => 'Physical',
            'mrp'            => 799,
            'price'          => 499,
            'stock_quantity' => 40,
            'status'         => 'approved',
            'approved_at'    => now(),
        ]);

        $listing = BusinessListing::create([
            'seller_id'     => $seller->id,
            'business_name' => 'VCEC Coaching Hub',
            'slug'          => 'vcec-coaching-hub',
            'category'      => 'Coaching Institute',
            'city'          => 'Surat',
            'state'         => 'Gujarat',
            'status'        => 'approved',
            'approved_at'   => now(),
        ]);

        $this->actingAs($admin)->post('/admin/seo', [
            'site_title'                    => 'Digital Class Live',
            'meta_description'              => 'Live global meta description.',
            'default_keywords'              => 'live, seo, tags',
            'course_title_template'         => 'LIVE COURSE: {course_name} @ {institute_name} ({price})',
            'course_description_template'   => 'Enroll in {course_name} for {duration} at {price}.',
            'course_focus_keywords'         => '{course_name}, {category_name}',
            'service_title_template'        => 'LIVE SERVICE: {service_name} by {seller_name} ({city})',
            'service_description_template'  => 'Book {service_name} delivered in {delivery_days} days at {price}.',
            'service_focus_keywords'        => '{service_name}, {seller_name}, {city}',
            'product_title_template'        => 'LIVE PRODUCT: {product_name} [{product_type}] - {price}',
            'product_description_template'  => 'Order {product_name} by {brand_name} in {category_name} at {price}.',
            'product_focus_keywords'        => '{product_name}, {brand_name}, {category_name}',
            'business_title_template'       => 'LIVE BIZ: {business_name} in {city}, {state}',
            'business_description_template' => 'Profile for {business_name} ({category_name}) in {city}, {state}.',
            'business_focus_keywords'       => '{business_name}, {city}, {state}',
            'category_title_template'       => 'LIVE CAT: {category_name} {section_name} in {city}',
            'category_description_template' => 'Browse {category_name} {section_name} across {city}.',
            'category_focus_keywords'       => '{category_name}, {section_name}',
            'enable_open_graph'             => '1',
            'enable_twitter_card'           => '1',
            'enable_json_ld'                => '1',
        ])->assertRedirect();

        SeoSetting::clearCache();

        // 1. Course Page
        $this->get('/course/mastering-laravel-architecture')
            ->assertOk()
            ->assertSee('<title>LIVE COURSE: Mastering Laravel Architecture @ VCEC Coaching Hub (₹2,499)</title>', false)
            ->assertSee('Enroll in Mastering Laravel Architecture for 6 Months at ₹2,499.', false);

        // 2. Service Page
        $this->get('/service/custom-lms-development')
            ->assertOk()
            ->assertSee('<title>LIVE SERVICE: Custom LMS Development by VCEC Coaching Hub (Surat)</title>', false)
            ->assertSee('Book Custom LMS Development delivered in 10 days at ₹14,999.', false);

        // 3. Product Page
        $this->get('/product/physics-formula-handbook')
            ->assertOk()
            ->assertSee('<title>LIVE PRODUCT: Physics Formula Handbook [Physical] - ₹499</title>', false)
            ->assertSee('Order Physics Formula Handbook by VCEC Coaching Hub in Study Notes at ₹499.', false);

        // 4. Business Profile Page
        $this->get('/business-listing/coaching/vcec-coaching-hub')
            ->assertOk()
            ->assertSee('<title>LIVE BIZ: VCEC Coaching Hub in Surat, Gujarat</title>', false)
            ->assertSee('Profile for VCEC Coaching Hub (Coaching Institute) in Surat, Gujarat.', false);

        // 5. Category Filtered Pages
        $this->get('/services?category=Software+Engineering&city=Ahmedabad')
            ->assertOk()
            ->assertSee('<title>LIVE CAT: Software Engineering Services in Ahmedabad</title>', false);

        $this->get('/products?category=Study+Notes')
            ->assertOk()
            ->assertSee('<title>LIVE CAT: Study Notes Products in India</title>', false);

        $this->get('/courses?category=Web+Development')
            ->assertOk()
            ->assertSee('<title>LIVE CAT: Web Development Courses in India</title>', false);

        // 6. Dynamic Sitemap includes Course, Service, Product & Business Listing
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee('/course/mastering-laravel-architecture', false)
            ->assertSee('/service/custom-lms-development', false)
            ->assertSee('/product/physics-formula-handbook', false)
            ->assertSee('/business-listing/coaching/vcec-coaching-hub', false);
    }
}
