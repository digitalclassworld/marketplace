<?php

namespace Tests\Feature;

use App\Models\BusinessListing;
use App\Models\Seller;
use App\Models\SellerBusinessDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SellerAvatarPersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_registration_uploaded_avatar_shows_on_profile_dashboard_and_survives_disk_wipe(): void
    {
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $file = UploadedFile::fake()->createWithContent('seller_photo.png', $pngBytes);

        $response = $this->post('/seller/register', [
            'name'                  => 'Avatar Seller',
            'email'                 => 'avatar.seller@example.com',
            'phone'                 => '9876541234',
            'password'              => 'Secret123!',
            'password_confirmation' => 'Secret123!',
            'account_type'          => Seller::ACCOUNT_TYPE_INDIVIDUAL,
            'avatar'                => $file,
        ]);

        $response->assertRedirect('/seller/register/success');

        $user = User::where('email', 'avatar.seller@example.com')->firstOrFail();
        $this->assertNotEmpty($user->avatar);
        $this->assertStringStartsWith('uploads/avatars/', $user->avatar);
        $this->assertEquals($user->avatar, $user->seller->businessDetail->logo);

        $this->assertDatabaseHas('uploaded_assets', [
            'path' => $user->avatar,
        ]);

        // Displays on /seller/profile and /seller/dashboard (Pending Approval)
        $expectedSrc = '/' . ltrim($user->avatar, '/');
        $this->actingAs($user, 'seller')
            ->get('/seller/profile')
            ->assertStatus(200)
            ->assertSee($expectedSrc, false);

        $this->actingAs($user, 'seller')
            ->get('/seller/dashboard')
            ->assertStatus(200)
            ->assertSee($expectedSrc, false);

        // Simulate container rebuild removing disk copies while DB uploaded_assets remains
        $publicPath = public_path($user->avatar);
        $storagePath = storage_path('app/public/' . $user->avatar);
        @unlink($publicPath);
        @unlink($storagePath);

        $serveResponse = $this->get($expectedSrc);
        $serveResponse->assertStatus(200);
        $this->assertStringStartsWith('image/', (string) $serveResponse->headers->get('Content-Type'));

        @unlink($publicPath);
        @unlink($storagePath);
    }

    public function test_seller_registration_accepts_avatar_data_fallback(): void
    {
        $tinyPngBase64 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

        $response = $this->post('/seller/register', [
            'name'                  => 'Fallback Avatar Seller',
            'email'                 => 'fallback.avatar@example.com',
            'phone'                 => '9876541235',
            'password'              => 'Secret123!',
            'password_confirmation' => 'Secret123!',
            'account_type'          => Seller::ACCOUNT_TYPE_INSTITUTE,
            'business_name'         => 'Fallback Academy',
            'avatar_data'           => $tinyPngBase64,
        ]);

        $response->assertRedirect('/seller/register/success');

        $user = User::where('email', 'fallback.avatar@example.com')->firstOrFail();
        $this->assertStringStartsWith('uploads/avatars/', (string) $user->avatar);
        $this->assertEquals($user->avatar, $user->seller->businessDetail->logo);

        $this->actingAs($user, 'seller')
            ->get('/seller/profile')
            ->assertStatus(200)
            ->assertSee('/' . ltrim($user->avatar, '/'), false);

        @unlink(public_path($user->avatar));
        @unlink(storage_path('app/public/' . $user->avatar));
    }

    public function test_seller_profile_update_persists_avatar_and_preserves_across_subsequent_edits(): void
    {
        $user = User::factory()->create([
            'name'  => 'Profile Uploader',
            'email' => 'uploader.seller@example.com',
            'phone' => '9876541236',
            'role'  => 'seller',
        ]);

        $seller = Seller::create([
            'user_id'             => $user->id,
            'seller_code'         => 'DC-SELL-009876',
            'account_type'        => Seller::ACCOUNT_TYPE_INSTITUTE,
            'seller_status'       => Seller::STATUS_ACTIVE,
            'verification_status' => Seller::VERIFICATION_VERIFIED,
            'registration_date'   => now(),
            'approved_at'         => now(),
        ]);

        SellerBusinessDetail::create([
            'seller_id'     => $seller->id,
            'business_name' => 'Uploader Institute',
            'city'          => 'Ahmedabad',
        ]);

        $listing = BusinessListing::create([
            'seller_id'     => $seller->id,
            'business_name' => 'Uploader Institute',
            'slug'          => 'uploader-institute-test',
            'category'      => 'Coaching Institute',
            'city'          => 'Ahmedabad',
            'status'        => 'approved',
        ]);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $file = UploadedFile::fake()->createWithContent('new_dp.png', $pngBytes);

        $putResponse = $this->actingAs($user, 'seller')->put('/seller/profile', [
            'name'          => 'Profile Uploader Updated',
            'email'         => 'uploader.seller@example.com',
            'phone'         => '9876541236',
            'business_name' => 'Uploader Institute',
            'avatar'        => $file,
        ]);

        $putResponse->assertRedirect('/seller/profile');
        $user->refresh();
        $seller->refresh();
        $listing->refresh();

        $this->assertStringStartsWith('uploads/avatars/', (string) $user->avatar);
        $this->assertEquals($user->avatar, $seller->businessDetail->logo);
        $this->assertEquals('/' . ltrim($user->avatar, '/'), $listing->logo);

        $savedAvatar = $user->avatar;

        // Subsequent profile update without re-uploading preserves avatar and logo
        $this->actingAs($user, 'seller')->put('/seller/profile', [
            'name'          => 'Profile Uploader Final',
            'email'         => 'uploader.seller@example.com',
            'phone'         => '9876541236',
            'business_name' => 'Uploader Institute',
        ])->assertRedirect('/seller/profile');

        $user->refresh();
        $this->assertEquals($savedAvatar, $user->avatar);
        $this->assertEquals($savedAvatar, $seller->businessDetail()->first()->logo);

        // Clean up generated test uploads
        @unlink(public_path($savedAvatar));
        @unlink(storage_path('app/public/' . $savedAvatar));
        DB::table('uploaded_assets')->where('path', $savedAvatar)->delete();
    }
}
