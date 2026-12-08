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

    public function test_admin_message_opens_in_seller_panel_without_static_data_and_seller_can_reply(): void
    {
        $admin = $this->createSuperAdmin();

        $sellerUser = User::factory()->create([
            'name'               => "Kevin O'Connor",
            'email'              => 'kevin.oconnor@example.com',
            'role'               => 'seller',
            'password'           => Hash::make('KevinPass!11'),
            'encrypted_password' => User::encryptPasswordForAdmin('KevinPass!11'),
        ]);

        $seller = Seller::create([
            'user_id'             => $sellerUser->id,
            'seller_code'         => 'DC-SELL-018000',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
        ]);

        // Seed a legacy demo Rimsha conversation to verify auto-purge when show_dummy_data is false
        $demoConv = \App\Models\Conversation::create([
            'seller_id'      => $seller->id,
            'customer_name'  => 'Rimsha Khan',
            'customer_email' => 'rimsha.khan@gmail.com',
            'subject_title'  => 'Demo Static Chat',
            'category'       => 'inquiries',
            'status'         => 'In Progress',
            'last_message'   => 'Static demo text',
        ]);

        // Send message from Super Admin
        $this->actingAs($admin)->postJson(route('admin.users.message', $sellerUser->id), [
            'subject' => 'Profile Verification Complete',
            'message' => 'Hello Kevin, your store has been approved.',
        ])->assertStatus(200);

        $realConv = \App\Models\Conversation::where('seller_id', $seller->id)
            ->where('customer_email', $admin->email)
            ->first();
        $this->assertNotNull($realConv);

        // Users page handles apostrophe names safely and shows View Details modal + password
        $usersRes = $this->actingAs($admin)->get(route('admin.users.index', ['search' => 'kevin.oconnor@example.com']));
        $usersRes->assertStatus(200);
        $usersRes->assertSee('openViewDetailsModalById', false);
        $usersRes->assertSee('viewUserDetailsModal', false);
        $usersRes->assertSee('KevinPass!11');

        // Seller opens conversation URL directly (?conversation_id=X&tab=all)
        $sellerMsgRes = $this->actingAs($sellerUser, 'web')->get(route('seller.messages.index', [
            'conversation_id' => $realConv->id,
            'tab'             => 'all',
        ]));
        $sellerMsgRes->assertStatus(200);
        $sellerMsgRes->assertSee('Hello Kevin, your store has been approved.');
        $sellerMsgRes->assertDontSee('Rimsha Khan');
        $sellerMsgRes->assertDontSee('3 Purchases (₹7,497)');
        $sellerMsgRes->assertDontSee('Oct 31, 2026');

        // Demo Rimsha conversation was purged and unread count cleared when opened
        $this->assertDatabaseMissing('conversations', ['id' => $demoConv->id]);
        $realConv->refresh();
        $this->assertSame(0, (int) $realConv->unread_count);

        // Super Admin can also open ?conversation_id=X directly without hitting seller mismatch
        $this->actingAs($admin, 'web')->get(route('seller.messages.index', [
            'conversation_id' => $realConv->id,
            'tab'             => 'all',
        ]))->assertStatus(200)->assertSee('Hello Kevin, your store has been approved.');

        // Seller can reply cleanly inside that conversation
        $this->actingAs($sellerUser, 'web')->post(route('seller.messages.send', $realConv->id), [
            'message' => 'Thank you Super Admin!',
            'tab'     => 'all',
        ])->assertRedirect(route('seller.messages.index', [
            'conversation_id' => $realConv->id,
            'tab'             => 'all',
        ]));

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $realConv->id,
            'sender_type'     => 'seller',
            'message'         => 'Thank you Super Admin!',
        ]);
    }

    public function test_admin_messages_kpi_popups_and_seller_chat_thread_display(): void
    {
        config(['marketplace.show_dummy_data' => false]);

        $admin = $this->createSuperAdmin();

        $sellerUser = User::factory()->create([
            'name'     => 'Savita Store Owner',
            'email'    => 'savita.store@example.com',
            'role'     => 'seller',
            'password' => Hash::make('Savita@123'),
        ]);
        $seller = Seller::create([
            'user_id'             => $sellerUser->id,
            'seller_code'         => 'DC-SELL-017634',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
        ]);
        SellerBusinessDetail::create([
            'seller_id'     => $seller->id,
            'business_name' => 'Savita Store pvt ltd',
            'business_type' => 'Private Limited',
        ]);

        // Seeded demo row that must be purged
        $demoConv = \App\Models\Conversation::create([
            'seller_id'      => $seller->id,
            'customer_name'  => 'Rimsha Khan',
            'customer_email' => 'rimsha.khan@gmail.com',
            'subject_title'  => 'Can I get batch timing details for Evening Weekend slot?',
            'status'         => 'Active',
            'last_message'   => 'Old demo snippet',
            'total_messages' => 1,
        ]);

        $conv = \App\Models\Conversation::create([
            'seller_id' => $seller->id,
            'customer_name' => 'Super Admin (Admin)',
            'customer_email' => $admin->email,
            'subject_title' => 'Message from super admin',
            'category' => 'support',
            'status' => 'Active',
            'last_message' => '🎁 **Custom Offer Created!** Special bundle package for **Message from super admin** + 1-on-1 mentorship session for ₹2,699 (Regular ₹2,999). Click to accept and proceed to secure checkout.',
            'last_message_at' => now(),
            'total_messages' => 2,
        ]);

        \App\Models\Message::create([
            'conversation_id' => $conv->id,
            'sender_type' => 'admin',
            'sender_id' => $admin->id,
            'sender_name' => 'Super Admin',
            'message' => 'Hello Savita, please review your verification status.',
        ]);

        \App\Models\Message::create([
            'conversation_id' => $conv->id,
            'sender_type' => 'seller',
            'sender_id' => $sellerUser->id,
            'sender_name' => 'Savita Store pvt ltd',
            'message' => '🎁 **Custom Offer Created!** Special bundle package for **Message from super admin** + 1-on-1 mentorship session for ₹2,699 (Regular ₹2,999). Click to accept and proceed to secure checkout.',
        ]);

        $res = $this->actingAs($admin)->get(route('admin.messages.index'));
        $res->assertStatus(200);
        $res->assertDontSee('Rimsha Khan');
        $res->assertDontSee('30 Oct 2026, 10:24 AM');

        // KPI Popups and Seller Chat thread modal are rendered with combined stats
        $res->assertSee('messagesKpiModal', false);
        $res->assertSee('openMessagesKpiPopup', false);
        $res->assertSee('viewSellerChatModal' . $conv->id, false);
        $res->assertSee('Savita Store pvt ltd');
        $res->assertSee('Hello Savita, please review your verification status.');
        $res->assertSee('Special bundle package for', false);
        $res->assertSee('Click to accept and proceed to secure checkout.');

        // Super Admin can post a moderator note directly into the thread
        $modRes = $this->actingAs($admin)->post(route('admin.messages.moderation-note', $conv->id), [
            'note' => 'Verified by compliance team today.',
        ]);
        $modRes->assertRedirect();

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conv->id,
            'sender_type' => 'admin',
            'message' => 'Verified by compliance team today.',
        ]);
    }
}
