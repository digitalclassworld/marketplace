<?php

namespace Tests\Feature;

use App\Models\BusinessListing;
use App\Models\Course;
use App\Models\Product;
use App\Models\Seller;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createApprovedSeller(): array
    {
        $user = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create([
            'user_id'             => $user->id,
            'seller_code'         => 'DC-TEST-1001',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
            'approved_at'         => now(),
        ]);

        return [$user, $seller];
    }

    private function createPendingSeller(): array
    {
        $user = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create([
            'user_id'             => $user->id,
            'seller_code'         => 'DC-PEND-2002',
            'account_type'        => Seller::ACCOUNT_TYPE_INDIVIDUAL,
            'seller_status'       => Seller::STATUS_PENDING_APPROVAL,
            'verification_status' => Seller::VERIFICATION_PENDING,
            'registration_date'   => now(),
        ]);

        return [$user, $seller];
    }

    private function createAdminUser(): User
    {
        return User::factory()->create(['role' => 'superadmin']);
    }

    public function test_approved_seller_can_access_catalog_creation_pages(): void
    {
        [$user, $seller] = $this->createApprovedSeller();

        $courseRes = $this->actingAs($user)->get(route('seller.courses.create'))->assertStatus(200);
        $courseRes->assertSee('Build &amp; Sell', false);
        $courseRes->assertSee('List &amp; Sell', false);
        $courseRes->assertSee('What Is Included');
        $courseRes->assertSee('What Is Not Included / Requirements');
        $courseRes->assertSee('Click To Proceed Next');
        $courseRes->assertSee('step-pane-1');
        $courseRes->assertSee('step-pane-4');
        $courseRes->assertSee('Price (₹)');

        $listModeRes = $this->actingAs($user)->get(route('seller.courses.create', ['type' => 'list']))->assertStatus(200);
        $listModeRes->assertSee('list_and_sell');
        $listModeRes->assertSee('Listing Content Type');

        $serviceRes = $this->actingAs($user)->get(route('seller.services.create'))->assertStatus(200);
        $serviceRes->assertSee('step-pane-1');
        $serviceRes->assertSee('step-pane-4');
        $serviceRes->assertSee('Package Price');

        $productRes = $this->actingAs($user)->get(route('seller.products.create'))->assertStatus(200);
        $productRes->assertSee('step-pane-1');
        $productRes->assertSee('step-pane-4');
        $productRes->assertSee('Selling Price');

        $listingRes = $this->actingAs($user)->get(route('seller.listings.create'))->assertStatus(200);
        $listingRes->assertSee('step-content-7');
        $listingRes->assertSee('sidePreviewColumn', false);
        $listingRes->assertSee('sidePreviewCardFrame', false);
        $listingRes->assertSee('sidePreviewStepBadge', false);
        $listingRes->assertSee('function syncSidePreview', false);
        $listingRes->assertSee('setStep7PreviewMode', false);
        $listingRes->assertSee('switchStep3Tab', false);
        $listingRes->assertSee('switchStep7InnerTab', false);
        $listingRes->assertSee('syncMediaPreviews', false);
        $listingRes->assertSee('step3-pane-services', false);
        $listingRes->assertSee('step3-pane-highlights', false);
        $listingRes->assertSee('step3-pane-awards', false);
        $listingRes->assertSee('previewLogoImg', false);
        $listingRes->assertSee('previewBannerBox', false);
        $listingRes->assertSee('step7PreviewGalleryGrid', false);
    }

    public function test_new_business_listing_page_starts_with_clean_empty_fields(): void
    {
        [$user, $seller] = $this->createApprovedSeller();

        BusinessListing::create([
            'seller_id'     => $seller->id,
            'business_name' => 'Old Existing Academy',
            'slug'          => 'old-existing-academy',
            'category'      => 'Education & Training',
            'tagline'       => 'Previous listing tagline that must not bleed into new listing form',
            'city'          => 'Surat',
            'state'         => 'Gujarat',
            'pincode'       => '395007',
            'status'        => 'approved',
        ]);

        $response = $this->actingAs($user)->get(route('seller.listings.create'));
        $response->assertStatus(200);
        $response->assertDontSee('Old Existing Academy');
        $response->assertDontSee('VCEC');
        $response->assertDontSee('9876543210');
        $response->assertDontSee('info@vcec.in');
        $response->assertDontSee('SKILL TODAY BETTER TOMORROW');
        $response->assertDontSee($user->email);
        $response->assertSee('Your Business Name');
        $response->assertSee('Category not selected');
    }

    public function test_pending_seller_cannot_access_catalog_creation_pages(): void
    {
        [$user, $seller] = $this->createPendingSeller();

        $this->actingAs($user)->get(route('seller.courses.create'))->assertRedirect(route('seller.dashboard'));
        $this->actingAs($user)->get(route('seller.services.create'))->assertRedirect(route('seller.dashboard'));
        $this->actingAs($user)->get(route('seller.products.create'))->assertRedirect(route('seller.dashboard'));
        $this->actingAs($user)->get(route('seller.listings.create'))->assertRedirect(route('seller.dashboard'));
    }

    public function test_seller_can_submit_course_with_lectures_as_pending(): void
    {
        [$user, $seller] = $this->createApprovedSeller();

        $response = $this->actingAs($user)->post(route('seller.courses.store'), [
            'title'             => 'Complete Digital Marketing Course',
            'category'          => 'Digital Marketing',
            'language'          => 'Hindi',
            'level'             => 'Beginner',
            'short_description' => 'Learn digital marketing from basics to advanced with practical examples.',
            'price'             => 2999.00,
            'discount_price'    => 1999.00,
            'access_type'       => 'Lifetime Access',
            'sections'          => [
                [
                    'section_title' => '1. Introduction to Digital Marketing',
                    'lecture_title' => '1.1 What is Digital Marketing?',
                    'duration'      => '12:30',
                ],
                [
                    'section_title' => '1. Introduction to Digital Marketing',
                    'lecture_title' => '1.2 Types of Digital Marketing',
                    'duration'      => '15:20',
                ],
            ],
        ]);

        $response->assertRedirect(route('seller.courses.index'));

        $this->assertDatabaseHas('courses', [
            'seller_id' => $seller->id,
            'title'     => 'Complete Digital Marketing Course',
            'price'     => 2999.00,
            'status'    => 'pending',
        ]);

        $this->assertDatabaseHas('course_contents', [
            'lecture_title' => '1.1 What is Digital Marketing?',
            'duration'      => '12:30',
        ]);
    }

    public function test_seller_can_submit_service_gig_as_pending(): void
    {
        [$user, $seller] = $this->createApprovedSeller();

        $response = $this->actingAs($user)->post(route('seller.services.store'), [
            'title'              => 'Professional Logo Design Service',
            'category'           => 'Graphic Design',
            'short_description'  => 'Get a unique and professional logo for your business.',
            'tags'               => 'logo design, branding, business',
            'delivery_days'      => 3,
            'package_name'       => 'Basic',
            'price'              => 1999.00,
            'buyer_requirements' => '1. Your business name 2. Preferred color scheme',
        ]);

        $response->assertRedirect(route('seller.services.index'));

        $this->assertDatabaseHas('services', [
            'seller_id' => $seller->id,
            'title'     => 'Professional Logo Design Service',
            'price'     => 1999.00,
            'status'    => 'pending',
        ]);
    }

    public function test_seller_can_submit_product_as_pending(): void
    {
        [$user, $seller] = $this->createApprovedSeller();

        $response = $this->actingAs($user)->post(route('seller.products.store'), [
            'title'          => 'Wireless Ergonomic Mouse',
            'category'       => 'Digital Assets & Tools',
            'product_type'   => 'Digital',
            'description'    => 'High performance productivity tool.',
            'price'          => 499.00,
            'mrp'            => 999.00,
            'stock_quantity' => 50,
        ]);

        $response->assertRedirect(route('seller.products.index'));

        $this->assertDatabaseHas('products', [
            'seller_id' => $seller->id,
            'title'     => 'Wireless Ergonomic Mouse',
            'price'     => 499.00,
            'status'    => 'pending',
        ]);
    }

    public function test_seller_can_submit_business_listing_as_pending(): void
    {
        [$user, $seller] = $this->createApprovedSeller();

        $response = $this->actingAs($user)->post(route('seller.listings.store'), [
            'business_name' => 'Apex Academy of Code',
            'category'      => 'Educational Institute',
            'tagline'       => 'Empowering Tech Careers',
            'city'          => 'Ahmedabad',
            'state'         => 'Gujarat',
            'pincode'       => '380015',
            'features'      => ['Certified Faculty', 'Placement Support'],
            'services'      => ['Full Stack Bootcamp', 'Career Mentorship'],
            'awards'        => ['Best Coding Institute 2025'],
        ]);

        $response->assertRedirect(route('seller.listings.index'));

        $this->assertDatabaseHas('business_listings', [
            'seller_id'        => $seller->id,
            'business_name'    => 'Apex Academy of Code',
            'status'           => 'pending',
            'established_year' => null,
            'employees_count'  => null,
        ]);

        $listing = BusinessListing::where('business_name', 'Apex Academy of Code')->first();
        $this->assertNotNull($listing);
        $this->assertSame(['Full Stack Bootcamp', 'Career Mentorship'], $listing->features['services'] ?? []);
        $this->assertSame(['Best Coding Institute 2025'], $listing->features['awards'] ?? []);
    }

    public function test_pending_product_requires_admin_approval_before_appearing_on_marketplace(): void
    {
        [$user, $seller] = $this->createApprovedSeller();
        $admin = $this->createAdminUser();

        // 1. Seller creates product
        $this->actingAs($user)->post(route('seller.products.store'), [
            'title'          => 'Unique Mechanical Keyboard Pro',
            'category'       => 'Laptops & Computers',
            'product_type'   => 'Physical',
            'description'    => 'RGB Mechanical gaming and typing keyboard.',
            'price'          => 2999.00,
            'mrp'            => 4999.00,
            'stock_quantity' => 15,
        ])->assertRedirect(route('seller.products.index'));

        $product = Product::where('title', 'Unique Mechanical Keyboard Pro')->first();
        $this->assertNotNull($product);
        $this->assertSame('pending', $product->status);

        // 2. Pending product must NOT appear on public marketplace
        $responseMarketplace = $this->get(route('products'));
        $responseMarketplace->assertStatus(200);
        $responseMarketplace->assertDontSee('Unique Mechanical Keyboard Pro');

        // 3. Admin approves product
        $this->actingAs($admin)->post(route('admin.catalog.products.approve', $product->id))
            ->assertRedirect();

        $product->refresh();
        $this->assertSame('approved', $product->status);

        // 4. Approved product now appears on public marketplace
        $responseApproved = $this->get(route('products'));
        $responseApproved->assertStatus(200);
        $responseApproved->assertSee('Unique Mechanical Keyboard Pro');
    }

    public function test_pending_course_requires_admin_approval_before_appearing_on_marketplace(): void
    {
        [$user, $seller] = $this->createApprovedSeller();
        $admin = $this->createAdminUser();

        $this->actingAs($user)->post(route('seller.courses.store'), [
            'title'             => 'Advanced Python Framework Mastery',
            'category'          => 'Software & Tech',
            'language'          => 'English',
            'level'             => 'Advanced',
            'short_description' => 'Deep dive into Python web architecture.',
            'price'             => 4999.00,
            'discount_price'    => 2499.00,
            'access_type'       => 'Lifetime Access',
        ])->assertRedirect(route('seller.courses.index'));

        $course = \App\Models\Course::where('title', 'Advanced Python Framework Mastery')->first();
        $this->assertNotNull($course);
        $this->assertSame('pending', $course->status);

        // Does not show on marketplace courses
        $this->get(route('courses'))->assertDontSee('Advanced Python Framework Mastery');

        // Admin approves course
        $this->actingAs($admin)->post(route('admin.catalog.courses.approve', $course->id))->assertRedirect();

        $course->refresh();
        $this->assertSame('approved', $course->status);

        // Shows on marketplace
        $this->get(route('courses'))->assertSee('Advanced Python Framework Mastery');
    }

    public function test_pending_service_requires_admin_approval_before_appearing_on_marketplace(): void
    {
        [$user, $seller] = $this->createApprovedSeller();
        $admin = $this->createAdminUser();

        $this->actingAs($user)->post(route('seller.services.store'), [
            'title'              => 'NextGen UI/UX Brand Design Pack',
            'category'           => 'Design & Creative',
            'short_description'  => 'Complete Figma UI kit and landing page design.',
            'delivery_days'      => 5,
            'package_name'       => 'Full Brand Kit',
            'price'              => 8999.00,
        ])->assertRedirect(route('seller.services.index'));

        $service = \App\Models\Service::where('title', 'NextGen UI/UX Brand Design Pack')->first();
        $this->assertNotNull($service);
        $this->assertSame('pending', $service->status);

        // Does not show on services directory
        $this->get(route('services'))->assertDontSee('NextGen UI/UX Brand Design Pack');

        // Admin approves service
        $this->actingAs($admin)->post(route('admin.catalog.services.approve', $service->id))->assertRedirect();

        $service->refresh();
        $this->assertSame('approved', $service->status);

        // Shows on marketplace
        $this->get(route('services'))->assertSee('NextGen UI/UX Brand Design Pack');
    }

    public function test_pending_business_listing_requires_admin_approval_before_appearing_on_marketplace(): void
    {
        [$user, $seller] = $this->createApprovedSeller();
        $admin = $this->createAdminUser();

        $this->actingAs($user)->post(route('seller.listings.store'), [
            'business_name' => 'Royal Tech Innovation Labs',
            'category'      => 'Educational Institute',
            'city'          => 'Ahmedabad',
            'state'         => 'Gujarat',
            'pincode'       => '380015',
        ])->assertRedirect(route('seller.listings.index'));

        $listing = \App\Models\BusinessListing::where('business_name', 'Royal Tech Innovation Labs')->first();
        $this->assertNotNull($listing);
        $this->assertSame('pending', $listing->status);

        // Does not show on homepage businesses
        $this->get(route('home'))->assertDontSee('Royal Tech Innovation Labs');

        // Admin approves listing
        $this->actingAs($admin)->post(route('admin.catalog.listings.approve', $listing->id))->assertRedirect();

        $listing->refresh();
        $this->assertSame('approved', $listing->status);

        // Shows on homepage
        $this->get(route('home'))->assertSee('Royal Tech Innovation Labs');
    }

    public function test_super_admin_can_use_entire_seller_portal_and_catalog_creation(): void
    {
        $admin = $this->createAdminUser();

        // Super Admin has full direct access to view and use the Seller Portal
        $this->actingAs($admin)->get(route('seller.dashboard'))
            ->assertStatus(200);

        $this->actingAs($admin)->get(route('seller.profile'))
            ->assertStatus(200);

        $this->actingAs($admin)->get(route('seller.courses.create'))
            ->assertStatus(200);
    }

    public function test_super_admin_services_catalog_management_view_and_actions(): void
    {
        [$user, $seller] = $this->createApprovedSeller();
        $admin = $this->createAdminUser();

        $service = Service::create([
            'seller_id'    => $seller->id,
            'title'        => 'Custom Web Platform Architecture',
            'slug'         => 'custom-web-platform-architecture',
            'category'     => 'Development',
            'sub_category' => 'Web Design & Development',
            'price'        => 7999.00,
            'status'       => 'pending',
            'is_featured'  => false,
        ]);

        // 1. View services catalog page
        $response = $this->actingAs($admin)->get(route('admin.catalog.services'));
        $response->assertStatus(200);
        $response->assertSee('Services Management');
        $response->assertSee('Custom Web Platform Architecture');
        $response->assertSee('Total Services');
        $response->assertSee('Active Services');
        $response->assertSee('Pending Approval');

        // 2. Filter by status
        $this->actingAs($admin)->get(route('admin.catalog.services', ['status' => 'pending']))
            ->assertStatus(200)
            ->assertSee('Custom Web Platform Architecture');

        // 3. Approve service
        $this->actingAs($admin)->post(route('admin.catalog.services.approve', $service->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $service->refresh();
        $this->assertSame('approved', $service->status);

        // 4. Toggle featured
        $this->actingAs($admin)->post(route('admin.catalog.services.toggle-featured', $service->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $service->refresh();
        $this->assertTrue((bool)$service->is_featured);

        // 5. Reject service with reason
        $this->actingAs($admin)->post(route('admin.catalog.services.reject', $service->id), [
            'reason' => 'Service terms need revision.',
        ])->assertRedirect()->assertSessionHas('success');

        $service->refresh();
        $this->assertSame('rejected', $service->status);
        $this->assertSame('Service terms need revision.', $service->rejection_reason);
    }

    public function test_seller_create_wizards_render_right_live_preview_without_steps_sidebar(): void
    {
        [$user] = $this->createApprovedSeller();

        $this->actingAs($user)->get(route('seller.courses.create', ['type' => 'build']))
            ->assertStatus(200)
            ->assertSee('course-wizard-layout', false)
            ->assertSee('course-preview-sticky', false)
            ->assertSee('Live Course Preview')
            ->assertDontSee('course-steps-sidebar', false);

        $this->actingAs($user)->get(route('seller.products.create'))
            ->assertStatus(200)
            ->assertSee('product-wizard-layout', false)
            ->assertSee('product-preview-sticky', false)
            ->assertSee('Live Product Preview')
            ->assertDontSee('product-steps-sidebar', false);

        $this->actingAs($user)->get(route('seller.services.create'))
            ->assertStatus(200)
            ->assertSee('service-wizard-layout', false)
            ->assertSee('service-preview-sticky', false)
            ->assertSee('Live Service Preview')
            ->assertDontSee('service-steps-sidebar', false);
    }
}
