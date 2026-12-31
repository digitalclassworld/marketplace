<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoursesDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_courses_directory_page_loads_successfully(): void
    {
        $user = User::factory()->create(['role' => 'seller']);
        $seller = new Seller([
            'user_id'             => $user->id,
            'seller_code'         => \App\Services\SellerIdService::generateTempCode(),
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
        ]);
        $seller->save();

        $course = Course::create([
            'seller_id'      => $seller->id,
            'title'          => 'Digital Marketing Complete Course 2026',
            'slug'           => 'digital-marketing-complete-course-2026',
            'category'       => 'Digital Marketing',
            'language'       => 'Hindi',
            'level'          => 'Beginner',
            'price'          => 5999,
            'discount_price' => 2999,
            'status'         => 'approved',
            'approved_at'    => now(),
        ]);

        $response = $this->get('/courses');

        $response->assertStatus(200);
        $response->assertSee('Courses for you');
        $response->assertSee('Digital Marketing Complete Course 2026');
        $response->assertSee('₹2,999');
        $response->assertSee('₹5,999');
        $response->assertSee('50% off');
        $response->assertSee('price-mrp text-decoration-line-through', false);
        $response->assertSee('Pricing');
        $response->assertSee('Certification');
    }

    public function test_courses_search_filtering(): void
    {
        $user = User::factory()->create(['role' => 'seller']);
        $seller = new Seller([
            'user_id'             => $user->id,
            'seller_code'         => 'DC-SELL-000002',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
        ]);
        $seller->save();

        Course::create([
            'seller_id'      => $seller->id,
            'title'          => 'Python for Beginners',
            'slug'           => 'python-for-beginners',
            'category'       => 'Programming',
            'language'       => 'English',
            'level'          => 'Beginner',
            'price'          => 6999,
            'discount_price' => 3499,
            'status'         => 'approved',
            'approved_at'    => now(),
        ]);

        $response = $this->get('/courses?search=Python');

        $response->assertStatus(200);
        $response->assertSee('Python for Beginners');
    }

    public function test_course_detail_page_loads_by_slug_with_seo_and_curriculum(): void
    {
        $user = User::factory()->create([
            'role' => 'seller',
            'name' => 'Hitesh Mohkar',
        ]);
        $seller = new Seller([
            'user_id'             => $user->id,
            'seller_code'         => 'DC-SELL-000003',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
        ]);
        $seller->save();

        $course = Course::create([
            'seller_id'      => $seller->id,
            'title'          => 'Digital Marketing Complete Course 2026',
            'slug'           => 'digital-marketing-complete-course-2026',
            'category'       => 'Digital Marketing',
            'language'       => 'Hindi/English',
            'level'          => 'Beginner to Advanced',
            'price'          => 5999,
            'discount_price' => 2999,
            'status'         => 'approved',
            'description'    => 'Learn SEO, Social Media, Google Ads, Content Marketing with live projects.',
            'approved_at'    => now(),
        ]);

        $response = $this->get('/course/digital-marketing-complete-course-2026');

        $response->assertStatus(200);
        $response->assertSee('Digital Marketing Complete Course 2026');
        $response->assertSee('Hitesh Mohkar');
        $response->assertSee('2,999');
        $response->assertSee('5,999');
        $response->assertSee('Have a Coupon Code?');
        $response->assertSee("What you'll learn", false);
        $response->assertSee('Curriculum');
        $response->assertSee('About the Instructor');
        $response->assertSee('Student Reviews');
        $response->assertSee('schema.org', false);
        $response->assertSee('og:title', false);
        $response->assertDontSee('View PDF');
        $response->assertDontSee(route('course.certificate', 'digital-marketing-complete-course-2026'));
    }

    public function test_course_detail_page_returns_404_for_non_existent_course(): void
    {
        $response = $this->get('/course/non-existent-course-slug-12345');

        $response->assertStatus(404);
    }

    public function test_certificate_page_loads_successfully_with_download_pdf(): void
    {
        $response = $this->get('/certificate');

        $response->assertStatus(200);
        $response->assertSee('CERTIFICATE');
        $response->assertSee('ACHIEVEMENT');
        $response->assertSee('Meshwa Patel');
        $response->assertSee('Full Stack Web Development');
        $response->assertSee('Download PDF');
        $response->assertSee('DC2026-00128');
        $response->assertSee('Rajesh Sharma');
        $response->assertSee('Dr. Neha Mehta');
        $response->assertSee('BrightLearn Institute');
    }

    public function test_course_specific_certificate_loads_with_dynamic_course_title(): void
    {
        $user = User::factory()->create(['role' => 'seller']);
        $seller = new Seller([
            'user_id'             => $user->id,
            'seller_code'         => 'DC-SELL-000004',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
        ]);
        $seller->save();

        Course::create([
            'seller_id'      => $seller->id,
            'title'          => 'Python for Beginners',
            'slug'           => 'python-for-beginners-cert-test',
            'category'       => 'Programming',
            'language'       => 'English',
            'level'          => 'Beginner',
            'price'          => 6999,
            'discount_price' => 3499,
            'status'         => 'approved',
            'approved_at'    => now(),
        ]);

        $response = $this->get('/course/python-for-beginners-cert-test/certificate?name=Meshwa+Patel');

        $response->assertStatus(200);
        $response->assertSee('Python for Beginners');
        $response->assertSee('Meshwa Patel');
        $response->assertSee('Download PDF');
    }

    public function test_navbar_displays_official_digital_class_logo(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('images/logo.png');
    }

    public function test_products_directory_loads_successfully_with_hero_and_cards(): void
    {
        $user = \App\Models\User::factory()->create(['role' => 'seller']);
        $seller = \App\Models\Seller::create([
            'user_id'             => $user->id,
            'seller_code'         => 'DC-SELL-000003',
            'account_type'        => \App\Models\Seller::ACCOUNT_TYPE_INDIVIDUAL,
            'seller_status'       => \App\Models\Seller::STATUS_ACTIVE,
            'verification_status' => \App\Models\Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
        ]);

        \App\Models\Product::create([
            'seller_id'        => $seller->id,
            'title'            => 'HP 15s Laptop',
            'slug'             => 'hp-15s-laptop',
            'category'         => 'Laptops & Computers',
            'price'            => 42999,
            'mrp'              => 63999,
            'stock_quantity'   => 15,
            'shipping_details' => 'Intel Core i5',
            'description'      => 'HP 15s Laptop',
            'thumbnail'        => 'https://images.unsplash.com/photo-1588872657578-7efd1f1555ed?w=800',
            'status'           => 'approved',
        ]);

        $response = $this->get('/products');

        $response->assertStatus(200);
        $response->assertSee('Everything You Need');
        $response->assertSee('to Learn, Teach &amp; Grow', false);
        $response->assertSee('HP 15s Laptop');
        $response->assertSee('Top Brands');
        $response->assertSee('Buy in Bulk for Your Institute');
    }

    public function test_products_category_filter(): void
    {
        $response = $this->get('/products?category=Accessories');

        $response->assertStatus(200);
        $response->assertSee('Accessories');
    }

    public function test_course_coupon_can_be_applied_and_used_in_cart(): void
    {
        // 1. Validate course coupon
        $couponRes = $this->postJson('/coupons/validate', [
            'code'    => 'WELCOME10',
            'total'   => 2999,
            'context' => 'course',
        ]);

        $couponRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('code', 'WELCOME10')
            ->assertJsonPath('discount_amount', 299.9);

        // 2. Add course with coupon to cart
        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer);

        $addRes = $this->postJson('/cart/add', [
            'id'              => 55,
            'type'            => 'Course',
            'title'           => 'Mastering SEO',
            'price'           => 2699.1,
            'original_price'  => 2999,
            'coupon_code'     => 'WELCOME10',
            'discount_amount' => 299.9,
            'quantity'        => 1,
        ]);

        $addRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('count', 1);

        // 3. Checkout with coupon
        $checkoutRes = $this->postJson('/cart/checkout', [
            'name'           => 'Test Customer',
            'email'          => $customer->email,
            'phone'          => '9876543210',
            'city'           => 'Ahmedabad',
            'address'        => '123 High Street',
            'payment_method' => 'Online UPI',
            'coupon_code'    => 'WELCOME10',
            'discount'       => 299.9,
        ]);

        $checkoutRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('total_amount', '2,699.10');
    }

    public function test_all_pages_have_noindex_tags_and_headers(): void
    {
        $urls = ['/', '/courses', '/products', '/services', '/checkout'];

        foreach ($urls as $url) {
            $res = $this->followingRedirects()->get($url);
            $res->assertHeader('X-Robots-Tag', 'noindex, nofollow');
            $res->assertSee('meta name="robots" content="noindex, nofollow, noarchive, nosnippet"', false);
            $res->assertSee('meta name="googlebot" content="noindex, nofollow, noarchive, nosnippet"', false);
        }
    }

    public function test_course_instructor_view_hides_contact_info_while_business_profile_keeps_it(): void
    {
        $user = User::factory()->create(['role' => 'seller', 'name' => 'Savita Owner']);
        $seller = Seller::create([
            'user_id'             => $user->id,
            'seller_code'         => 'DC-SELL-017635',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
        ]);

        $listing = \App\Models\BusinessListing::create([
            'seller_id'     => $seller->id,
            'business_name' => 'Savita Store pvt ltd',
            'slug'          => 'savita-store-pvt-ltd-lWXUo',
            'category'      => 'Coaching Institute',
            'phone'         => '+91 99887 76655',
            'email'         => 'contact@savitastore.in',
            'address'       => '501 Business Tower, CG Road, Ahmedabad',
            'city'          => 'Ahmedabad',
            'state'         => 'Gujarat',
            'status'        => 'approved',
        ]);

        $course = Course::create([
            'seller_id'      => $seller->id,
            'title'          => 'Savita Pro Coaching Batch',
            'slug'           => 'savita-pro-coaching-batch',
            'category'       => 'Coaching',
            'price'          => 4999,
            'discount_price' => 2499,
            'status'         => 'approved',
            'approved_at'    => now(),
        ]);

        // 1. Business Profile directly keeps phone, email, and address visible
        $bizRes = $this->get('/business-listing/coaching/' . $listing->slug);
        $bizRes->assertStatus(200);
        $bizRes->assertSee('+91 99887 76655');
        $bizRes->assertSee('contact@savitastore.in');
        $bizRes->assertSee('501 Business Tower, CG Road, Ahmedabad');

        // 2. Course page links View Instructor Profile to dedicated Udemy-style /instructor/{slug} route
        $expectedInstructorUrl = route('instructor.profile', ['slug' => \Illuminate\Support\Str::slug('Savita Store pvt ltd') . '-' . $seller->id]);
        $courseRes = $this->get('/course/' . $course->slug);
        $courseRes->assertStatus(200);
        $courseRes->assertSee($expectedInstructorUrl, false);

        // 3. Dedicated Seller Public Profile page matches Udemy instructor profile and hides business phone/email/address
        $sellerProfileRes = $this->get($expectedInstructorUrl);
        $sellerProfileRes->assertStatus(200)
            ->assertSee('udemy-hero-banner', false)
            ->assertSee('#008080', false)
            ->assertSee('background: #ffffff', false)
            ->assertSee('330px', false)
            ->assertSee('184px', false)
            ->assertSee('Savita Store pvt ltd')
            ->assertSee('Learners')
            ->assertSee('Reviews')
            ->assertSee('All courses (1)')
            ->assertSee("Hi, I'm Savita Store pvt ltd", false)
            ->assertSee('Savita Pro Coaching Batch')
            ->assertSee('₹2,499.00')
            ->assertSee('₹4,999.00')
            ->assertDontSee('+91 99887 76655')
            ->assertDontSee('contact@savitastore.in')
            ->assertDontSee('501 Business Tower, CG Road, Ahmedabad');

        // 4. Legacy ?view=instructor business route also still hides phone, email, and address
        $instRes = $this->get('/business-listing/coaching/' . $listing->slug . '?view=instructor');
        $instRes->assertStatus(200);
        $instRes->assertSee('Savita Store pvt ltd');
        $instRes->assertDontSee('+91 99887 76655');
        $instRes->assertDontSee('contact@savitastore.in');
        $instRes->assertDontSee('501 Business Tower, CG Road, Ahmedabad');
    }

    public function test_elearning_tutor_route_uses_udemy_seller_profile_theme(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasTable('dc_elearn_tutor')) {
            \Illuminate\Support\Facades\Schema::create('dc_elearn_tutor', function ($table) {
                $table->id();
                $table->string('name')->nullable();
                $table->string('email')->nullable();
                $table->string('contact')->nullable();
                $table->string('company_name')->nullable();
                $table->string('expert_in')->nullable();
                $table->text('about_self')->nullable();
                $table->string('profile')->nullable();
                $table->string('status')->default('active');
            });
        }
        if (!\Illuminate\Support\Facades\Schema::hasTable('dc_elearn_course')) {
            \Illuminate\Support\Facades\Schema::create('dc_elearn_course', function ($table) {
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
                $table->string('status')->default('active');
                $table->timestamp('created_at')->nullable();
            });
        }

        \Illuminate\Support\Facades\DB::table('dc_elearn_tutor')->insert([
            'id'         => 6121,
            'name'       => 'Baroda Institute Of Technology',
            'email'      => 'bit.private@example.com',
            'contact'    => '9900112233',
            'expert_in'  => 'Full Stack & Cloud Instructor',
            'about_self' => '<p>Trusted engineering &amp; software training educator.&nbsp;</p>',
            'status'     => 'active',
        ]);

        \Illuminate\Support\Facades\DB::table('dc_elearn_course')->insert([
            'id'                  => 9121,
            'tutor_id'            => 6121,
            'course_name'         => 'Cloud & DevOps Career Track',
            'short_desc'          => 'Hands-on CI/CD and Kubernetes training',
            'course_price'        => '4999',
            'course_final_amount' => '1999',
            'status'              => 'active',
        ]);

        $res = $this->get('/e-learning/tutor/baroda-institute-of-technology/6121');
        $res->assertStatus(200)
            ->assertSee('udemy-hero-banner', false)
            ->assertSee('#008080', false)
            ->assertSee('background: #ffffff', false)
            ->assertSee('Baroda Institute Of Technology')
            ->assertSee('Full Stack &amp; Cloud Instructor', false)
            ->assertSee('Learners')
            ->assertSee('Reviews')
            ->assertSee('All courses (1)')
            ->assertSee('Cloud &amp; DevOps Career Track', false)
            ->assertSee('₹1,999.00')
            ->assertSee('₹4,999.00')
            ->assertSee("Hi, I'm Baroda Institute Of Technology", false)
            ->assertSee('Trusted engineering &amp; software training educator.', false)
            ->assertDontSee('bit.private@example.com')
            ->assertDontSee('9900112233');
    }

    public function test_editing_seller_profile_updates_public_instructor_profile_immediately(): void
    {
        $user = User::factory()->create([
            'name'       => 'Krisha Patel',
            'email'      => 'krisha.sync@example.com',
            'phone'      => '9876500001',
            'role'       => 'seller',
            'profession' => 'Initial Role',
        ]);

        $seller = Seller::create([
            'user_id'             => $user->id,
            'seller_code'         => 'DC-SELL-023114',
            'account_type'        => 'individual',
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
        ]);

        \App\Models\SellerBusinessDetail::create([
            'seller_id'            => $seller->id,
            'business_name'        => 'Krisha Patel',
            'business_description' => 'Old short bio.',
            'city'                 => 'Ahmedabad',
        ]);

        $course = Course::create([
            'seller_id' => $seller->id,
            'title'     => 'Complete Digital Marketing Course',
            'slug'      => 'complete-digital-marketing-krisha',
            'category'  => 'Digital Marketing',
            'price'     => 2999,
            'status'    => 'approved',
        ]);

        // Seller updates personal details, headline, category, avatar URL, and bio from /seller/profile
        $updateRes = $this->actingAs($user, 'seller')->put(route('seller.profile.update'), [
            'name'                 => 'Krisha Mehta',
            'email'                => 'krisha.sync@example.com',
            'phone'                => '9876500001',
            'profession'           => 'Online course and learn',
            'avatar_url'           => 'https://example.com/krisha-new-avatar.jpg',
            'prev_business_name'   => 'Krisha Patel',
            'business_name'        => 'Krisha Patel',
            'business_category'    => 'Cloud Architecture',
            'business_description' => 'Updated complete instructor biography after profile edit.',
            'city'                 => 'Ahmedabad',
        ]);

        $updateRes->assertRedirect(route('seller.profile'));

        // Public visitor sees Krisha Mehta & updated headline both on Course page and Public Instructor Profile
        \Illuminate\Support\Facades\Auth::guard('seller')->logout();
        \Illuminate\Support\Facades\Auth::guard('web')->logout();

        $expectedPublicUrl = route('instructor.profile', ['slug' => 'krisha-mehta-' . $seller->id]);

        $courseRes = $this->get('/course/' . $course->slug);
        $courseRes->assertStatus(200)
            ->assertSee('Krisha Mehta')
            ->assertDontSee('Krisha Patel')
            ->assertSee('Online course and learn')
            ->assertSee($expectedPublicUrl, false);

        $publicRes = $this->get($expectedPublicUrl);
        $publicRes->assertStatus(200)
            ->assertSee('Krisha Mehta')
            ->assertDontSee('Krisha Patel')
            ->assertSee('Online course and learn')
            ->assertSee('Cloud Architecture')
            ->assertSee('https://example.com/krisha-new-avatar.jpg')
            ->assertSee("Hi, I'm Krisha Mehta", false)
            ->assertSee('Updated complete instructor biography after profile edit.')
            ->assertDontSee('9876500001');
    }

    public function test_course_detail_student_reviews_show_exact_star_rating_and_fields(): void
    {
        $instructorUser = \App\Models\User::factory()->create([
            'name'  => 'Krisha Kumar',
            'email' => 'krisha_rev_' . uniqid() . '@example.com',
            'role'  => 'seller',
        ]);
        $seller = \App\Models\Seller::create([
            'user_id'             => $instructorUser->id,
            'seller_code'         => 'DC-SELL-REV-' . strtoupper(uniqid()),
            'account_type'        => \App\Models\Seller::ACCOUNT_TYPE_INDIVIDUAL,
            'seller_status'       => \App\Models\Seller::STATUS_ACTIVE,
            'verification_status' => \App\Models\Seller::VERIFICATION_VERIFIED,
        ]);
        $course = \App\Models\Course::create([
            'seller_id'      => $seller->id,
            'title'          => 'Review Star Accuracy Test Course ' . uniqid(),
            'slug'           => 'review-star-accuracy-' . uniqid(),
            'category'       => 'IT & Software',
            'price'          => 1999,
            'discount_price' => 1499,
            'status'         => 'approved',
        ]);
        $student = \App\Models\User::factory()->create([
            'name'  => 'Aarav Patel',
            'email' => 'aarav_' . uniqid() . '@example.com',
            'role'  => 'customer',
        ]);
        $review = \App\Models\Review::create([
            'user_id'     => $student->id,
            'user_name'   => 'Aarav Patel',
            'user_email'  => $student->email,
            'rating'      => 3,
            'review_text' => 'Good foundational concepts and concise examples.',
            'review_type' => 'course',
            'item_id'     => $course->id,
            'item_title'  => $course->title,
            'seller_id'   => $seller->id,
            'status'      => 'approved',
        ]);

        try {
            $res = $this->get('/course/' . $course->slug);
            $res->assertStatus(200);

            $html = $res->getContent();
            $secPos = strpos($html, 'id="sec-reviews"');
            $this->assertNotFalse($secPos);
            $secEndPos = strpos($html, '</section>', $secPos);
            $reviewsHtml = substr($html, $secPos, ($secEndPos ?: strlen($html)) - $secPos);

            $this->assertStringContainsString('Aarav Patel', $reviewsHtml);
            $this->assertStringContainsString('Good foundational concepts and concise examples.', $reviewsHtml);
            $this->assertStringContainsString('3.0', $reviewsHtml);
            $this->assertSame(3, substr_count($reviewsHtml, 'class="fa-solid fa-star"'));
            $this->assertSame(2, substr_count($reviewsHtml, 'class="fa-regular fa-star text-muted"'));
            $this->assertStringNotContainsString('<img src=""', $reviewsHtml);
        } finally {
            $review->delete();
            $student->delete();
            $course->delete();
            $seller->delete();
            $instructorUser->delete();
        }
    }

    public function test_global_inter_typography_is_applied_across_all_panels(): void
    {
        $publicRes = $this->get('/courses');
        $publicRes->assertStatus(200)
            ->assertSee('id="dcGlobalFontsStyle"', false)
            ->assertSee("family=Inter:", false)
            ->assertSee("--dc-font-sans: 'Inter'", false)
            ->assertSee("--dc-font-heading: 'Inter'", false);

        $customer = \App\Models\User::factory()->create(['role' => 'customer']);
        $sellerUser = \App\Models\User::factory()->create(['role' => 'seller']);
        $seller = \App\Models\Seller::create([
            'user_id'             => $sellerUser->id,
            'seller_code'         => 'DC-SELL-FONT-' . strtoupper(uniqid()),
            'account_type'        => \App\Models\Seller::ACCOUNT_TYPE_INDIVIDUAL,
            'seller_status'       => \App\Models\Seller::STATUS_ACTIVE,
            'verification_status' => \App\Models\Seller::VERIFICATION_VERIFIED,
        ]);
        $adminUser = \App\Models\User::factory()->create(['role' => 'superadmin']);

        try {
            $custRes = $this->actingAs($customer, 'web')->get(route('customer.dashboard'));
            $custRes->assertStatus(200)
                ->assertSee('id="dcGlobalFontsStyle"', false)
                ->assertSee("family=Inter:", false);

            $sellerRes = $this->actingAs($sellerUser, 'web')->get(route('seller.dashboard'));
            $sellerRes->assertStatus(200)
                ->assertSee('id="dcGlobalFontsStyle"', false)
                ->assertSee("family=Inter:", false);

            $adminRes = $this->actingAs($adminUser, 'web')->get(route('admin.dashboard'));
            $adminRes->assertStatus(200)
                ->assertSee('id="dcGlobalFontsStyle"', false)
                ->assertSee("family=Inter:", false);
        } finally {
            $seller->delete();
            $sellerUser->delete();
            $customer->delete();
            $adminUser->delete();
        }
    }
}

