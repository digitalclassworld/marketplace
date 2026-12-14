<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Seller;
use App\Models\SellerBusinessDetail;
use App\Models\User;
use App\Services\SellerIdService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminSellersKpiPopupTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        return User::create([
            'name'              => 'Super Admin Sellers',
            'email'             => 'admin.sellers@digitalclass.test',
            'password'          => Hash::make('AdminPass123!'),
            'role'              => 'admin',
            'email_verified_at' => now(),
        ]);
    }

    private function createSellerWithStatus(string $name, string $status, string $city = 'Ahmedabad'): array
    {
        $user = User::create([
            'name'     => $name,
            'email'    => strtolower(str_replace(' ', '.', $name)) . '@example.com',
            'phone'    => '9876543210',
            'password' => Hash::make('Secret123!'),
            'role'     => 'seller',
            'city'     => $city,
        ]);

        $seller = Seller::create([
            'user_id'             => $user->id,
            'seller_code'         => SellerIdService::generateTempCode(),
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => $status,
            'verification_status' => $status === Seller::STATUS_ACTIVE ? Seller::VERIFICATION_VERIFIED : Seller::VERIFICATION_NOT_VERIFIED,
            'registration_date'   => now(),
        ]);

        SellerBusinessDetail::create([
            'seller_id'     => $seller->id,
            'business_name' => $name . ' Store',
            'city'          => $city,
            'state'         => 'Gujarat',
        ]);

        return [$user, $seller->fresh('businessDetail')];
    }

    public function test_all_six_seller_kpi_cards_are_clickable_and_return_related_popup_data(): void
    {
        $admin = $this->createSuperAdmin();

        [, $activeSeller] = $this->createSellerWithStatus('Active Academy', Seller::STATUS_ACTIVE, 'Surat');
        [, $pendingSeller] = $this->createSellerWithStatus('Pending Institute', Seller::STATUS_PENDING_APPROVAL, 'Vadodara');
        [, $suspendedSeller] = $this->createSellerWithStatus('Suspended Center', Seller::STATUS_SUSPENDED, 'Rajkot');

        Order::create([
            'order_number'   => 'ORD-KPI-001',
            'order_type'     => 'course',
            'item_title'     => 'Laravel Pro Bootcamp',
            'amount'         => 2000.00,
            'customer_name'  => 'Test Buyer',
            'customer_email' => 'buyer@example.com',
            'seller_id'      => $activeSeller->id,
            'status'         => 'completed',
            'placed_at'      => now(),
        ]);

        // 1. Page renders clickable KPI cards & modal markup
        $page = $this->actingAs($admin)->get('/admin/sellers');
        $page->assertOk()
            ->assertSee("openSellersKpiModal('all')", false)
            ->assertSee("openSellersKpiModal('active')", false)
            ->assertSee("openSellersKpiModal('pending')", false)
            ->assertSee("openSellersKpiModal('suspended')", false)
            ->assertSee("openSellersKpiModal('revenue')", false)
            ->assertSee("openSellersKpiModal('payout_due')", false)
            ->assertSee('id="kpiSellersModal"', false);

        // 2. Total Sellers
        $all = $this->actingAs($admin)->getJson('/admin/sellers/kpi-details?category=all')->assertOk();
        $this->assertSame(3, $all->json('summary.total_in_category'));

        // 3. Active Sellers
        $active = $this->actingAs($admin)->getJson('/admin/sellers/kpi-details?category=active')->assertOk();
        $this->assertSame([$activeSeller->id], collect($active->json('sellers'))->pluck('id')->all());

        // 4. Pending Sellers
        $pending = $this->actingAs($admin)->getJson('/admin/sellers/kpi-details?category=pending')->assertOk();
        $this->assertSame([$pendingSeller->id], collect($pending->json('sellers'))->pluck('id')->all());

        // 5. Suspended Sellers
        $suspended = $this->actingAs($admin)->getJson('/admin/sellers/kpi-details?category=suspended')->assertOk();
        $this->assertSame([$suspendedSeller->id], collect($suspended->json('sellers'))->pluck('id')->all());

        // 6. Revenue & Payout Due breakdown
        $rev = $this->actingAs($admin)->getJson('/admin/sellers/kpi-details?category=revenue')->assertOk();
        $this->assertSame([$activeSeller->id], collect($rev->json('sellers'))->pluck('id')->all());
        $this->assertSame('₹2,000.00', $rev->json('sellers.0.revenue'));
        $this->assertSame('₹1,700.00', $rev->json('sellers.0.payout_due'));

        $payout = $this->actingAs($admin)->getJson('/admin/sellers/kpi-details?category=payout_due')->assertOk();
        $this->assertSame('₹1,700.00', $payout->json('summary.payout_due_total'));

        // 7. In-popup search
        $filtered = $this->actingAs($admin)->getJson('/admin/sellers/kpi-details?category=all&search=Pending')->assertOk();
        $this->assertSame([$pendingSeller->id], collect($filtered->json('sellers'))->pluck('id')->all());

        // 8. Unauthorized non-admin blocked
        Auth::guard('admin')->logout();
        $nonAdmin = User::create([
            'name'     => 'Normal Customer',
            'email'    => 'normal.buyer@example.com',
            'password' => Hash::make('Secret123!'),
            'role'     => 'customer',
        ]);
        $this->actingAs($nonAdmin)->get('/admin/sellers/kpi-details')->assertRedirect(route('admin.login'));
    }
}
