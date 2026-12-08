<?php

namespace Tests\Feature;

use App\Models\Seller;
use App\Models\SellerBusinessDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUsersAndSellersControlsTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        return User::factory()->create([
            'name'     => 'Super Admin',
            'email'    => 'superadmin@example.com',
            'role'     => 'superadmin',
            'password' => Hash::make('Admin@123'),
        ]);
    }

    public function test_admin_users_and_sellers_dropdowns_and_filters_work_correctly(): void
    {
        $admin = $this->createSuperAdmin();

        $sellerUser = User::factory()->create([
            'name'               => 'Savita Maheswari',
            'email'              => 'meshwa1717@gmail.com',
            'phone'              => '9876500001',
            'role'               => 'seller',
            'city'               => 'Surat',
            'state'              => 'Gujarat',
            'password'           => Hash::make('SellerPass#99'),
            'encrypted_password' => User::encryptPasswordForAdmin('SellerPass#99'),
        ]);

        $seller = Seller::create([
            'user_id'             => $sellerUser->id,
            'seller_code'         => 'DC-SELL-017633',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
        ]);

        SellerBusinessDetail::create([
            'seller_id'         => $seller->id,
            'business_name'     => 'Savita Computer Institute',
            'business_email'    => 'meshwa1717@gmail.com',
            'business_phone'    => '9876500001',
            'business_category' => 'Education & Training',
            'city'              => 'Surat',
            'state'             => 'Gujarat',
            'address'           => 'Ring Road, Surat',
        ]);

        $studentUser = User::factory()->create([
            'name'  => 'Rohan Student',
            'email' => 'rohan.student@example.com',
            'role'  => 'customer',
            'city'  => 'Mumbai',
            'state' => 'Maharashtra',
        ]);

        // Top search `q` and location `city` params work on /admin/users
        $resSearch = $this->actingAs($admin)->get(route('admin.users.index', [
            'q'    => 'meshwa1717@gmail.com',
            'city' => 'Surat',
        ]));
        $resSearch->assertStatus(200);
        $resSearch->assertSee('Savita Maheswari');
        $resSearch->assertDontSee('Rohan Student');
        $resSearch->assertSee('SellerPass#99');
        $resSearch->assertSee('editUserModal', false);
        $resSearch->assertSee('sendMessageModal', false);
        $resSearch->assertSee('adminNotificationBell', false);
        $resSearch->assertSee('"strategy":"fixed"', false);

        // Date range filter and Sellers location filter work
        $resSellers = $this->actingAs($admin)->get(route('admin.sellers.index', [
            'city'       => 'Surat',
            'date_range' => '7days',
        ]));
        $resSellers->assertStatus(200);
        $resSellers->assertSee('Savita Computer Institute');
        $resSellers->assertSee('SellerPass#99');
    }

    public function test_admin_can_view_seller_password_update_user_send_message_and_toggle_block(): void
    {
        $admin = $this->createSuperAdmin();

        $sellerUser = User::factory()->create([
            'name'               => 'Krisha Patel',
            'email'              => 'krisha.seller@example.com',
            'phone'              => '9898012345',
            'role'               => 'seller',
            'city'               => 'Ahmedabad',
            'state'              => 'Gujarat',
            'password'           => Hash::make('KrishaSecret!2026'),
            'encrypted_password' => User::encryptPasswordForAdmin('KrishaSecret!2026'),
        ]);

        $seller = Seller::create([
            'user_id'             => $sellerUser->id,
            'seller_code'         => 'DC-SELL-099111',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
        ]);

        SellerBusinessDetail::create([
            'seller_id'         => $seller->id,
            'business_name'     => 'Krisha Digital Academy',
            'business_email'    => 'krisha.seller@example.com',
            'business_phone'    => '9898012345',
            'business_category' => 'Courses',
            'city'              => 'Ahmedabad',
            'state'             => 'Gujarat',
            'pincode'           => '380015',
            'address'           => 'Satellite Road, Ahmedabad',
        ]);

        // 1. Seller Dossier shows credentials, password, business details, and controls
        $dossierRes = $this->actingAs($admin)->get(route('admin.sellers.show', $seller->id));
        $dossierRes->assertStatus(200);
        $dossierRes->assertSee('Krisha Digital Academy');
        $dossierRes->assertSee('krisha.seller@example.com');
        $dossierRes->assertSee('KrishaSecret!2026');
        $dossierRes->assertSee('Update Password');
        $dossierRes->assertSee('Impersonate');

        // 2. Admin edits user & updates password
        $this->actingAs($admin)->putJson(route('admin.users.update', $sellerUser->id), [
            'name'          => 'Krisha Patel Updated',
            'email'         => 'krisha.seller@example.com',
            'phone'         => '9898099999',
            'role'          => 'seller',
            'city'          => 'Vadodara',
            'state'         => 'Gujarat',
            'new_password'  => 'NewPass@789',
            'business_name' => 'Krisha Academy Vadodara',
            'seller_status' => 'Active',
        ])->assertStatus(200)->assertJson([
            'success'          => true,
            'visible_password' => 'NewPass@789',
        ]);

        $sellerUser->refresh();
        $this->assertSame('Krisha Patel Updated', $sellerUser->name);
        $this->assertTrue(Hash::check('NewPass@789', $sellerUser->password));
        $this->assertSame('NewPass@789', $sellerUser->getAdminVisiblePassword());

        // 3. Admin sends message to Seller (stored in conversations & messages)
        $this->actingAs($admin)->postJson(route('admin.users.message', $sellerUser->id), [
            'subject' => 'Verification Notice',
            'message' => 'Your KYC documents have been approved by Super Admin.',
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertDatabaseHas('messages', [
            'sender_type' => 'admin',
            'message'     => 'Your KYC documents have been approved by Super Admin.',
        ]);

        // 4. Admin blocks user -> sets is_blocked = true & seller_status = Suspended -> blocks seller login
        $this->actingAs($admin)->postJson(route('admin.users.toggle-block', $sellerUser->id))
            ->assertStatus(200)
            ->assertJson(['success' => true, 'is_blocked' => true]);

        $sellerUser->refresh();
        $seller->refresh();
        $this->assertTrue((bool)$sellerUser->is_blocked);
        $this->assertSame(Seller::STATUS_SUSPENDED, $seller->seller_status);

        // Blocked seller cannot log in
        $this->post(route('seller.login.submit'), [
            'login'    => 'krisha.seller@example.com',
            'password' => 'NewPass@789',
        ])->assertSessionHasErrors('login');

        // Unblock restores Active status
        $this->actingAs($admin)->postJson(route('admin.users.toggle-block', $sellerUser->id))
            ->assertStatus(200)
            ->assertJson(['success' => true, 'is_blocked' => false]);
    }
}
