<?php

namespace Tests\Feature;

use App\Models\BusinessListing;
use App\Models\CourseEnrollment;
use App\Models\Order;
use App\Models\Review;
use App\Models\Seller;
use App\Models\SellerBusinessDetail;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LegacySellerDashboardAndPortalTest extends TestCase
{
    use RefreshDatabase;

    private function ensureLegacyTablesForTest(): void
    {
        if (!Schema::hasTable('dc_elearn_tutor')) {
            Schema::create('dc_elearn_tutor', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('email')->nullable();
                $table->string('company_name')->nullable();
                $table->string('profile')->nullable();
                $table->string('status')->default('active');
            });
        }

        if (!Schema::hasTable('dc_elearn_course')) {
            Schema::create('dc_elearn_course', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('tutor_id')->nullable();
                $table->string('course_name');
                $table->text('short_desc')->nullable();
                $table->text('course_desc')->nullable();
                $table->string('course_thumbnail')->nullable();
                $table->string('course_price')->nullable();
                $table->string('course_final_amount')->nullable();
                $table->string('course_language')->nullable();
                $table->string('course_certification')->nullable();
                $table->integer('category_id')->nullable();
                $table->string('course_selling_for')->nullable();
                $table->integer('is_trending')->default(0);
                $table->integer('is_featured')->default(0);
                $table->string('status')->default('active');
                $table->timestamp('created_at')->nullable();
            });
        }

        if (!Schema::hasTable('dc_elearn_course_curriculam')) {
            Schema::create('dc_elearn_course_curriculam', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('course_id');
                $table->string('title')->nullable();
            });
        }

        if (!Schema::hasTable('dc_affiliate_institute_course')) {
            Schema::create('dc_affiliate_institute_course', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('affiliate_id')->nullable();
                $table->string('course_name');
                $table->text('course_desc')->nullable();
                $table->string('course_by')->nullable();
                $table->string('course_thumbnail')->nullable();
                $table->string('course_price')->nullable();
                $table->string('course_discount_price')->nullable();
                $table->string('course_final_amount')->nullable();
                $table->string('duration')->nullable();
                $table->string('sessions')->nullable();
                $table->string('email')->nullable();
                $table->string('status')->default('active');
                $table->timestamp('created_at')->nullable();
            });
        }
    }

    public function test_migrated_legacy_seller_sees_own_courses_listings_orders_students_and_reviews(): void
    {
        $this->ensureLegacyTablesForTest();

        // Seller #1 acts as fallback seller in cart orders
        $defaultUser = User::factory()->create(['role' => 'seller', 'email' => 'default1@example.com']);
        $defaultSeller = Seller::create([
            'user_id'             => $defaultUser->id,
            'seller_code'         => 'DC-SELL-000001',
            'account_type'        => Seller::ACCOUNT_TYPE_INDIVIDUAL,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
        ]);

        // Legacy migrated user (like neetakuche@gmail.com) initially stored as role=customer
        $legacyUser = User::factory()->create([
            'name'     => 'Neeta Training & Consulting Services',
            'email'    => 'neetakuche@example.com',
            'phone'    => '9922900411',
            'role'     => 'customer',
            'password' => Hash::make('Neeta@2026'),
        ]);

        $neetaSeller = Seller::create([
            'user_id'             => $legacyUser->id,
            'seller_code'         => 'DC-SELL-005032',
            'account_type'        => Seller::ACCOUNT_TYPE_INDIVIDUAL,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now()->subYears(2),
            'approved_at'         => now()->subYears(2),
        ]);

        SellerBusinessDetail::create([
            'seller_id'      => $neetaSeller->id,
            'business_name'  => 'Neeta Training & Consulting Services',
            'business_email' => 'neetakuche@example.com',
            'business_phone' => '9922900411',
            'city'           => 'Pune',
            'state'          => 'Maharashtra',
        ]);

        // Legacy dc_elearn_tutor + migration_id_mappings link + courses
        $tutorId = DB::table('dc_elearn_tutor')->insertGetId([
            'name'         => 'Neeta Training & Consulting Services',
            'email'        => 'neetakuche@example.com',
            'company_name' => 'NTCS',
            'status'       => 'active',
        ]);

        DB::table('migration_id_mappings')->insert([
            'entity_type' => 'seller_tutor',
            'old_id'      => (string) $tutorId,
            'new_id'      => $neetaSeller->id,
            'unique_key'  => 'neetakuche@example.com',
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        $eCourseId1 = DB::table('dc_elearn_course')->insertGetId([
            'tutor_id'            => $tutorId,
            'course_name'         => 'Sales Strategies',
            'short_desc'          => 'Enterprise B2B sales training',
            'course_price'        => '2999',
            'course_final_amount' => '1499',
            'status'              => 'active',
            'created_at'          => now()->subDays(10),
        ]);

        $eCourseId2 = DB::table('dc_elearn_course')->insertGetId([
            'tutor_id'            => $tutorId,
            'course_name'         => 'Effective Communication Mastery',
            'short_desc'          => 'Corporate soft skills',
            'course_price'        => '1999',
            'course_final_amount' => '999',
            'status'              => 'active',
            'created_at'          => now()->subDays(5),
        ]);

        DB::table('dc_elearn_course_curriculam')->insert([
            ['course_id' => $eCourseId1, 'title' => 'Module 1: Prospecting'],
            ['course_id' => $eCourseId1, 'title' => 'Module 2: Closing Deals'],
        ]);

        // Legacy institute course matched by email
        DB::table('dc_affiliate_institute_course')->insert([
            'affiliate_id'        => 999,
            'course_name'         => 'Pre & Primary Teacher Diploma',
            'course_desc'         => 'NTCS diploma program',
            'course_by'           => 'Neeta Training & Consulting Services',
            'course_price'        => '5000',
            'course_final_amount' => '3500',
            'sessions'            => '12',
            'email'               => 'neetakuche@example.com',
            'status'              => 'active',
            'created_at'          => now()->subDays(2),
        ]);

        // Business Listing matched by seller
        BusinessListing::create([
            'seller_id'     => $neetaSeller->id,
            'business_name' => 'Neeta Training & Consulting Services',
            'slug'          => 'neeta-training-consulting-999',
            'category'      => 'Personality Development',
            'email'         => 'neetakuche@example.com',
            'city'          => 'Pune',
            'status'        => 'approved',
        ]);

        // Student enrolled in legacy Sales Strategies course (with order initially fallen back to $defaultSeller)
        $student = User::factory()->create([
            'name'  => 'Vaibhavi Shah',
            'email' => 'vaibhavi.test@example.com',
            'role'  => 'customer',
        ]);

        $fallbackOrder = Order::create([
            'seller_id'      => $defaultSeller->id,
            'order_number'   => '#DC88101',
            'customer_name'  => 'Vaibhavi Shah',
            'customer_email' => 'vaibhavi.test@example.com',
            'customer_city'  => 'Ahmedabad',
            'order_type'     => 'Course',
            'item_title'     => 'Sales Strategies',
            'amount'         => 1499.00,
            'subtotal'       => 1499.00,
            'status'         => 'completed',
            'placed_at'      => now()->subDay(),
        ]);

        CourseEnrollment::create([
            'user_id'     => $student->id,
            'course_id'   => $eCourseId1,
            'course_type' => 'elearn',
            'order_id'    => $fallbackOrder->id,
            'enrolled_at' => now()->subDay(),
            'status'      => 'active',
        ]);

        Review::create([
            'seller_id'   => $neetaSeller->id,
            'user_id'     => $student->id,
            'user_name'   => 'Vaibhavi Shah',
            'review_type' => 'course',
            'item_id'     => $eCourseId1,
            'item_title'  => 'Sales Strategies',
            'rating'      => 5,
            'review_text' => 'Very practical B2B sales workshop!',
            'status'      => 'Approved',
        ]);

        // Log in as Neeta via Seller Portal login
        $loginRes = $this->post(route('seller.login.submit'), [
            'login'    => 'neetakuche@example.com',
            'password' => 'Neeta@2026',
        ]);
        $loginRes->assertRedirect(route('seller.dashboard'));

        $legacyUser->refresh();
        $this->assertSame('Neeta@2026', $legacyUser->getAdminVisiblePassword());

        // 1. Dashboard shows all courses (3), learners (1), orders (1), revenue (1499), and review
        $dashRes = $this->actingAs($legacyUser, 'seller')->get(route('seller.dashboard'));
        $dashRes->assertStatus(200);
        $dashRes->assertSee('3 Courses');
        $dashRes->assertSee('Sales Strategies');
        $dashRes->assertSee('Vaibhavi Shah');
        $dashRes->assertSee('Very practical B2B sales workshop!');

        // 2. My Courses lists both dc_elearn_course and dc_affiliate_institute_course records
        $coursesRes = $this->actingAs($legacyUser, 'seller')->get(route('seller.courses.index'));
        $coursesRes->assertStatus(200);
        $coursesRes->assertSee('Sales Strategies');
        $coursesRes->assertSee('Effective Communication Mastery');
        $coursesRes->assertSee('Pre &amp; Primary Teacher Diploma', false);

        // 3. Orders, Customers, Earnings, Reviews & Analytics all display Neeta's real data
        $this->actingAs($legacyUser, 'seller')->get(route('seller.orders.index'))
            ->assertStatus(200)
            ->assertSee('#DC88101')
            ->assertSee('Sales Strategies');

        $this->actingAs($legacyUser, 'seller')->get(route('seller.customers.index'))
            ->assertStatus(200)
            ->assertSee('Vaibhavi Shah')
            ->assertSee('vaibhavi.test@example.com');

        $this->actingAs($legacyUser, 'seller')->get(route('seller.earnings.index'))
            ->assertStatus(200)
            ->assertSee('Sales Strategies')
            ->assertSee('1,499');

        $this->actingAs($legacyUser, 'seller')->get(route('seller.reviews.index'))
            ->assertStatus(200)
            ->assertSee('Very practical B2B sales workshop!');

        $this->actingAs($legacyUser, 'seller')->get(route('seller.analytics.index'))
            ->assertStatus(200)
            ->assertSee('Sales Strategies');

        // 4. Future checkout of a legacy ElearnCourse attributes Order directly to Neeta's Seller ID
        $this->actingAs($student, 'web')->postJson(route('cart.checkout'), [
            'name'           => 'Vaibhavi Shah',
            'email'          => 'vaibhavi.test@example.com',
            'phone'          => '9876543211',
            'city'           => 'Ahmedabad',
            'payment_method' => 'upi',
            'items'          => [[
                'id'    => $eCourseId2,
                'type'  => 'course',
                'title' => 'Effective Communication Mastery',
                'price' => 999,
            ]],
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertDatabaseHas('orders', [
            'seller_id'  => $neetaSeller->id,
            'item_title' => 'Effective Communication Mastery',
        ]);
    }

    public function test_auto_search_script_and_seller_catalog_search_work_in_admin_and_seller_portals(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);
        $sellerUser = User::factory()->create(['role' => 'seller', 'email' => 'autosearch.seller@example.com']);
        $seller = Seller::create([
            'user_id'             => $sellerUser->id,
            'seller_code'         => 'DC-SELL-889900',
            'account_type'        => Seller::ACCOUNT_TYPE_INDIVIDUAL,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
        ]);

        \App\Models\Service::create([
            'seller_id'         => $seller->id,
            'title'             => 'Laravel Backend Audit',
            'slug'              => 'laravel-backend-audit-1',
            'category'          => 'Development',
            'short_description' => 'Deep backend code review',
            'delivery_days'     => 3,
            'package_name'      => 'Standard',
            'price'             => 2500,
            'status'            => 'approved',
        ]);
        \App\Models\Service::create([
            'seller_id'         => $seller->id,
            'title'             => 'Logo Design Package',
            'slug'              => 'logo-design-package-2',
            'category'          => 'Design',
            'short_description' => 'Brand identity',
            'delivery_days'     => 2,
            'package_name'      => 'Starter',
            'price'             => 1200,
            'status'            => 'approved',
        ]);

        \App\Models\Product::create([
            'seller_id'      => $seller->id,
            'title'          => 'Python Cheat Sheet Book',
            'slug'           => 'python-cheat-sheet-book-1',
            'category'       => 'Books',
            'product_type'   => 'Digital',
            'sku'            => 'PY-101',
            'price'          => 299,
            'stock_quantity' => 50,
            'status'         => 'approved',
        ]);

        BusinessListing::create([
            'seller_id'     => $seller->id,
            'business_name' => 'Alpha Coding Academy',
            'slug'          => 'alpha-coding-academy-1',
            'category'      => 'IT Training',
            'city'          => 'Pune',
            'status'        => 'approved',
        ]);

        // Admin views include zero-reload live search handler & payload containers
        $this->actingAs($admin)->get(route('admin.users.index'))
            ->assertStatus(200)
            ->assertSee('executeLiveSearch', false)
            ->assertSee('usersDataMapJson', false);

        $this->actingAs($admin)->get(route('admin.sellers.index'))
            ->assertStatus(200)
            ->assertSee('executeLiveSearch', false)
            ->assertSee('sellersDataMapJson', false);

        // Seller views include header search form, live fetch handler, and working ?search= filtering
        $this->actingAs($sellerUser, 'seller')->get(route('seller.services.index', ['search' => 'Laravel']))
            ->assertStatus(200)
            ->assertSee('executeLiveSearch', false)
            ->assertSee('Laravel Backend Audit')
            ->assertDontSee('Logo Design Package');

        $this->actingAs($sellerUser, 'seller')->get(route('seller.products.index', ['search' => 'PY-101']))
            ->assertStatus(200)
            ->assertSee('executeLiveSearch', false)
            ->assertSee('Python Cheat Sheet Book');

        $this->actingAs($sellerUser, 'seller')->get(route('seller.listings.index', ['search' => 'Pune']))
            ->assertStatus(200)
            ->assertSee('executeLiveSearch', false)
            ->assertSee('Alpha Coding Academy');

        // Admin catalog listings dropdowns use fixed popper strategy & live search root
        $this->actingAs($admin)->get(route('admin.catalog.listings'))
            ->assertStatus(200)
            ->assertSee('dcFixTableDropdowns', false)
            ->assertSee('liveSearchResults', false)
            ->assertSee('"strategy":"fixed"', false);

        // Public home & businesses pages render clean dropdowns and non-clipping card actions
        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('.dc-navbar .dropdown-menu', false);

        $this->get(route('businesses'))
            ->assertStatus(200)
            ->assertSee('minmax(0, 0.92fr)', false);
    }

    public function test_krisha_patel_seeder_populates_featured_services_and_products(): void
    {
        $this->seed(\Database\Seeders\KrishaPatelCatalogSeeder::class);
        $this->seed(\Database\Seeders\KrishaPatelCatalogSeeder::class); // Idempotent re-run

        $krisha = Seller::where('seller_code', 'DC-SELL-023114')->firstOrFail();
        $this->assertSame(7, \App\Models\Service::where('seller_id', $krisha->id)->where('status', 'approved')->count());
        $this->assertSame(7, \App\Models\Product::where('seller_id', $krisha->id)->where('status', 'approved')->count());

        $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('Custom Business Website &amp; Landing Page', false)
            ->assertSee('Full-Stack Web Development Interview Notes PDF');

        $this->get(route('services'))
            ->assertStatus(200)
            ->assertSee('Custom Business Website &amp; Landing Page', false);

        $this->get(route('products'))
            ->assertStatus(200)
            ->assertSee('Figma UI Design System &amp; Academy Wireframes Kit', false);

        // Krisha Patel's Seller Services page must render array-cast tags cleanly without TypeError
        $krishaUser = $krisha->user;
        $this->actingAs($krishaUser, 'seller')->get(route('seller.services.index'))
            ->assertStatus(200)
            ->assertSee('Custom Business Website &amp; Landing Page', false)
            ->assertSee('Website Design');
    }
}
