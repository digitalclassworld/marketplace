<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class StudentDashboardPanelTest extends TestCase
{
    protected $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->student = User::where('role', 'customer')->first();
        if (!$this->student) {
            $this->student = User::factory()->create([
                'name'       => 'Hitesh Mohkar',
                'email'      => 'hitesh_student_' . uniqid() . '@example.com',
                'role'       => 'customer',
                'profession' => 'Student',
            ]);
        }
    }

    public function test_student_can_view_dashboard_matching_pdf_layout()
    {
        $response = $this->actingAs($this->student, 'web')->get(route('customer.dashboard'));
        $response->assertStatus(200);

        // Sidebar Navigation
        $response->assertSee('Digital Class');
        $response->assertSee('Marketplace');
        $response->assertSee('Dashboard');
        $response->assertSee('My Learning');
        $response->assertSee('My Orders');
        $response->assertSee('My Services');
        $response->assertSee('My Business Inquiries');
        $response->assertSee('Wishlist');
        $response->assertSee('Messages');
        $response->assertSee('Refer &amp; Earn', false);
        $response->assertSee('Need Help?');

        // Hero Banner
        $response->assertSee('Learn, Hire, Buy &amp; Discover', false);
        $response->assertSee('Everything in One Place');

        // 4 Category Showcase Cards
        $response->assertSee('Online Courses');
        $response->assertSee('Professional Services');
        $response->assertSee('Products');
        $response->assertSee('Business Directory');

        // Continue Learning Section
        $response->assertSee('Continue Learning');

        // My Orders Section
        $response->assertSee('My Orders');

        // Recommended for You Section
        $response->assertSee('Recommended for You');

        // Popular Categories
        $response->assertSee('Popular Categories');
    }

    public function test_guest_can_view_dashboard_preview_or_redirect()
    {
        $response = $this->get(route('customer.dashboard'));
        // Public preview allows guest or redirects
        $this->assertTrue(in_array($response->status(), [200, 302]));
    }

    public function test_student_can_view_my_services_page()
    {
        $response = $this->actingAs($this->student, 'web')->get(route('customer.services'));
        $response->assertStatus(200);
        $response->assertSee('My Hired Services');
        $response->assertSee('Explore More Services');
    }

    public function test_student_can_view_my_business_inquiries_page()
    {
        $response = $this->actingAs($this->student, 'web')->get(route('customer.businesses'));
        $response->assertStatus(200);
        $response->assertSee('My Business Inquiries');
        $response->assertSee('Explore Businesses');
    }

    public function test_student_can_view_wishlist_page_and_remove_item()
    {
        $response = $this->actingAs($this->student, 'web')->get(route('customer.wishlist'));
        $response->assertStatus(200);
        $response->assertSee('My Wishlist');
        $response->assertSee('Browse More Courses');

        // Test removing an item
        $removeResponse = $this->actingAs($this->student, 'web')
            ->post(route('customer.wishlist.remove', ['id' => 1]));
        $removeResponse->assertRedirect();
        $removeResponse->assertSessionHas('success');

        // Test clearing all items
        $clearResponse = $this->actingAs($this->student, 'web')
            ->post(route('customer.wishlist.clear'));
        $clearResponse->assertRedirect();
        $clearResponse->assertSessionHas('success');
    }

    public function test_student_can_view_messages_page_and_send_message()
    {
        $response = $this->actingAs($this->student, 'web')->get(route('customer.messages'));
        $response->assertStatus(200);
        $response->assertSee('Messages &amp; Support Desk', false);
        $response->assertSee('Send a Message to Support');
        $response->assertDontSee('<span class="dc-nav-badge">5</span>', false);

        // Test sending message
        $sendResponse = $this->actingAs($this->student, 'web')
            ->post(route('customer.messages.send'), [
                'subject' => 'Need help with certificate verification',
                'message' => 'Please assist me with downloading my completed course certificate.',
            ]);
        $sendResponse->assertRedirect();
        $sendResponse->assertSessionHas('success');
    }

    public function test_my_courses_shows_wishlist_notice_when_items_wishlisted_and_highlighted_navbar_button()
    {
        // Home page shows highlighted My Learning button for logged-in customer
        $homeResponse = $this->actingAs($this->student, 'web')->get(route('home'));
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee('btn-nav-my-learning');
        $homeResponse->assertSee('My Learning');

        // Without wishlist items, no wishlist notice is shown on my-courses
        $emptyResponse = $this->actingAs($this->student, 'web')->get(route('customer.my-courses'));
        $emptyResponse->assertStatus(200);
        $emptyResponse->assertDontSee('Already Added to Your Wishlist');

        // With wishlist items, my-courses shows the wishlist notice
        $wishlistResponse = $this->actingAs($this->student, 'web')
            ->withSession([
                'wishlist' => [
                    99 => [
                        'id'    => 99,
                        'title' => 'Python Mastery Bootcamp',
                        'type'  => 'Course',
                        'price' => 1499,
                    ],
                ],
            ])
            ->get(route('customer.my-courses'));

        $wishlistResponse->assertStatus(200);
        $wishlistResponse->assertSee('Already Added to Your Wishlist (1 Course)');
        $wishlistResponse->assertSee('Python Mastery Bootcamp');
    }

    public function test_my_courses_metric_cards_open_large_popups_with_all_courses_even_on_completed_tab()
    {
        $response = $this->actingAs($this->student, 'web')
            ->get(route('customer.my-courses', ['tab' => 'completed']));

        $response->assertStatus(200);
        $response->assertSee('#inProgressCoursesModal', false);
        $response->assertSee('#completedCoursesModal', false);
        $response->assertSee('#lecturesWatchedModal', false);
        $response->assertSee('#certificatesModal', false);
        $response->assertSee('modal-xl', false);
        $response->assertSee('In Progress Courses');
        $response->assertSee('Completed Courses');
        $response->assertSee('Lectures Watched &amp; Curriculum Checklist', false);
        $response->assertSee('Earned Certificates &amp; Credentials', false);
    }

    public function test_course_certificate_uses_transparent_logo_without_unwanted_platform_subtext_or_verify_url()
    {
        $course = \App\Models\Course::first();
        if (!$course) {
            $sellerUser = User::factory()->create(['role' => 'seller']);
            $seller = \App\Models\Seller::create([
                'user_id'      => $sellerUser->id,
                'seller_code'  => 'SEL-CERT-' . uniqid(),
                'account_type' => 'individual',
                'status'       => 'approved',
            ]);
            $course = \App\Models\Course::create([
                'seller_id' => $seller->id,
                'title'     => 'Certificate Verify Course ' . uniqid(),
                'slug'      => 'cert-verify-course-' . uniqid(),
                'category'  => 'Development',
                'price'     => 999,
                'status'    => 'approved',
            ]);
        }

        $certResponse = $this->actingAs($this->student, 'web')
            ->get(route('customer.course.certificate', ['courseId' => $course->id]));

        $certResponse->assertStatus(200);
        $certResponse->assertSee('logo-transparent.png', false);
        $certResponse->assertSee('mix-blend-mode: multiply', false);
        $certResponse->assertDontSee('DIGITAL CLASS WORLD');
        $certResponse->assertDontSee('Accredited E-Learning Platform');
        $certResponse->assertDontSee('web.digitalclassworld.in/verify');
    }

    public function test_customer_sidebar_wishlist_badge_reviews_saved_businesses_seller_dropdown_and_live_support_work(): void
    {
        // 1. Sidebar displays rounded wishlist count badge
        $dashRes = $this->actingAs($this->student, 'web')
            ->withSession(['wishlist' => [['id' => 1, 'title' => 'Wishlist Test Course', 'type' => 'Course', 'price' => 999]]])
            ->get(route('customer.wishlist'));

        $dashRes->assertStatus(200);
        $dashRes->assertSee('sidebarWishlistBadge', false);
        $dashRes->assertSee('sendLiveSupportMessage', false);
        $dashRes->assertSee(route('customer.reviews'), false);
        $dashRes->assertSee(route('customer.saved-businesses'), false);

        // 2. Customer Messages strictly limits instructors to courses the student bought
        $purchasedSellerUser = User::factory()->create(['name' => 'Vaibhavi Educator', 'role' => 'seller']);
        $purchasedSeller = \App\Models\Seller::create([
            'user_id'             => $purchasedSellerUser->id,
            'seller_code'         => 'DC-SELL-' . strtoupper(uniqid()),
            'account_type'        => \App\Models\Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => 'Approved',
            'verification_status' => \App\Models\Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
        ]);
        $purchasedCourse = \App\Models\Course::create([
            'seller_id' => $purchasedSeller->id,
            'title'     => 'Purchased Instructor Course ' . uniqid(),
            'slug'      => 'purchased-inst-course-' . uniqid(),
            'category'  => 'Development',
            'price'     => 1999,
            'status'    => 'approved',
        ]);
        \App\Models\Order::create([
            'seller_id'      => $purchasedSeller->id,
            'order_number'   => '#DC' . rand(10000, 99999),
            'customer_name'  => $this->student->name,
            'customer_email' => $this->student->email,
            'order_type'     => 'Course',
            'item_title'     => $purchasedCourse->title,
            'amount'         => 1999,
            'subtotal'       => 1999,
            'status'         => 'completed',
            'placed_at'      => now(),
        ]);

        $otherSellerUser = User::factory()->create(['name' => 'Other Unpurchased Tutor', 'role' => 'seller']);
        $otherSeller = \App\Models\Seller::create([
            'user_id'             => $otherSellerUser->id,
            'seller_code'         => 'DC-SELL-' . strtoupper(uniqid()),
            'account_type'        => \App\Models\Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => 'Active',
            'verification_status' => \App\Models\Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
        ]);

        $msgRes = $this->actingAs($this->student, 'web')
            ->get(route('customer.messages', ['tab' => 'sellers']));
        $msgRes->assertStatus(200);
        $msgRes->assertSee('sellerFilterInput', false);
        $msgRes->assertSee('Vaibhavi Educator');
        $msgRes->assertDontSee('Other Unpurchased Tutor');

        // Direct attempt to message unpurchased instructor is blocked
        $this->actingAs($this->student, 'web')->post(route('customer.messages.send'), [
            'target'    => 'seller',
            'seller_id' => $otherSeller->id,
            'message'   => 'Trying to message an instructor I did not buy from.',
        ])->assertRedirect(route('customer.messages', ['tab' => 'sellers']))
          ->assertSessionHas('error');

        // Legacy fallback order where Order.seller_id mistakenly pointed to $otherSeller->id
        // while the catalog Course is owned by $purchasedSeller->id must credit $purchasedSeller ONLY
        $legacyFallbackCourse = \App\Models\Course::create([
            'seller_id' => $purchasedSeller->id,
            'title'     => 'Real Owner Legacy Course ' . uniqid(),
            'slug'      => 'real-owner-legacy-' . uniqid(),
            'category'  => 'Marketing',
            'price'     => 1599,
            'status'    => 'approved',
        ]);
        \App\Models\Order::create([
            'seller_id'      => $otherSeller->id,
            'order_number'   => '#DC' . rand(10000, 99999),
            'customer_name'  => $this->student->name,
            'customer_email' => $this->student->email,
            'order_type'     => 'Course',
            'item_title'     => $legacyFallbackCourse->title,
            'amount'         => 1599,
            'subtotal'       => 1599,
            'status'         => 'completed',
            'placed_at'      => now(),
        ]);

        $this->actingAs($this->student, 'web')
            ->get(route('customer.messages', ['tab' => 'sellers']))
            ->assertStatus(200)
            ->assertSee('purchasedInstructorList', false)
            ->assertSee('selectPurchasedInstructor', false)
            ->assertSee('selectedSellerIdInput', false)
            ->assertSee('selectedCourseTitleInput', false)
            ->assertSee('selectedInstructorNameInput', false)
            ->assertSee('Vaibhavi Educator (' . $purchasedCourse->title . ')')
            ->assertSee('Vaibhavi Educator (' . $legacyFallbackCourse->title . ')')
            ->assertSee('2 purchased')
            ->assertDontSee('Other Unpurchased Tutor');

        // Messaging purchased course instructor succeeds (including explicit course_title & instructor_name from clickable card)
        $sendRes = $this->actingAs($this->student, 'web')->post(route('customer.messages.send'), [
            'target'          => 'seller',
            'seller_id'       => $purchasedSeller->id,
            'course_id'       => $purchasedCourse->id,
            'course_title'    => $purchasedCourse->title,
            'instructor_name' => 'Vaibhavi Educator',
            'subject_title'   => 'Syllabus question',
            'message'         => 'Hello educator, please share live session timing.',
        ]);
        $sendRes->assertRedirect();

        $followChatRes = $this->actingAs($this->student, 'web')->get($sendRes->headers->get('Location'));
        $followChatRes->assertStatus(200)
            ->assertSee('Vaibhavi Educator')
            ->assertSee('Syllabus question')
            ->assertSee('Hello educator, please share live session timing.');

        // 3. Live Support JSON submission creates real SupportTicket in DB
        $supportRes = $this->actingAs($this->student, 'web')
            ->postJson(route('customer.messages.send'), [
                'target'  => 'support',
                'subject' => 'Live Support Chat',
                'message' => 'Need help unlocking my course video module.',
            ]);
        $supportRes->assertStatus(200)->assertJsonPath('success', true);
        $this->assertDatabaseHas('support_tickets', [
            'customer_email' => $this->student->email,
            'last_message'   => 'Need help unlocking my course video module.',
        ]);

        // 4. Customer Reviews page (including existing CourseEnrollment) + submit
        $enrolledCourse = \App\Models\Course::create([
            'seller_id' => $purchasedSeller->id,
            'title'     => 'Enrolled Reviewable Course',
            'slug'      => 'enrolled-reviewable-' . uniqid(),
            'category'  => 'Development',
            'price'     => 1499,
            'status'    => 'approved',
        ]);
        \App\Models\CourseEnrollment::create([
            'user_id'     => $this->student->id,
            'course_id'   => $enrolledCourse->id,
            'course_type' => 'catalog',
            'status'      => 'active',
        ]);

        $this->actingAs($this->student, 'web')->get(route('customer.reviews'))
            ->assertStatus(200)
            ->assertSee('custReviewsKpiModal', false)
            ->assertSee('Enrolled Reviewable Course');

        $this->actingAs($this->student, 'web')->post(route('customer.reviews.store'), [
            'review_type' => 'course',
            'item_title'  => 'Python Mastery Bootcamp',
            'rating'      => 5,
            'review_text' => 'Very practical lessons and helpful projects.',
        ])->assertRedirect(route('customer.reviews'));

        $this->assertDatabaseHas('reviews', [
            'user_id'     => $this->student->id,
            'item_title'  => 'Python Mastery Bootcamp',
            'rating'      => 5,
        ]);

        // 5. Saved Businesses toggle + display inside dashboard
        $bizName = 'VCEC Ahmedabad Coaching ' . uniqid();
        $this->actingAs($this->student, 'web')->postJson(route('customer.saved-businesses.toggle'), [
            'business_name' => $bizName,
            'category'      => 'Coaching Institute',
            'city'          => 'Ahmedabad',
            'slug'          => 'vcec-ahmedabad-' . uniqid(),
        ])->assertStatus(200)->assertJsonPath('saved', true);

        $this->actingAs($this->student, 'web')->get(route('customer.saved-businesses'))
            ->assertStatus(200)
            ->assertSee($bizName)
            ->assertSee('savedBizKpiModal', false);
    }

    public function test_customer_unique_id_is_generated_and_shown_in_profile_and_navbar(): void
    {
        $expectedCode = \App\Models\User::formatCustomerCode((int) $this->student->id);

        // Visiting customer profile ensures existing customers have customer_code persisted & shown
        $profileRes = $this->actingAs($this->student, 'web')->get(route('customer.profile'));
        $profileRes->assertStatus(200)
            ->assertSee('Unique Customer ID')
            ->assertSee('Customer ID: ' . $expectedCode)
            ->assertSee('ID: ' . $expectedCode)
            ->assertSee('value="' . $expectedCode . '"', false);

        $this->assertDatabaseHas('users', [
            'id'            => $this->student->id,
            'customer_code' => $expectedCode,
        ]);

        // Also visible on dashboard top navbar + Customer badge under sidebar logo
        $this->actingAs($this->student, 'web')->get(route('customer.dashboard'))
            ->assertStatus(200)
            ->assertSee('>Customer</span>', false)
            ->assertSee($expectedCode);

        // Newly created users automatically receive a persistent Unique Customer ID
        $freshCustomer = \App\Models\User::factory()->create([
            'role'       => 'customer',
            'profession' => 'Student / Learner',
        ]);
        $freshExpected = \App\Models\User::formatCustomerCode((int) $freshCustomer->id);
        $this->assertSame($freshExpected, $freshCustomer->fresh()->customer_code);
        $this->assertDatabaseHas('users', [
            'id'            => $freshCustomer->id,
            'customer_code' => $freshExpected,
        ]);
    }

    public function test_customer_course_player_ratings_and_clickable_my_courses_cards(): void
    {
        $sellerUser = \App\Models\User::factory()->create([
            'name'  => 'Player Review Instructor',
            'email' => 'player_inst_' . uniqid() . '@example.com',
            'role'  => 'seller',
        ]);
        $seller = \App\Models\Seller::create([
            'user_id'             => $sellerUser->id,
            'seller_code'         => 'DC-SELL-TEST-' . strtoupper(uniqid()),
            'account_type'        => \App\Models\Seller::ACCOUNT_TYPE_INDIVIDUAL,
            'seller_status'       => \App\Models\Seller::STATUS_ACTIVE,
            'verification_status' => \App\Models\Seller::VERIFICATION_VERIFIED,
        ]);
        $course = \App\Models\Course::create([
            'seller_id'      => $seller->id,
            'title'          => 'Full Stack Classroom Test Course ' . uniqid(),
            'slug'           => 'full-stack-classroom-' . uniqid(),
            'category'       => 'IT & Software',
            'price'          => 2999,
            'discount_price' => 1999,
            'status'         => 'approved',
        ]);
        $enrollment = \App\Models\CourseEnrollment::create([
            'user_id'          => $this->student->id,
            'course_id'        => $course->id,
            'course_type'      => 'catalog',
            'status'           => 'active',
            'progress_percent' => 25,
            'enrolled_at'      => now(),
        ]);

        try {
            // 1. Visiting player with fallback lesson 999990 shows Ratings & Reviews tab and form
            $playerUrl = route('customer.course.learn', ['courseId' => $course->id, 'lessonId' => 999990]);
            $playerRes = $this->actingAs($this->student, 'web')->get($playerUrl);
            $playerRes->assertStatus(200)
                ->assertSee('Ratings & Reviews', false)
                ->assertSee('Rate & Review', false)
                ->assertSee('playerCourseReviewForm', false)
                ->assertSee('playerStarPicker', false);

            // 2. Submitting a 5-star review saves cleanly and links to course + seller
            $submitRes = $this->actingAs($this->student, 'web')->post(
                route('customer.course.review', ['courseId' => $course->id]),
                [
                    'lesson_id'   => 999990,
                    'rating'      => 5,
                    'review_text' => 'Crystal clear explanations and super helpful hands-on classroom.',
                ]
            );
            $submitRes->assertRedirect($playerUrl . '#reviews');

            $this->assertDatabaseHas('reviews', [
                'user_id'     => $this->student->id,
                'review_type' => 'course',
                'item_id'     => $course->id,
                'seller_id'   => $seller->id,
                'rating'      => 5,
                'status'      => 'approved',
            ]);

            // 3. Updating review updates existing record without duplicating
            $this->actingAs($this->student, 'web')->post(
                route('customer.course.review', ['courseId' => $course->id]),
                [
                    'lesson_id'   => 999990,
                    'rating'      => 4,
                    'review_text' => 'Updated review: great practical modules throughout the course.',
                ]
            )->assertRedirect($playerUrl . '#reviews');

            $this->assertSame(1, \App\Models\Review::where('user_id', $this->student->id)->where('item_id', $course->id)->count());

            $updatedPlayerRes = $this->actingAs($this->student, 'web')->get($playerUrl);
            $updatedPlayerRes->assertStatus(200)
                ->assertSee('Updated review: great practical modules throughout the course.')
                ->assertSee('Update Your Rating & Review')
                ->assertSee('Rated 4★ · Edit Review');

            // 4. Visiting /customer/my-courses renders clickable handlers across all cards
            $myCoursesRes = $this->actingAs($this->student, 'web')->get(route('customer.my-courses'));
            $myCoursesRes->assertStatus(200)
                ->assertSee('data-bs-target="#inProgressCoursesModal"', false)
                ->assertSee('data-bs-target="#completedCoursesModal"', false)
                ->assertSee('data-bs-target="#lecturesWatchedModal"', false)
                ->assertSee('data-bs-target="#certificatesModal"', false)
                ->assertSee('data-card-href="' . route('customer.course.learn', ['courseId' => $course->id, 'lessonId' => 999990]) . '"', false)
                ->assertSee('Rate & Review', false)
                ->assertSee("document.querySelectorAll('[data-card-href]')", false);
        } finally {
            \App\Models\Review::where('user_id', $this->student->id)->where('item_id', $course->id)->delete();
            $enrollment->delete();
            $course->delete();
            $seller->delete();
            $sellerUser->delete();
        }
    }
}
