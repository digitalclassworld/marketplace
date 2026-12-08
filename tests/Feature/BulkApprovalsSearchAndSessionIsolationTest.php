<?php

namespace Tests\Feature;

use App\Models\BusinessListing;
use App\Models\Course;
use App\Models\Order;
use App\Models\Product;
use App\Models\Seller;
use App\Models\SellerBusinessDetail;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BulkApprovalsSearchAndSessionIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_and_seller_sessions_stay_isolated_in_parallel_tabs(): void
    {
        $customer = User::create([
            'name'     => 'Vaibhavi Shah Customer',
            'email'    => 'vaibhavi.tab@example.com',
            'phone'    => '9876500001',
            'role'     => 'customer',
            'password' => Hash::make('Pass1234!'),
        ]);

        $sellerUser = User::create([
            'name'     => 'Savita Maheswari Seller',
            'email'    => 'savita.tab@example.com',
            'phone'    => '9876500002',
            'role'     => 'seller',
            'password' => Hash::make('Pass1234!'),
        ]);
        $seller = Seller::create([
            'user_id'             => $sellerUser->id,
            'seller_code'         => 'DC-SELL-777001',
            'store_name'          => 'Savita Academy Tab',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
        ]);
        SellerBusinessDetail::create([
            'seller_id'     => $seller->id,
            'business_name' => 'Savita Academy Tab',
            'city'          => 'Ahmedabad',
        ]);

        // 1. Login as Customer in Tab 1
        $this->post(route('login.submit'), [
            'email'    => $customer->email,
            'password' => 'Pass1234!',
        ])->assertRedirect();

        $this->get(route('customer.dashboard'))
            ->assertStatus(200)
            ->assertSee('Vaibhavi Shah Customer');

        // 2. Login as Seller in Tab 2 (shared browser session)
        $this->post(route('seller.login.submit'), [
            'login'    => $sellerUser->email,
            'password' => 'Pass1234!',
        ])->assertRedirect(route('seller.dashboard'));

        $this->get(route('seller.dashboard'))
            ->assertStatus(200)
            ->assertSee('Savita Maheswari Seller');

        // 3. Reload Tab 1 (Customer dashboard & profile) — MUST stay Vaibhavi Shah Customer!
        $this->get(route('customer.dashboard'))
            ->assertStatus(200)
            ->assertSee('Vaibhavi Shah Customer');

        $this->get(route('customer.profile'))
            ->assertStatus(200)
            ->assertSee('Vaibhavi Shah Customer')
            ->assertSee($customer->email)
            ->assertDontSee('Savita Maheswari Seller');

        // 4. Reload Tab 2 (Seller) — MUST still show Savita Maheswari Seller!
        $this->get(route('seller.dashboard'))
            ->assertStatus(200)
            ->assertSee('Savita Maheswari Seller');

        // 5. Seller logs out in Tab 2 — Tab 1 Customer remains logged in!
        $this->post(route('seller.logout'))->assertRedirect(route('seller.login'));
        $this->get(route('customer.dashboard'))
            ->assertStatus(200)
            ->assertSee('Vaibhavi Shah Customer');
    }

    public function test_bulk_approve_works_for_selected_and_all_pending_items(): void
    {
        $admin = User::create([
            'name'     => 'Super Admin',
            'email'    => 'admin.bulk@digitalclassworld.in',
            'role'     => 'superadmin',
            'password' => Hash::make('Admin123!'),
        ]);

        $sellerUser = User::create([
            'name'     => 'Pending Applicant',
            'email'    => 'pending.seller@example.com',
            'role'     => 'seller',
            'password' => Hash::make('Pass123!'),
        ]);
        $pendingSeller = Seller::create([
            'user_id'             => $sellerUser->id,
            'seller_code'         => 'DC-SELL-888001',
            'store_name'          => 'Pending Hub',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_PENDING_APPROVAL,
            'verification_status' => Seller::VERIFICATION_NOT_VERIFIED,
            'registration_date'   => now(),
        ]);

        $course = Course::create([
            'seller_id' => $pendingSeller->id,
            'title'     => 'Pending Course One',
            'slug'      => 'pending-course-one-' . uniqid(),
            'category'  => 'Marketing',
            'price'     => 999,
            'status'    => 'pending',
        ]);
        $service = Service::create([
            'seller_id' => $pendingSeller->id,
            'title'     => 'Pending Service One',
            'slug'      => 'pending-service-one-' . uniqid(),
            'category'  => 'Design',
            'price'     => 1499,
            'status'    => 'pending',
        ]);
        $product = Product::create([
            'seller_id' => $pendingSeller->id,
            'title'     => 'Pending Product One',
            'slug'      => 'pending-product-one-' . uniqid(),
            'category'  => 'Accessories',
            'price'     => 499,
            'status'    => 'pending',
        ]);
        $listing1 = BusinessListing::create([
            'seller_id'     => $pendingSeller->id,
            'business_name' => 'Pending Business Alpha',
            'slug'          => 'pending-business-alpha-' . uniqid(),
            'category'      => 'Coaching',
            'city'          => 'Ahmedabad',
            'status'        => 'pending',
        ]);
        $listing2 = BusinessListing::create([
            'seller_id'     => $pendingSeller->id,
            'business_name' => 'Pending Business Beta',
            'slug'          => 'pending-business-beta-' . uniqid(),
            'category'      => 'Coaching',
            'city'          => 'Surat',
            'status'        => 'pending',
        ]);

        // Dashboard Pending Approvals Central renders Bulk Approve buttons
        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee('approvals/bulk-approve', false)
            ->assertSee('Bulk Approve All');

        // Catalog pages show checkboxes + bulk approve controls
        $this->actingAs($admin, 'admin')
            ->get(route('admin.catalog.listings'))
            ->assertStatus(200)
            ->assertSee('bulk-row-check-listings', false)
            ->assertSee('Approve All Pending');

        // 1. Bulk approve only selected listing #1
        $this->actingAs($admin, 'admin')
            ->post(route('admin.approvals.bulk-approve'), [
                'entity' => 'listings',
                'mode'   => 'selected',
                'ids'    => [$listing1->id],
            ])->assertRedirect();

        $this->assertSame('approved', $listing1->fresh()->status);
        $this->assertSame('pending', $listing2->fresh()->status);

        // 2. Bulk approve ALL pending across all entities
        $this->actingAs($admin, 'admin')
            ->post(route('admin.approvals.bulk-approve'), [
                'entity' => 'all',
                'mode'   => 'all_pending',
            ])->assertRedirect();

        $this->assertSame(Seller::STATUS_ACTIVE, $pendingSeller->fresh()->seller_status);
        $this->assertSame('approved', $course->fresh()->status);
        $this->assertSame('approved', $service->fresh()->status);
        $this->assertSame('approved', $product->fresh()->status);
        $this->assertSame('approved', $listing2->fresh()->status);
    }

    public function test_admin_sellers_users_catalog_and_orders_search_and_filters_work(): void
    {
        $admin = User::create([
            'name'     => 'Super Admin',
            'email'    => 'admin.search@digitalclassworld.in',
            'role'     => 'superadmin',
            'password' => Hash::make('Admin123!'),
        ]);

        $suratSellerUser = User::create([
            'name'     => 'Surat Mentor',
            'email'    => 'surat.mentor@example.com',
            'phone'    => '9898011111',
            'city'     => 'Surat',
            'role'     => 'seller',
            'password' => Hash::make('Pass123!'),
        ]);
        $suratSeller = Seller::create([
            'user_id'             => $suratSellerUser->id,
            'seller_code'         => 'DC-SELL-555111',
            'store_name'          => 'Diamond City Academy',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
        ]);
        SellerBusinessDetail::create([
            'seller_id'     => $suratSeller->id,
            'business_name' => 'Diamond City Academy',
            'city'          => 'Surat',
        ]);

        $puneSellerUser = User::create([
            'name'     => 'Pune Tutor',
            'email'    => 'pune.tutor@example.com',
            'phone'    => '9898022222',
            'city'     => 'Pune',
            'role'     => 'seller',
            'password' => Hash::make('Pass123!'),
        ]);
        $puneSeller = Seller::create([
            'user_id'             => $puneSellerUser->id,
            'seller_code'         => 'DC-SELL-555222',
            'store_name'          => 'Sahyadri Skills Hub',
            'account_type'        => Seller::ACCOUNT_TYPE_INDIVIDUAL,
            'seller_status'       => Seller::STATUS_PENDING_APPROVAL,
            'verification_status' => Seller::VERIFICATION_NOT_VERIFIED,
            'registration_date'   => now(),
        ]);
        SellerBusinessDetail::create([
            'seller_id'     => $puneSeller->id,
            'business_name' => 'Sahyadri Skills Hub',
            'city'          => 'Pune',
        ]);

        // Admin Sellers search by store_name & filter by location/status
        $this->actingAs($admin, 'admin')
            ->get(route('admin.sellers.index', ['q' => 'Diamond City']))
            ->assertStatus(200)
            ->assertSee('Diamond City Academy')
            ->assertDontSee('Sahyadri Skills Hub');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.sellers.index', ['status' => 'pending', 'location' => 'Pune']))
            ->assertStatus(200)
            ->assertSee('Sahyadri Skills Hub')
            ->assertDontSee('Diamond City Academy');

        // Admin Users search by store name / seller code & filter by location
        $this->actingAs($admin, 'admin')
            ->get(route('admin.users.index', ['search' => 'Diamond City']))
            ->assertStatus(200)
            ->assertSee('Surat Mentor')
            ->assertDontSee('Pune Tutor');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.users.index', ['location' => 'Pune', 'status' => 'Pending']))
            ->assertStatus(200)
            ->assertSee('Pune Tutor')
            ->assertDontSee('Surat Mentor');

        // Admin Orders search supports ?q= parameter from global header search bar
        Order::create([
            'seller_id'      => $suratSeller->id,
            'order_number'   => '#DC-UNIQUE-901',
            'customer_name'  => 'Kiran Patel',
            'customer_email' => 'kiran.patel@example.com',
            'order_type'     => 'Course',
            'item_title'     => 'Diamond Course',
            'amount'         => 1200,
            'subtotal'       => 1200,
            'status'         => 'completed',
            'placed_at'      => now(),
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.index', ['q' => 'DC-UNIQUE-901']))
            ->assertStatus(200)
            ->assertSee('Kiran Patel');
    }
}
