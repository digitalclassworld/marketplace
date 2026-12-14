<?php

namespace Tests\Feature;

use App\Models\Seller;
use App\Models\SellerBusinessDetail;
use App\Models\User;
use App\Services\SellerIdService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUsersKpiPopupTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        return User::create([
            'name'              => 'Super Admin Users',
            'email'             => 'admin.users@digitalclass.test',
            'password'          => Hash::make('AdminPass123!'),
            'role'              => 'admin',
            'email_verified_at' => now(),
        ]);
    }

    public function test_all_seven_kpi_cards_are_clickable_and_return_related_popup_data(): void
    {
        $admin = $this->createSuperAdmin();

        $student = User::create([
            'name'       => 'Rohan Student',
            'email'      => 'rohan.student@example.com',
            'password'   => Hash::make('Secret123!'),
            'role'       => 'user',
            'profession' => 'College Student',
            'city'       => 'Surat',
        ]);

        $professional = User::create([
            'name'       => 'Meera Architect',
            'email'      => 'meera.pro@example.com',
            'password'   => Hash::make('Secret123!'),
            'role'       => 'professional',
            'profession' => 'Software Architect',
            'city'       => 'Pune',
        ]);

        $instUser = User::create([
            'name'     => 'Apex Director',
            'email'    => 'apex.institute@example.com',
            'password' => Hash::make('Secret123!'),
            'role'     => 'seller',
            'city'     => 'Ahmedabad',
        ]);
        $instSeller = Seller::create([
            'user_id'             => $instUser->id,
            'seller_code'         => SellerIdService::generateTempCode(),
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
        ]);
        SellerBusinessDetail::create([
            'seller_id'     => $instSeller->id,
            'business_name' => 'Apex Coaching Institute',
            'city'          => 'Ahmedabad',
            'state'         => 'Gujarat',
        ]);

        $blockedUser = User::create([
            'name'       => 'Blocked Member',
            'email'      => 'blocked.member@example.com',
            'password'   => Hash::make('Secret123!'),
            'role'       => 'user',
            'is_blocked' => true,
            'city'       => 'Delhi',
        ]);

        // 1. Page renders clickable KPI cards & modal markup
        $page = $this->actingAs($admin)->get('/admin/users');
        $page->assertOk()
            ->assertSee('openUsersKpiModal(\'all\')', false)
            ->assertSee('openUsersKpiModal(\'students\')', false)
            ->assertSee('openUsersKpiModal(\'professionals\')', false)
            ->assertSee('openUsersKpiModal(\'institutes\')', false)
            ->assertSee('openUsersKpiModal(\'sellers\')', false)
            ->assertSee('openUsersKpiModal(\'active\')', false)
            ->assertSee('openUsersKpiModal(\'inactive\')', false)
            ->assertSee('id="kpiUsersModal"', false);

        // 2. Total Users KPI popup
        $all = $this->actingAs($admin)->getJson('/admin/users/kpi-details?category=all')->assertOk();
        $this->assertSame(5, $all->json('summary.total_in_category'));

        // 3. Students KPI popup
        $students = $this->actingAs($admin)->getJson('/admin/users/kpi-details?category=students')->assertOk();
        $studentEmails = collect($students->json('users'))->pluck('email')->all();
        $this->assertContains($student->email, $studentEmails);
        $this->assertNotContains($professional->email, $studentEmails);

        // 4. Professionals KPI popup
        $pros = $this->actingAs($admin)->getJson('/admin/users/kpi-details?category=professionals')->assertOk();
        $proEmails = collect($pros->json('users'))->pluck('email')->all();
        $this->assertContains($professional->email, $proEmails);
        $this->assertNotContains($student->email, $proEmails);

        // 5. Institutes & Sellers KPI popups
        $insts = $this->actingAs($admin)->getJson('/admin/users/kpi-details?category=institutes')->assertOk();
        $this->assertSame([$instUser->email], collect($insts->json('users'))->pluck('email')->all());

        $sellers = $this->actingAs($admin)->getJson('/admin/users/kpi-details?category=sellers')->assertOk();
        $this->assertContains($instUser->email, collect($sellers->json('users'))->pluck('email')->all());

        // 6. Active & Inactive KPI popups
        $inactive = $this->actingAs($admin)->getJson('/admin/users/kpi-details?category=inactive')->assertOk();
        $this->assertSame([$blockedUser->email], collect($inactive->json('users'))->pluck('email')->all());

        $active = $this->actingAs($admin)->getJson('/admin/users/kpi-details?category=active')->assertOk();
        $activeEmails = collect($active->json('users'))->pluck('email')->all();
        $this->assertNotContains($blockedUser->email, $activeEmails);
        $this->assertContains($instUser->email, $activeEmails);

        // 7. In-popup search filter
        $filtered = $this->actingAs($admin)->getJson('/admin/users/kpi-details?category=all&search=Meera')->assertOk();
        $this->assertSame([$professional->email], collect($filtered->json('users'))->pluck('email')->all());

        // 8. Unauthorized user redirected to admin login when admin guard is cleared
        \Illuminate\Support\Facades\Auth::guard('admin')->logout();
        $this->actingAs($student)->get('/admin/users/kpi-details')->assertRedirect(route('admin.login'));
    }
}
