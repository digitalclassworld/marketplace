<?php

namespace Tests\Feature;

use App\Models\BusinessListing;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BusinessLoginAndListingCredentialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_footer_contains_business_login_link_and_page_loads(): void
    {
        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee(route('business.login'));
        $home->assertSee('Business Login');

        $loginPage = $this->get(route('business.login'));
        $loginPage->assertStatus(200);
        $loginPage->assertSee('Business &amp; Seller Login', false);
        $loginPage->assertSee('togglePasswordVisibility');
    }

    public function test_old_business_listing_can_login_with_bl_code_slug_affiliate_id_and_legacy_md5_password(): void
    {
        $owner = User::factory()->create([
            'name'               => 'Ayush Education Institute',
            'email'              => 'ayush.legacy@example.com',
            'phone'              => '9876540011',
            'role'               => 'seller',
            'password'           => md5('LegacyPass#99'),
            'encrypted_password' => null,
        ]);

        $seller = Seller::create([
            'user_id'             => $owner->id,
            'seller_code'         => 'DC-SELL-A000427',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
            'approved_at'         => now(),
        ]);

        $listing = BusinessListing::create([
            'seller_id'     => $seller->id,
            'business_name' => 'Ayush Education Consultancy',
            'slug'          => 'ayush-education-consultancy-427',
            'category'      => 'Coaching Institute',
            'city'          => 'Ahmedabad',
            'phone'         => '9876540011',
            'email'         => 'ayush.legacy@example.com',
            'status'        => 'approved',
            'approved_at'   => now(),
        ]);

        $blCode = 'BL' . str_pad((string) $listing->id, 5, '0', STR_PAD_LEFT);

        // 1. Login using Business Listing code (e.g. BL00001) + MD5 legacy password
        $res1 = $this->post(route('business.login.submit'), [
            'login'    => $blCode,
            'password' => 'LegacyPass#99',
        ]);
        $res1->assertRedirect(route('seller.dashboard'));
        $this->assertAuthenticatedAs($owner, 'seller');

        // Verify password was auto-captured into encrypted_password for Super Admin visibility
        $owner->refresh();
        $this->assertSame('LegacyPass#99', $owner->getAdminVisiblePassword());

        // 2. Logout and login using legacy trailing affiliate ID (427)
        $this->post(route('seller.logout'));
        $res2 = $this->post(route('business.login.submit'), [
            'login'    => '427',
            'password' => 'LegacyPass#99',
        ]);
        $res2->assertRedirect(route('seller.dashboard'));
        $this->assertAuthenticatedAs($owner, 'seller');

        // 3. Logout and login using Business Listing email
        $this->post(route('seller.logout'));
        $res3 = $this->post(route('business.login.submit'), [
            'login'    => 'ayush.legacy@example.com',
            'password' => 'LegacyPass#99',
        ]);
        $res3->assertRedirect(route('seller.dashboard'));
    }

    public function test_unlinked_legacy_dc_affiliate_listing_can_login_with_legacy_id_and_password(): void
    {
        if (!Schema::hasTable('dc_affiliate')) {
            DB::statement('CREATE TABLE dc_affiliate (id INTEGER PRIMARY KEY, email VARCHAR(255), school_name VARCHAR(255), phone VARCHAR(50), password VARCHAR(255))');
        }

        DB::table('dc_affiliate')->insert([
            'id'          => 888,
            'email'       => 'oldinstitute888@example.com',
            'school_name' => 'Old Legacy Academy 888',
            'phone'       => '9988776655',
            'password'    => md5('OldInst#888'),
        ]);

        // Unlinked legacy dc_affiliate business (without pre-created users/sellers rows)
        $response = $this->post(route('business.login.submit'), [
            'login'    => '888',
            'password' => 'OldInst#888',
        ]);

        $response->assertRedirect(route('seller.dashboard'));
        $this->assertDatabaseHas('users', [
            'email' => 'oldinstitute888@example.com',
            'role'  => 'seller',
        ]);
        $this->assertDatabaseHas('sellers', [
            'seller_code' => 'DC-SELL-A000888',
        ]);
    }

    public function test_super_admin_can_view_and_reset_business_listing_passwords_in_listings_view(): void
    {
        $admin = User::factory()->create([
            'role'  => 'superadmin',
            'email' => 'superadmin@test.com',
        ]);

        $owner = User::factory()->create([
            'name'               => 'Kiran Institute Owner',
            'email'              => 'kiran@institute.in',
            'avatar'             => '/uploads/kiran-real-profile.png',
            'role'               => 'seller',
            'password'           => Hash::make('OldPwd@123'),
            'encrypted_password' => User::encryptPasswordForAdmin('OldPwd@123'),
        ]);

        $seller = Seller::create([
            'user_id'             => $owner->id,
            'seller_code'         => 'DC-SELL-000515',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
            'approved_at'         => now(),
        ]);

        $listing = BusinessListing::create([
            'seller_id'     => $seller->id,
            'business_name' => 'Kiran Coding Classes',
            'slug'          => 'kiran-coding-classes',
            'category'      => 'Coaching Institute',
            'city'          => 'Ahmedabad',
            'email'         => 'kiran@institute.in',
            'status'        => 'approved',
        ]);

        $viewRes = $this->actingAs($admin)->get(route('admin.catalog.listings'));
        $viewRes->assertStatus(200);
        $viewRes->assertSee('Business Login Credentials');
        $viewRes->assertSee('View Form');
        $viewRes->assertSee('View Business Listing Form');
        $viewRes->assertSee('listingFormModal');
        $viewRes->assertSee('View Login &amp; Password', false);
        $viewRes->assertSee('OldPwd@123');
        $viewRes->assertSee('/uploads/kiran-real-profile.png');
        $viewRes->assertDontSee('photo-1534528741775-53994a69daeb');

        $formUpdateRes = $this->actingAs($admin)->postJson(route('admin.catalog.listings.update', $listing->id), [
            'business_name'    => 'Kiran Coding & AI Classes',
            'category'         => 'Coaching Institute',
            'tagline'          => 'Hands-on Coding Mentorship',
            'established_year' => 2018,
            'city'             => 'Surat',
            'status'           => 'approved',
        ]);
        $formUpdateRes->assertStatus(200);
        $formUpdateRes->assertJsonPath('success', true);
        $this->assertDatabaseHas('business_listings', [
            'id'               => $listing->id,
            'business_name'    => 'Kiran Coding & AI Classes',
            'tagline'          => 'Hands-on Coding Mentorship',
            'established_year' => 2018,
            'city'             => 'Surat',
        ]);

        $updateRes = $this->actingAs($admin)->postJson(route('admin.catalog.listings.password', $listing->id), [
            'password' => 'NewKiran@2026',
        ]);
        $updateRes->assertStatus(200);
        $updateRes->assertJsonPath('success', true);
        $updateRes->assertJsonPath('visible_password', 'NewKiran@2026');

        // Verify the listing can log in right away with its BL code + updated password
        $blCode = 'BL' . str_pad((string) $listing->id, 5, '0', STR_PAD_LEFT);
        $loginRes = $this->post(route('business.login.submit'), [
            'login'    => $blCode,
            'password' => 'NewKiran@2026',
        ]);
        $loginRes->assertRedirect(route('seller.dashboard'));
        $this->assertAuthenticatedAs($owner, 'seller');
    }
}
