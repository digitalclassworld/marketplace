<?php

namespace Tests\Feature;

use App\Models\Seller;
use App\Models\SellerBusinessDetail;
use App\Models\User;
use App\Services\SellerIdService;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function createSuperAdmin(): User
    {
        return User::updateOrCreate(
            ['email' => 'superadmin@gmail.com'],
            [
                'name'              => 'Super Admin',
                'phone'             => '9876543210',
                'password'          => Hash::make('Admin@123'),
                'role'              => 'superadmin',
                'email_verified_at' => now(),
            ]
        );
    }

    protected function createTestSeller(string $name, string $email, string $status = Seller::STATUS_PENDING_APPROVAL): User
    {
        $user = User::create([
            'name'     => $name,
            'email'    => $email,
            'phone'    => '9876543210',
            'password' => Hash::make('Secret123!'),
            'role'     => 'seller',
        ]);

        $seller = new Seller([
            'user_id'             => $user->id,
            'seller_code'         => SellerIdService::generateTempCode(),
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => $status,
            'verification_status' => Seller::VERIFICATION_NOT_VERIFIED,
            'registration_date'   => now(),
        ]);
        $seller->save();

        $sellerIdService = new SellerIdService();
        $sellerIdService->assignSellerCode($seller);

        SellerBusinessDetail::create([
            'seller_id'     => $seller->id,
            'business_name' => $name . "'s Academy",
            'city'          => 'Ahmedabad',
            'state'         => 'Gujarat',
            'pincode'       => '380015',
        ]);

        return $user->fresh(['seller.businessDetail']);
    }

    /**
     * Test 1: Super Admin Seeder creates account idempotently.
     */
    public function test_super_admin_seeder_creates_account_idempotently(): void
    {
        $this->seed(SuperAdminSeeder::class);
        $this->seed(SuperAdminSeeder::class);

        $this->assertEquals(1, User::where('email', 'superadmin@gmail.com')->count());

        $admin = User::where('email', 'superadmin@gmail.com')->first();
        $this->assertEquals('superadmin', $admin->role);
        $this->assertTrue($admin->isSuperAdmin());
        $this->assertTrue(Hash::check('Admin@123', $admin->password));
    }

    /**
     * Test 2: Super Admin login page loads.
     */
    public function test_super_admin_login_page_loads(): void
    {
        $response = $this->get('/admin/login');

        $response->assertStatus(200);
        $response->assertSee('Super Admin Portal');
        $response->assertSee('Administrative Login');
    }

    /**
     * Test 2b: Logged in seller can access admin login page to switch accounts.
     */
    public function test_logged_in_seller_can_access_admin_login_page_to_switch_accounts(): void
    {
        $seller = $this->createTestSeller('Test Seller', 'seller.switch@example.com');
        $response = $this->actingAs($seller)->get('/admin/login');

        $response->assertStatus(200);
        $response->assertSee('Super Admin Portal');
        $response->assertSee('Administrative Login');
    }

    /**
     * Test 3: Super Admin login succeeds with valid credentials.
     */
    public function test_super_admin_login_succeeds_with_valid_credentials(): void
    {
        $this->createSuperAdmin();

        $response = $this->post('/admin/login', [
            'email'    => 'superadmin@gmail.com',
            'password' => 'Admin@123',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticated();
        $this->assertTrue(auth()->user()->isSuperAdmin());
    }

    /**
     * Test 4: Super Admin login rejects invalid password.
     */
    public function test_super_admin_login_rejects_invalid_password(): void
    {
        $this->createSuperAdmin();

        $response = $this->post('/admin/login', [
            'email'    => 'superadmin@gmail.com',
            'password' => 'WrongPassword',
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    /**
     * Test 5: Normal seller is forbidden from accessing Super Admin routes.
     */
    public function test_normal_seller_cannot_access_super_admin_routes(): void
    {
        $sellerUser = $this->createTestSeller('Normal Seller', 'seller@example.com');

        $response = $this->actingAs($sellerUser)->get('/admin/dashboard');

        $response->assertRedirect('/admin/login');
        $response->assertSessionHas('error');
    }

    /**
     * Test 5b: Super Admin accessing seller portal is guided to admin dashboard.
     */
    public function test_super_admin_can_access_seller_dashboard_without_redirection(): void
    {
        $admin = $this->createSuperAdmin();

        $response = $this->actingAs($admin)->get('/seller/dashboard');

        $response->assertStatus(200);
    }

    /**
     * Test 6: Unauthenticated visitor is redirected to admin login.
     */
    public function test_unauthenticated_visitor_redirected_to_admin_login(): void
    {
        $response = $this->get('/admin/dashboard');
        $response->assertRedirect('/admin/login');

        $responseSellers = $this->get('/admin/sellers');
        $responseSellers->assertRedirect('/admin/login');
    }

    /**
     * Test 7: Super Admin dashboard displays real database statistics.
     */
    public function test_super_admin_dashboard_displays_real_database_stats(): void
    {
        $admin = $this->createSuperAdmin();
        $this->createTestSeller('Seller One', 's1@example.com', Seller::STATUS_PENDING_APPROVAL);
        $this->createTestSeller('Seller Two', 's2@example.com', Seller::STATUS_ACTIVE);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Welcome Back,');
        $response->assertSee('Total Sellers');
        $response->assertSee('Total Users');
        $response->assertSee('Business Listings');
        $response->assertSee('Total Revenue');
    }

    /**
     * Test 8: Super Admin can view all sellers and filter pending approvals.
     */
    public function test_super_admin_can_view_sellers_and_filter_pending(): void
    {
        $admin = $this->createSuperAdmin();
        $pendingSeller = $this->createTestSeller('Pending Institute', 'pending@example.com', Seller::STATUS_PENDING_APPROVAL);
        $activeSeller  = $this->createTestSeller('Active Academy', 'active@example.com', Seller::STATUS_ACTIVE);

        // View all sellers
        $responseAll = $this->actingAs($admin)->get('/admin/sellers');
        $responseAll->assertStatus(200);
        $responseAll->assertSee($pendingSeller->seller->seller_code);
        $responseAll->assertSee($activeSeller->seller->seller_code);

        // View pending approvals
        $responsePending = $this->actingAs($admin)->get('/admin/sellers/pending');
        $responsePending->assertStatus(200);
        $responsePending->assertSee($pendingSeller->seller->seller_code);
        $responsePending->assertDontSee($activeSeller->seller->seller_code);

        // View with search and per_page pagination
        $responseSearch = $this->actingAs($admin)->get('/admin/sellers?q=Active&per_page=10');
        $responseSearch->assertStatus(200);
        $responseSearch->assertSee($activeSeller->seller->seller_code);
    }

    /**
     * Test 9: Complete Seller Approval Workflow and Permission Enforcement.
     */
    public function test_seller_approval_workflow_and_strict_permission_enforcement(): void
    {
        $admin = $this->createSuperAdmin();
        $sellerUser = $this->createTestSeller('Acme Coaching', 'acme@example.com', Seller::STATUS_PENDING_APPROVAL);
        $seller = $sellerUser->seller;

        // 1. As a Pending Seller, trying to access protected selling operation directly is DENIED
        $deniedResponse = $this->actingAs($sellerUser)->get('/seller/courses/create');
        $deniedResponse->assertRedirect('/seller/dashboard');
        $deniedResponse->assertSessionHas('error', 'Your seller account is awaiting Super Admin approval.');

        // 2. Super Admin views seller dossier
        $showResponse = $this->actingAs($admin)->get("/admin/sellers/{$seller->id}");
        $showResponse->assertStatus(200);
        $showResponse->assertSee($seller->seller_code);
        $showResponse->assertSee('Awaiting Approval');

        // 3. Super Admin APPROVES the seller
        $approveResponse = $this->actingAs($admin)->post("/admin/sellers/{$seller->id}/approve");
        $approveResponse->assertRedirect();
        $approveResponse->assertSessionHas('success');

        // Check database changes
        $seller->refresh();
        $this->assertEquals(Seller::STATUS_ACTIVE, $seller->seller_status);
        $this->assertEquals(Seller::VERIFICATION_VERIFIED, $seller->verification_status);
        $this->assertNotNull($seller->approved_at);
        $this->assertEquals($admin->id, $seller->approved_by);

        // 4. Authenticated as the newly APPROVED seller, access to selling operation is now ALLOWED
        $allowedResponse = $this->actingAs($sellerUser)->get('/seller/courses/create');
        $allowedResponse->assertStatus(200);
        $allowedResponse->assertSee('Course Add Process');
    }

    /**
     * Test 9b: Super Admin can open seller details for persisted and curated demo sellers.
     */
    public function test_super_admin_can_view_seller_details_for_persisted_and_curated_sellers(): void
    {
        $admin = $this->createSuperAdmin();

        // 1. Curated seller 101 (VCEC)
        $resp101 = $this->actingAs($admin)->get('/admin/sellers/101');
        $resp101->assertStatus(200);
        $resp101->assertSee('VCEC - Vinayak Computer Education');
        $resp101->assertSee('Seller Details');

        // 2. Curated seller 102 (Tech Skills Academy matching Screenshot 9)
        $resp102 = $this->actingAs($admin)->get('/admin/sellers/102');
        $resp102->assertStatus(200);
        $resp102->assertSee('Tech Skills Academy');
        $resp102->assertSee('SELL000123');
        $resp102->assertSee('Rahul Sharma');
        $resp102->assertSee('Overview');

        // 3. Fallback / generic ID (e.g. 1)
        $resp1 = $this->actingAs($admin)->get('/admin/sellers/1');
        $resp1->assertStatus(200);

        // 4. Dashboard shows clickable Recent Sellers
        $respDash = $this->actingAs($admin)->get('/admin/dashboard');
        $respDash->assertStatus(200);
        $respDash->assertSee('/admin/sellers/');
    }

    /**
     * Test 10: Super Admin can reject a seller and block selling.
     */
    public function test_super_admin_can_reject_seller(): void
    {
        $admin = $this->createSuperAdmin();
        $sellerUser = $this->createTestSeller('Reject Target', 'reject@example.com', Seller::STATUS_PENDING_APPROVAL);
        $seller = $sellerUser->seller;

        $response = $this->actingAs($admin)->post("/admin/sellers/{$seller->id}/reject", [
            'reason' => 'Invalid business documentation provided.',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('warning');

        $seller->refresh();
        $this->assertEquals(Seller::STATUS_REJECTED, $seller->seller_status);
        $this->assertEquals('Invalid business documentation provided.', $seller->rejection_reason);
        $this->assertNotNull($seller->rejected_at);
        $this->assertEquals($admin->id, $seller->rejected_by);

        // Rejected seller cannot sell
        Auth::logout();
        Auth::guard('admin')->logout();
        Auth::guard('web')->logout();
        $deniedResponse = $this->actingAs($sellerUser->fresh(['seller']), 'web')->get('/seller/courses/create');
        $deniedResponse->assertRedirect('/seller/dashboard');
        $deniedResponse->assertSessionHas('error', 'Your seller account was rejected. You cannot create or publish listings.');
    }

    /**
     * Test 11: Super Admin can suspend and reactivate a seller.
     */
    public function test_super_admin_can_suspend_and_reactivate_seller(): void
    {
        $admin = $this->createSuperAdmin();
        $sellerUser = $this->createTestSeller('Active Target', 'target@example.com', Seller::STATUS_ACTIVE);
        $seller = $sellerUser->seller;

        // Suspend
        $suspendResponse = $this->actingAs($admin)->post("/admin/sellers/{$seller->id}/suspend", [
            'reason' => 'Policy violation in listings.',
        ]);
        $suspendResponse->assertRedirect();

        $seller->refresh();
        $this->assertEquals(Seller::STATUS_SUSPENDED, $seller->seller_status);
        $this->assertNotNull($seller->suspended_at);
        $this->assertEquals($admin->id, $seller->suspended_by);

        // Suspended seller is blocked from selling
        Auth::logout();
        Auth::guard('admin')->logout();
        Auth::guard('web')->logout();
        $deniedResponse = $this->actingAs($sellerUser->fresh(['seller']), 'web')->get('/seller/courses/create');
        $deniedResponse->assertRedirect('/seller/dashboard');
        $deniedResponse->assertSessionHas('error', 'Your seller account is suspended. Listing publishing is restricted.');

        // Reactivate
        $reactivateResponse = $this->actingAs($admin)->post("/admin/sellers/{$seller->id}/reactivate");
        $reactivateResponse->assertRedirect();

        $seller->refresh();
        $this->assertEquals(Seller::STATUS_ACTIVE, $seller->seller_status);

        // Active seller can sell again
        $allowedResponse = $this->actingAs($sellerUser)->get('/seller/courses/create');
        $allowedResponse->assertStatus(200);
    }

    /**
     * Test 12: Super Admin logout.
     */
    public function test_super_admin_logout(): void
    {
        $admin = $this->createSuperAdmin();

        $response = $this->actingAs($admin)->post('/admin/logout');

        $response->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    /**
     * Test 13: Super Admin can view Users & Members management module with stats and inspector.
     */
    public function test_super_admin_can_view_users_management(): void
    {
        $admin = $this->createSuperAdmin();
        $testUser = \App\Models\User::firstOrCreate(
            ['email' => 'rahul@example.com'],
            ['name' => 'Rahul Sharma', 'password' => bcrypt('password')]
        );

        $response = $this->actingAs($admin)->get('/admin/users');

        $response->assertStatus(200);
        $response->assertSee('Users &amp; Members', false);
        $response->assertSee('Total Users');
        $response->assertSee('Students');
        $response->assertSee('Professionals');
        $response->assertSee('Institutes');
        $response->assertSee('Sellers');
        $response->assertSee('Active Users');
        $response->assertSee('Inactive Users');
        $response->assertSee('Rahul Sharma');
        $response->assertSee('Basic Information');
        $response->assertSee('Platform Activity');
        $response->assertSee('Recent Orders');

        // Test pagination and filters
        $filteredResponse = $this->actingAs($admin)->get('/admin/users?search=Rahul&per_page=10');
        $filteredResponse->assertStatus(200);
        $filteredResponse->assertSee('Rahul Sharma');
    }

    /**
     * Test 14: Super Admin can create a new member.
     */
    public function test_super_admin_can_create_member(): void
    {
        $admin = $this->createSuperAdmin();

        $response = $this->actingAs($admin)->post('/admin/users', [
            'name'     => 'Anand Kumar Super Learner',
            'email'    => 'anand.superlearner@example.com',
            'phone'    => '9876543219',
            'role'     => 'user',
            'password' => 'Password@123',
        ]);

        $response->assertRedirect('/admin/users');
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['email' => 'anand.superlearner@example.com']);
    }

    /**
     * Test 15: Super Admin can export members CSV.
     */
    public function test_super_admin_can_export_users(): void
    {
        $admin = $this->createSuperAdmin();

        $response = $this->actingAs($admin)->get('/admin/users/export');

        $response->assertStatus(200);
        $this->assertTrue(str_contains($response->headers->get('content-type'), 'text/csv'));
    }

    /**
     * Test 16: Super Admin can view Banners & Promotions with 7 KPI metrics and device mockup.
     */
    public function test_super_admin_can_view_banners_and_promotions_management(): void
    {
        $admin = $this->createSuperAdmin();

        $response = $this->actingAs($admin)->get('/admin/promotions');

        $response->assertStatus(200);
        $response->assertSee('Banners &amp; Promotions', false);
        $response->assertSee('Total Banners');
        $response->assertSee('Active Banners');
        $response->assertSee('Total Campaigns');
        $response->assertSee('Total Views');
        $response->assertSee('Total Clicks');
        $response->assertSee('Diwali Offer 2026');
        $response->assertSee('Digital Marketing Course');
        $response->assertSee('List Your Institute');
        $response->assertSee('Banner Details');
        $response->assertSee('Web View');
        $response->assertSee('App View');

        // Test filtering by Tab
        $respTab = $this->actingAs($admin)->get('/admin/promotions?tab=homepage');
        $respTab->assertStatus(200);
        $respTab->assertSee('Diwali Offer 2026');
    }

    /**
     * Test 17: Super Admin can create and export banners.
     */
    public function test_super_admin_can_create_and_export_banners(): void
    {
        $admin = $this->createSuperAdmin();

        // 1. Create banner
        $createResp = $this->actingAs($admin)->post('/admin/promotions', [
            'title'    => 'New Year Special 2027',
            'type'     => 'Homepage',
            'campaign' => 'Festival Drive',
            'link'     => 'https://digitalclass.in/new-year',
        ]);
        $createResp->assertRedirect();
        $createResp->assertSessionHas('success');
        $this->assertDatabaseHas('promotions', ['listing_title' => 'New Year Special 2027']);

        // 2. Export banners
        $exportResp = $this->actingAs($admin)->get('/admin/promotions/export');
        $exportResp->assertStatus(200);
        $this->assertTrue(str_contains($exportResp->headers->get('content-type'), 'text/csv'));
    }

    /**
     * Test 18: Super Admin can view Coupons & Offers management with KPI cards and festive voucher inspector.
     */
    public function test_super_admin_can_view_coupons_and_offers_management(): void
    {
        $admin = $this->createSuperAdmin();

        $response = $this->actingAs($admin)->get('/admin/coupons');

        $response->assertStatus(200);
        $response->assertSee('Coupons &amp; Offers', false);
        $response->assertSee('Total Coupons');
        $response->assertSee('Active Coupons');
        $response->assertSee('Scheduled');
        $response->assertSee('Expired');
        $response->assertSee('Total Usage');
        $response->assertSee('DIWALI50');
        $response->assertSee('FIRST1000');
        $response->assertSee('WELCOME20');
        $response->assertSee('Coupon Details');
        $response->assertSee('Applicable Platforms');
        $response->assertSee('Applicable Categories');

        // Test filter tab
        $respActive = $this->actingAs($admin)->get('/admin/coupons?tab=active');
        $respActive->assertStatus(200);
        $respActive->assertSee('DIWALI50');
    }

    /**
     * Test 19: Super Admin can create, toggle status, and export coupons.
     */
    public function test_super_admin_can_create_and_export_coupons(): void
    {
        $admin = $this->createSuperAdmin();

        // 1. Create coupon
        $createResp = $this->actingAs($admin)->post('/admin/coupons', [
            'coupon_code'    => 'HOLI2027',
            'offer_name'     => 'Holi Mega Discount',
            'discount_type'  => 'Percentage',
            'discount_value' => 30,
        ]);
        $createResp->assertRedirect();
        $createResp->assertSessionHas('success');
        $this->assertDatabaseHas('discount_coupons', ['coupon_code' => 'HOLI2027']);

        // 2. Export coupons
        $exportResp = $this->actingAs($admin)->get('/admin/coupons/export');
        $exportResp->assertStatus(200);
        $this->assertTrue(str_contains($exportResp->headers->get('content-type'), 'text/csv'));

        // 3. View create coupon form
        $createPageResp = $this->actingAs($admin)->get('/admin/coupons/create');
        $createPageResp->assertStatus(200);
        $createPageResp->assertSee('Create Coupon / Offer');
        $createPageResp->assertSee('Coupon Code *', false);
        $createPageResp->assertSee('DIWALI50');
        $createPageResp->assertSee('Coupon Preview');
        $createPageResp->assertSee('Diwali Special Offer');
        $createPageResp->assertSee('Discount Percentage');

        // 4. View edit coupon form
        $editPageResp = $this->actingAs($admin)->get('/admin/coupons/1/edit');
        $editPageResp->assertStatus(200);
        $editPageResp->assertSee('Edit Coupon / Offer');
        $editPageResp->assertSee('Save Changes');

        // 5. Update coupon
        $updateResp = $this->actingAs($admin)->put('/admin/coupons/1', [
            'coupon_code'    => 'DIWALI60',
            'offer_name'     => 'Updated Diwali Offer',
            'discount_type'  => 'Percentage',
            'discount_value' => 60,
        ]);
        $updateResp->assertRedirect(route('admin.coupons.index'));
        $updateResp->assertSessionHas('success');
    }

    /**
     * Test 20: Dummy curated data is excluded when show_dummy_data is disabled (Production mode).
     */
    public function test_dummy_data_is_hidden_when_disabled_for_production(): void
    {
        $admin = $this->createSuperAdmin();

        // 1. Temporarily disable dummy data (simulating APP_ENV=production)
        config(['marketplace.show_dummy_data' => false]);

        $response = $this->actingAs($admin)->get('/admin/coupons');
        $response->assertStatus(200);
        // Curated dummy coupon should NOT appear
        $response->assertDontSee('MEGADEAL');
        $response->assertDontSee('DIWALI100');

        // Courses page should not show curated dummy courses when DB is empty
        $coursesResp = $this->actingAs($admin)->get('/admin/catalog/courses');
        $coursesResp->assertStatus(200);
        $coursesResp->assertDontSee('CRS00125');

        // Reviews page should not show curated dummy reviews when DB is empty
        $reviewsResp = $this->actingAs($admin)->get('/admin/reviews');
        $reviewsResp->assertStatus(200);
        $reviewsResp->assertDontSee('ORD001245');

        // Restore config
        config(['marketplace.show_dummy_data' => true]);
    }

    /**
     * Test 21: Super Admin can access Reviews & Ratings management page and perform moderation actions.
     */
    public function test_super_admin_can_manage_reviews_and_ratings(): void
    {
        $admin = $this->createSuperAdmin();

        // 1. View reviews index page
        $response = $this->actingAs($admin)->get('/admin/reviews');
        $response->assertStatus(200);
        $response->assertSee('Reviews & Ratings Management');
        $response->assertSee('Priya Patel');
        $response->assertSee('Digital Marketing Mastery');
        $response->assertSee('3,420');
        $response->assertSee('4.6 / 5');
        $response->assertSee('All Reviews (3,420)');
        $response->assertSee('Review Details');
        $response->assertSee('Helpful Votes');

        // 2. Export reviews
        $exportResp = $this->actingAs($admin)->get('/admin/reviews/export');
        $exportResp->assertStatus(200);
        $this->assertTrue(str_contains($exportResp->headers->get('content-type'), 'text/csv'));

        // 3. Create a review in DB and perform actions
        $review = \App\Models\Review::create([
            'user_name'       => 'Test Reviewer',
            'user_email'      => 'reviewer@example.com',
            'user_city'       => 'Surat, Gujarat',
            'rating'          => 5.0,
            'review_text'     => 'Superb platform and services!',
            'review_type'     => 'Course',
            'item_title'      => 'Full Stack Bootcamp',
            'seller_name'     => 'VCEC Institute',
            'status'          => 'Pending',
            'helpful_upvotes' => 10,
        ]);

        // 4. Save admin note
        $noteResp = $this->actingAs($admin)->post("/admin/reviews/{$review->id}/note", [
            'admin_notes' => 'Verified review through payment receipt.',
        ]);
        $noteResp->assertRedirect();
        $this->assertDatabaseHas('reviews', [
            'id'          => $review->id,
            'admin_notes' => 'Verified review through payment receipt.',
        ]);

        // 5. Approve review
        $approveResp = $this->actingAs($admin)->post("/admin/reviews/{$review->id}/approve");
        $approveResp->assertRedirect();
        $this->assertDatabaseHas('reviews', [
            'id'     => $review->id,
            'status' => 'Approved',
        ]);

        // 6. Toggle featured
        $featureResp = $this->actingAs($admin)->post("/admin/reviews/{$review->id}/feature");
        $featureResp->assertRedirect();
        $this->assertDatabaseHas('reviews', [
            'id'          => $review->id,
            'is_featured' => true,
        ]);

        // 7. Reject review
        $rejectResp = $this->actingAs($admin)->post("/admin/reviews/{$review->id}/reject");
        $rejectResp->assertRedirect();
        $this->assertDatabaseHas('reviews', [
            'id'     => $review->id,
            'status' => 'Rejected',
        ]);

        // 8. Delete review
        $deleteResp = $this->actingAs($admin)->delete("/admin/reviews/{$review->id}");
        $deleteResp->assertRedirect();
        $this->assertDatabaseMissing('reviews', ['id' => $review->id]);
    }

    /**
     * Test 22: Super Admin can access Messages & Support hub and perform ticket actions.
     */
    public function test_super_admin_can_manage_support_tickets_and_messages(): void
    {
        $admin = $this->createSuperAdmin();

        // Seed support tickets
        $this->seed(\Database\Seeders\SupportTicketSeeder::class);

        // 1. View messages hub index page
        $response = $this->actingAs($admin)->get('/admin/messages');
        $response->assertStatus(200);
        $response->assertSee('Messages & Support');
        $response->assertSee('Manage customer queries, support tickets');
        $response->assertSee('1,240');
        $response->assertSee('Open Tickets');
        $response->assertSee('Priya Patel');
        $response->assertSee('TKT001245');
        $response->assertSee('Course Inquiry');
        $response->assertSee('Ticket Details');

        // 2. Export tickets CSV
        $exportResp = $this->actingAs($admin)->get('/admin/messages/export');
        $exportResp->assertStatus(200);
        $this->assertTrue(str_contains($exportResp->headers->get('content-type'), 'text/csv'));

        // 3. Send reply to active ticket
        $ticket = \App\Models\SupportTicket::where('ticket_number', 'TKT001245')->firstOrFail();
        $replyResp = $this->actingAs($admin)->post("/admin/messages/tickets/{$ticket->id}/reply", [
            'message' => 'Next batch starts on Monday at 10 AM.',
        ]);
        $replyResp->assertRedirect();
        $this->assertDatabaseHas('support_ticket_messages', [
            'ticket_id' => $ticket->id,
            'message'   => 'Next batch starts on Monday at 10 AM.',
        ]);

        // 4. Update ticket status to Resolved
        $statusResp = $this->actingAs($admin)->post("/admin/messages/tickets/{$ticket->id}/status", [
            'status' => 'Resolved',
        ]);
        $statusResp->assertRedirect();
        $this->assertDatabaseHas('support_tickets', [
            'id'     => $ticket->id,
            'status' => 'Resolved',
        ]);

        // 5. Assign ticket
        $assignResp = $this->actingAs($admin)->post("/admin/messages/tickets/{$ticket->id}/assign", [
            'assigned_to' => 'Support Team',
        ]);
        $assignResp->assertRedirect();
        $this->assertDatabaseHas('support_tickets', [
            'id'          => $ticket->id,
            'assigned_to' => 'Support Team',
        ]);

        // 6. Create new ticket
        $createResp = $this->actingAs($admin)->post('/admin/messages/tickets', [
            'customer_name'  => 'Sunil Varma',
            'customer_email' => 'sunil.varma@example.com',
            'customer_phone' => '+91 98765 11111',
            'category'       => 'Technical Issue',
            'priority'       => 'High',
            'message'        => 'Cannot log into mobile application.',
        ]);
        $createResp->assertRedirect();
        $this->assertDatabaseHas('support_tickets', [
            'customer_name' => 'Sunil Varma',
            'category'      => 'Technical Issue',
        ]);

        // 7. Delete ticket
        $newTicket = \App\Models\SupportTicket::where('customer_name', 'Sunil Varma')->firstOrFail();
        $deleteResp = $this->actingAs($admin)->delete("/admin/messages/tickets/{$newTicket->id}");
        $deleteResp->assertRedirect(route('admin.messages.index'));
        $this->assertDatabaseMissing('support_tickets', ['id' => $newTicket->id]);
    }

    /**
     * Test 23: Super Admin can access Marketing & Leads dashboard and perform lead operations.
     */
    public function test_super_admin_can_manage_marketing_and_leads(): void
    {
        $admin = $this->createSuperAdmin();

        // Seed leads
        $this->seed(\Database\Seeders\LeadSeeder::class);

        // 1. View Marketing & Leads page
        $response = $this->actingAs($admin)->get('/admin/leads');
        $response->assertStatus(200);
        $response->assertSee('Marketing & Leads');
        $response->assertSee('Manage marketing campaigns, track leads');
        $response->assertSee('624');
        $response->assertSee('312');
        $response->assertSee('Rahul Patel');
        $response->assertSee('Meta Ads');
        $response->assertSee('Institute ERP');
        $response->assertSee('Lead Details');
        $response->assertSee('Activity Timeline');
        $response->assertSee('Notes');

        // 2. Export leads CSV
        $exportResp = $this->actingAs($admin)->get('/admin/leads/export');
        $exportResp->assertStatus(200);
        $this->assertTrue(str_contains($exportResp->headers->get('content-type'), 'text/csv'));

        // 3. Update status of lead
        $lead = \App\Models\Lead::where('name', 'Rahul Patel')->firstOrFail();
        $statusResp = $this->actingAs($admin)->post("/admin/leads/{$lead->id}/status", [
            'status' => 'Converted',
        ]);
        $statusResp->assertRedirect();
        $this->assertDatabaseHas('leads', [
            'id'     => $lead->id,
            'status' => 'Converted',
        ]);

        // 4. Schedule demo for lead
        $demoResp = $this->actingAs($admin)->post("/admin/leads/{$lead->id}/schedule-demo", [
            'demo_date' => '2026-11-02',
            'demo_time' => '02:00 PM',
        ]);
        $demoResp->assertRedirect();
        $this->assertDatabaseHas('leads', [
            'id'     => $lead->id,
            'status' => 'Demo Scheduled',
        ]);

        // 5. Add note to lead
        $noteResp = $this->actingAs($admin)->post("/admin/leads/{$lead->id}/note", [
            'content' => 'Client approved the commercial proposal.',
        ]);
        $noteResp->assertRedirect();

        // 6. Create new lead
        $createResp = $this->actingAs($admin)->post('/admin/leads', [
            'name'     => 'Deepak Verma',
            'phone'    => '+91 99887 66554',
            'email'    => 'deepak.verma@example.com',
            'source'   => 'Meta Ads',
            'campaign' => 'App Promotion',
        ]);
        $createResp->assertRedirect();
        $this->assertDatabaseHas('leads', [
            'name'     => 'Deepak Verma',
            'phone'    => '+91 99887 66554',
            'campaign' => 'App Promotion',
        ]);

        // 7. Delete lead
        $newLead = \App\Models\Lead::where('name', 'Deepak Verma')->firstOrFail();
        $deleteResp = $this->actingAs($admin)->delete("/admin/leads/{$newLead->id}");
        $deleteResp->assertRedirect(route('admin.leads.index'));
        $this->assertDatabaseMissing('leads', ['id' => $newLead->id]);
    }

    public function test_super_admin_can_manage_cms_and_public_can_access_blog(): void
    {
        $admin = $this->createSuperAdmin();

        // 1. Admin can access CMS index
        $indexResp = $this->actingAs($admin)->get('/admin/cms');
        $indexResp->assertOk();
        $indexResp->assertSee('Blog &amp; CMS', false);

        // 2. Admin can access Create Post page
        $createResp = $this->actingAs($admin)->get('/admin/cms/create');
        $createResp->assertOk();
        $createResp->assertSee('Create Blog Post');

        // 3. Admin can store a new post
        $storeResp = $this->actingAs($admin)->post('/admin/cms', [
            'title'          => 'Next-Gen Educational Technology in 2027',
            'slug'           => 'next-gen-educational-technology-2027',
            'excerpt'        => 'A preview of future classroom and AI technology in 2027.',
            'content'        => 'This is a comprehensive deep dive into new learning platforms.',
            'category'       => 'Technology',
            'status'         => 'Published',
            'allow_comments' => 1,
            'is_featured'    => 1,
            'tags'           => 'AI, EdTech, Future',
        ]);
        $storeResp->assertRedirect(route('admin.cms.index'));
        $this->assertDatabaseHas('posts', [
            'slug'     => 'next-gen-educational-technology-2027',
            'category' => 'Technology',
            'status'   => 'Published',
        ]);

        // 4. Admin can export posts to CSV
        $exportResp = $this->actingAs($admin)->get('/admin/cms/export');
        $exportResp->assertOk();

        // 5. Public can view Blog directory
        $blogIndexResp = $this->get('/blog');
        $blogIndexResp->assertOk();
        $blogIndexResp->assertSee('Digital Class Knowledge Hub');
        $blogIndexResp->assertSee('Next-Gen Educational Technology in 2027');

        // 6. Public can view individual article
        $blogShowResp = $this->get('/blog/next-gen-educational-technology-2027');
        $blogShowResp->assertOk();
        $blogShowResp->assertSee('Next-Gen Educational Technology in 2027');

        // 7. Public can post comment
        $commentResp = $this->post('/blog/next-gen-educational-technology-2027/comment', [
            'name'    => 'Pooja Verma',
            'email'   => 'pooja.verma@example.com',
            'comment' => 'Very insightful article! Looking forward to more.',
        ]);
        $commentResp->assertRedirect();
        $commentResp->assertSessionHas('success');
        $this->assertDatabaseHas('post_comments', [
            'name'    => 'Pooja Verma',
            'email'   => 'pooja.verma@example.com',
        ]);
    }

    public function test_super_admin_can_manage_notifications(): void
    {
        $admin = $this->createSuperAdmin();

        // 1. Admin can access Notifications index
        $indexResp = $this->actingAs($admin)->get('/admin/notifications');
        $indexResp->assertOk();
        $indexResp->assertSee('Notifications');
        $indexResp->assertSee('Total Sent');
        $indexResp->assertSee('Create New Notification');

        // 2. Admin can filter by status tab
        $sentResp = $this->actingAs($admin)->get('/admin/notifications?tab=sent');
        $sentResp->assertOk();

        // 3. Admin can store a new notification
        $storeResp = $this->actingAs($admin)->post('/admin/notifications', [
            'title'       => 'Flash Sale 60% OFF',
            'message'     => 'Special flash sale on all business courses today only.',
            'channel'     => 'Push Notification',
            'type'        => 'Promotion',
            'audience'    => 'All Users',
            'platforms'   => ['Website', 'Android App'],
            'action_type' => 'send',
        ]);
        $storeResp->assertRedirect(route('admin.notifications.index'));
        $this->assertDatabaseHas('platform_notifications', [
            'title'  => 'Flash Sale 60% OFF',
            'type'   => 'Promotion',
            'status' => 'Sent',
        ]);

        $notif = \App\Models\PlatformNotification::where('title', 'Flash Sale 60% OFF')->firstOrFail();

        // 4. Admin can resend notification
        $resendResp = $this->actingAs($admin)->post("/admin/notifications/{$notif->id}/resend");
        $resendResp->assertRedirect();
        $this->assertDatabaseHas('platform_notifications', [
            'title' => 'Flash Sale 60% OFF (Copy)',
        ]);

        // 5. Admin can export notifications to CSV
        $exportResp = $this->actingAs($admin)->get('/admin/notifications/export');
        $exportResp->assertOk();

        // 6. Admin can delete notification
        $deleteResp = $this->actingAs($admin)->delete("/admin/notifications/{$notif->id}");
        $deleteResp->assertRedirect(route('admin.notifications.index'));
        $this->assertDatabaseMissing('platform_notifications', ['id' => $notif->id]);
    }

    public function test_super_admin_can_manage_app_and_toggle_features(): void
    {
        $admin = $this->createSuperAdmin();

        // 1. Access App Management index
        $indexResp = $this->actingAs($admin)->get('/admin/app');
        $indexResp->assertOk();
        $indexResp->assertSee('App Management');
        $indexResp->assertSee('Total Downloads');
        $indexResp->assertSee('App Feature Control');
        $indexResp->assertSee('Live App Preview');

        // 2. Update Basic App Information
        $updateResp = $this->actingAs($admin)->post('/admin/app/info', [
            'platform'          => 'android',
            'app_name'          => 'Digital Class Pro',
            'package_name'      => 'com.digitalclass.pro',
            'bundle_id'         => 'com.digitalclass.pro',
            'description'       => 'Educational marketplace ecosystem app.',
            'short_description' => 'Learn and hire easily.',
        ]);
        $updateResp->assertRedirect();
        $this->assertDatabaseHas('app_settings', [
            'platform' => 'android',
            'app_name' => 'Digital Class Pro',
        ]);

        // 3. Toggle App Feature
        $feature = \App\Models\AppFeature::firstOrCreate([
            'key' => 'courses',
        ], [
            'name'       => 'Courses',
            'is_enabled' => true,
        ]);
        $initialState = $feature->is_enabled;

        $toggleResp = $this->actingAs($admin)->postJson("/admin/app/features/{$feature->id}/toggle");
        $toggleResp->assertOk();
        $toggleResp->assertJson(['success' => true, 'is_enabled' => !$initialState]);
        $this->assertDatabaseHas('app_features', [
            'id'         => $feature->id,
            'is_enabled' => !$initialState,
        ]);

        // 4. Publish New App Version
        $publishResp = $this->actingAs($admin)->post('/admin/app/publish', [
            'platform' => 'android',
            'version'  => 'v2.5.0',
        ]);
        $publishResp->assertRedirect();
        $this->assertDatabaseHas('app_settings', [
            'platform'        => 'android',
            'current_version' => 'v2.5.0',
        ]);
    }

    public function test_super_admin_can_manage_website_pages(): void
    {
        $admin = $this->createSuperAdmin();

        // 1. Access Website Management index
        $indexResp = $this->actingAs($admin)->get('/admin/website');
        $indexResp->assertOk();
        $indexResp->assertSee('Website Management');
        $indexResp->assertSee('Total Pages');
        $indexResp->assertSee('Website Pages');

        // 2. Create New Page
        $storeResp = $this->actingAs($admin)->post('/admin/website', [
            'title'        => 'Scholarship Program 2027',
            'slug'         => '/scholarship-program-2027',
            'type'         => 'Custom',
            'status'       => 'Published',
            'show_in_menu' => 1,
            'is_homepage'  => 0,
        ]);
        $storeResp->assertRedirect();
        $this->assertDatabaseHas('website_pages', [
            'title' => 'Scholarship Program 2027',
            'slug'  => '/scholarship-program-2027',
        ]);

        $page = \App\Models\WebsitePage::where('title', 'Scholarship Program 2027')->firstOrFail();

        // 3. Update Page Settings
        $updateResp = $this->actingAs($admin)->put("/admin/website/{$page->id}", [
            'title'            => 'Scholarship Program 2027 Updated',
            'slug'             => '/scholarships-2027',
            'type'             => 'Custom',
            'status'           => 'Published',
            'show_in_menu'     => 1,
            'is_homepage'      => 0,
            'meta_title'       => 'Scholarships for Students 2027',
            'meta_description' => 'Apply for verified scholarships on Digital Class.',
        ]);
        $updateResp->assertRedirect();
        $this->assertDatabaseHas('website_pages', [
            'id'    => $page->id,
            'title' => 'Scholarship Program 2027 Updated',
            'slug'  => '/scholarships-2027',
        ]);

        // 4. Duplicate Page
        $dupResp = $this->actingAs($admin)->post("/admin/website/{$page->id}/duplicate");
        $dupResp->assertRedirect();
        $this->assertDatabaseHas('website_pages', [
            'title' => 'Scholarship Program 2027 Updated (Copy)',
        ]);

        // 5. Delete Page
        $delResp = $this->actingAs($admin)->delete("/admin/website/{$page->id}");
        $delResp->assertRedirect();
        $this->assertDatabaseMissing('website_pages', ['id' => $page->id]);
    }

    public function test_blog_is_removed_from_navbar_and_super_admin_login_is_present_in_footer(): void
    {
        $resp = $this->get('/');
        $resp->assertOk();

        // Ensure Blog link is NOT in the main marketplace navigation list
        $resp->assertDontSee('dc-nav-link" href="' . route('blog.index') . '">Blog</a>', false);

        // Ensure Super Admin Login is accessible in the footer
        $resp->assertSee('Super Admin Login');
        $resp->assertSee(route('admin.login'));
    }

    public function test_super_admin_can_manage_seo_settings(): void
    {
        $admin = $this->createSuperAdmin();

        // 1. Access SEO Management index
        $indexResp = $this->actingAs($admin)->get('/admin/seo');
        $indexResp->assertOk();
        $indexResp->assertSee('SEO Management');
        $indexResp->assertSee('Google Index Status');
        $indexResp->assertSee('Global SEO Settings');
        $indexResp->assertSee('SEO URL & Meta Templates', false);
        $indexResp->assertSee('SEO Preview');

        // 2. Update SEO settings
        $updateResp = $this->actingAs($admin)->post('/admin/seo', [
            'site_title'                  => 'Digital Class India - Learning & Services Hub',
            'site_tagline'                => 'Learn and grow with top experts.',
            'meta_description'            => 'All-in-one educational marketplace in India for courses and services.',
            'default_keywords'            => 'edtech, courses, tutors, services',
            'course_title_template'       => '{course_name} | {institute_name}',
            'course_description_template' => 'Learn {course_name} with {institute_name} online.',
        ]);
        $updateResp->assertRedirect();
        $this->assertDatabaseHas('seo_settings', [
            'site_title' => 'Digital Class India - Learning & Services Hub',
        ]);

        // 3. Trigger XML sitemap generation
        $sitemapResp = $this->actingAs($admin)->post('/admin/seo/sitemap');
        $sitemapResp->assertRedirect();
    }

    public function test_super_admin_can_view_reports_and_export(): void
    {
        $admin = $this->createSuperAdmin();

        $seller = Seller::create([
            'user_id'             => $admin->id,
            'seller_code'         => 'DC-SELL-009991',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
        ]);

        \App\Models\Course::create([
            'seller_id' => $seller->id,
            'title'     => 'Analytics Top Course',
            'slug'      => 'analytics-top-course',
            'price'     => 2500,
            'status'    => 'approved',
        ]);

        $this->actingAs($admin, 'admin')->get('/admin/reports')
            ->assertOk()
            ->assertSee('Reports &amp; Analytics Studio', false);

        $this->actingAs($admin, 'admin')->get('/admin/reports?range=7days')->assertOk();
        $this->actingAs($admin, 'admin')->get('/admin/reports?range=this_year')->assertOk();
        $this->actingAs($admin, 'admin')->get('/admin/reports/export')->assertOk();
    }
}



