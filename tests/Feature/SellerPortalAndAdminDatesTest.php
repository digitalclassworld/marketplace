<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Seller;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SellerPortalAndAdminDatesTest extends TestCase
{
    use RefreshDatabase;

    private function createSellerWithCode(string $rawCode, ?\Carbon\Carbon $regAt = null, ?\Carbon\Carbon $appAt = null): array
    {
        $user = User::factory()->create(['role' => 'seller']);
        $seller = Seller::create([
            'user_id'             => $user->id,
            'seller_code'         => $rawCode,
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => $appAt ? Seller::STATUS_ACTIVE : Seller::STATUS_PENDING_APPROVAL,
            'verification_status' => $appAt ? Seller::VERIFICATION_VERIFIED : Seller::VERIFICATION_NOT_VERIFIED,
            'registration_date'   => $regAt ?? now()->subDays(5),
            'approved_at'         => $appAt,
        ]);

        return [$user, $seller];
    }

    public function test_seller_sidebar_only_shows_services_and_products_after_they_are_added(): void
    {
        [$sellerUser, $seller] = $this->createSellerWithCode('DC-SELL-007701', now()->subDays(3), now());

        $extractSidebar = static function (string $html): string {
            return preg_match('/<aside[^>]*id="sellerSidebar".*?<\/aside>/s', $html, $m) ? $m[0] : '';
        };

        // Initially 0 services & 0 products -> hidden from seller sidebar
        $emptyRes = $this->actingAs($sellerUser, 'seller')->get(route('seller.dashboard'));
        $emptyRes->assertStatus(200);
        $emptySidebar = $extractSidebar($emptyRes->getContent());
        $this->assertNotEmpty($emptySidebar);
        $this->assertStringNotContainsString(route('seller.services.index'), $emptySidebar);
        $this->assertStringNotContainsString(route('seller.products.index'), $emptySidebar);

        // Add a service -> Services appears in sidebar, Products still hidden
        Service::create([
            'seller_id'         => $seller->id,
            'title'             => 'Career Coaching Session',
            'slug'              => 'career-coaching-session',
            'category'          => 'Consulting',
            'short_description' => '1-on-1 mentorship',
            'price'             => 1499,
            'status'            => 'approved',
        ]);

        $withServiceRes = $this->actingAs($sellerUser, 'seller')->get(route('seller.dashboard'));
        $withServiceRes->assertStatus(200);
        $withServiceSidebar = $extractSidebar($withServiceRes->getContent());
        $this->assertStringContainsString(route('seller.services.index'), $withServiceSidebar);
        $this->assertStringNotContainsString(route('seller.products.index'), $withServiceSidebar);

        // Add a product -> both Services & Products appear in sidebar
        Product::create([
            'seller_id'         => $seller->id,
            'title'             => 'Data Science Study Kit',
            'slug'              => 'data-science-study-kit',
            'category'          => 'Study Material',
            'product_type'      => 'Digital',
            'price'             => 499,
            'status'            => 'approved',
        ]);

        $withBothRes = $this->actingAs($sellerUser, 'seller')->get(route('seller.dashboard'));
        $withBothRes->assertStatus(200);
        $withBothSidebar = $extractSidebar($withBothRes->getContent());
        $this->assertStringContainsString(route('seller.services.index'), $withBothSidebar);
        $this->assertStringContainsString(route('seller.products.index'), $withBothSidebar);
    }

    public function test_course_submission_shows_green_success_popup_only_once(): void
    {
        [$sellerUser] = $this->createSellerWithCode('DC-SELL-007702', now()->subDays(2), now());

        $postRes = $this->actingAs($sellerUser, 'seller')->post(route('seller.courses.store'), [
            'course_publish_mode' => 'list_and_sell',
            'title'               => 'Single Toast Verification Course',
            'category'            => 'Programming',
            'language'            => 'English',
            'level'               => 'Beginner',
            'price'               => 1999,
            'access_type'         => 'lifetime',
            'short_description'   => 'Checks duplicate flash removal.',
        ]);

        $postRes->assertRedirect(route('seller.courses.index'));

        $followed = $this->actingAs($sellerUser, 'seller')->get(route('seller.courses.index'));
        $followed->assertStatus(200);
        $html = $followed->getContent();
        $this->assertSame(
            1,
            substr_count($html, 'Course submitted successfully!'),
            'Expected the course submission success alert to render exactly once.'
        );
    }

    public function test_admin_always_displays_unique_seller_id_and_registration_and_approval_dates(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);
        $regAt = now()->subDays(8);
        $appAt = now()->subDays(3);

        // Simulate missing/temporary seller_code like legacy or incomplete rows
        [$sellerUser, $seller] = $this->createSellerWithCode('TMP-ab12cd34ef56', $regAt, $appAt);
        $expectedCode = 'DC-SELL-' . str_pad((string) $seller->id, 6, '0', STR_PAD_LEFT);

        $this->assertSame($expectedCode, $seller->fresh()->seller_code);

        // /admin/sellers shows resolved Seller Unique ID + Registered & Approved dates
        $sellersRes = $this->actingAs($admin)->get(route('admin.sellers.index'));
        $sellersRes->assertStatus(200);
        $sellersRes->assertSee($expectedCode);
        $sellersRes->assertSee('Registered / Approved');
        $sellersRes->assertSee($regAt->format('d M Y'));
        $sellersRes->assertSee($appAt->format('d M Y'));

        // /admin/sellers/{id} shows Seller Unique ID + Registered & Approved timestamps
        $dossierRes = $this->actingAs($admin)->get(route('admin.sellers.show', $seller->id));
        $dossierRes->assertStatus(200);
        $dossierRes->assertSee($expectedCode);
        $dossierRes->assertSee('Registered: ' . $regAt->format('d M Y, h:i A'));
        $dossierRes->assertSee('Approved: ' . $appAt->format('d M Y, h:i A'));

        // /admin/users shows resolved Seller Unique ID + Registered & Approved dates
        $usersRes = $this->actingAs($admin)->get(route('admin.users.index', ['search' => $expectedCode]));
        $usersRes->assertStatus(200);
        $usersRes->assertSee($expectedCode);
        $usersRes->assertSee($regAt->format('d M Y'));
        $usersRes->assertSee($appAt->format('d M Y'));

        // /admin/dashboard shows resolved Seller Unique ID + Registered & Approved dates
        $dashRes = $this->actingAs($admin)->get(route('admin.dashboard'));
        $dashRes->assertStatus(200);
        $dashRes->assertSee($expectedCode);
        $dashRes->assertSee($regAt->format('d M Y'));
        $dashRes->assertSee($appAt->format('d M Y'));
    }
}
