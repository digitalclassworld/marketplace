<?php

namespace Tests\Feature;

use App\Mail\AccountThankYouMail;
use App\Mail\OtpVerificationMail;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationOtpAndSmsTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_register_page_contains_otp_verification_controls(): void
    {
        $res = $this->get(route('customer.register'));
        $res->assertStatus(200);
        $res->assertSee('Send OTP');
        $res->assertSee('Verify OTP');
        $res->assertSee('custOtpPreviewBanner');
        $res->assertSee('name="otp_flow"', false);
        $res->assertSee('name="otp_code"', false);
    }

    public function test_customer_registration_sends_otp_via_sms_and_email_and_sends_thank_you_email_and_sms(): void
    {
        Mail::fake();
        $phone = '9876543219';
        $email = 'aarav.otp@example.com';

        // 1. Reject registration when otp_flow=1 without OTP verification
        $failRes = $this->post(route('customer.register.submit'), [
            'name'                  => 'Aarav Patel',
            'email'                 => $email,
            'phone'                 => $phone,
            'profession'            => 'Student / Learner',
            'password'              => 'secret123',
            'password_confirmation' => 'secret123',
            'otp_flow'              => '1',
        ]);
        $failRes->assertSessionHasErrors('otp_code');
        $this->assertDatabaseMissing('users', ['email' => $email]);

        // 2. Send OTP (with email & name -> dispatches SMS log + OtpVerificationMail)
        $sendRes = $this->postJson(route('otp.send'), [
            'phone'   => $phone,
            'email'   => $email,
            'name'    => 'Aarav Patel',
            'purpose' => 'customer_register',
        ]);
        $sendRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('email_sent', true);

        $otp = $sendRes->json('debug_otp');
        $this->assertMatchesRegularExpression('/^\d{6}$/', (string) $otp);

        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use ($email, $otp) {
            return $mail->hasTo($email) && $mail->otp === $otp;
        });

        $this->assertDatabaseHas('sms_logs', [
            'phone'    => $phone,
            'sms_type' => 'otp',
        ]);

        // 3. Reject wrong OTP on verify endpoint
        $badVerify = $this->postJson(route('otp.verify'), [
            'phone'   => $phone,
            'otp'     => '000000',
            'purpose' => 'customer_register',
        ]);
        $badVerify->assertStatus(422)->assertJsonPath('success', false);

        // 4. Verify real OTP
        $goodVerify = $this->postJson(route('otp.verify'), [
            'phone'   => $phone,
            'otp'     => $otp,
            'purpose' => 'customer_register',
        ]);
        $goodVerify->assertStatus(200)->assertJsonPath('success', true);

        // 5. Complete registration & verify phone_verified_at + Thank-You SMS + Thank-You Email dispatched
        $regRes = $this->post(route('customer.register.submit'), [
            'name'                  => 'Aarav Patel',
            'email'                 => $email,
            'phone'                 => $phone,
            'profession'            => 'Student / Learner',
            'password'              => 'secret123',
            'password_confirmation' => 'secret123',
            'otp_flow'              => '1',
        ]);
        $regRes->assertRedirect(route('home'));
        $regRes->assertSessionHas('sms_thank_you');
        $regRes->assertSessionHas('email_thank_you');

        Mail::assertSent(AccountThankYouMail::class, function (AccountThankYouMail $mail) use ($email) {
            return $mail->hasTo($email) && $mail->accountKind === 'customer';
        });

        $user = User::where('email', $email)->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->phone_verified_at);

        $thankYouLog = DB::table('sms_logs')
            ->where('phone', $phone)
            ->where('sms_type', 'thank_you')
            ->first();
        $this->assertNotNull($thankYouLog);
        $this->assertStringContainsString('Thank you for creating your account', $thankYouLog->message);
        $this->assertStringContainsString('Aarav Patel', $thankYouLog->message);
    }

    public function test_seller_registration_with_otp_verification_and_thank_you_email_and_sms(): void
    {
        Mail::fake();

        config([
            'services.sms.driver'      => 'webhook',
            'services.sms.webhook_url' => 'https://sms-gateway.test/send',
        ]);
        Http::fake([
            'https://sms-gateway.test/send' => Http::response(['status' => 'queued'], 200),
        ]);

        $page = $this->get(route('seller.register'));
        $page->assertStatus(200);
        $page->assertSee('Send OTP');
        $page->assertSee('Verify OTP');
        $page->assertSee('sellerOtpPreviewBanner');

        $phone = '9898989898';
        $email = 'meera.otp.seller@example.com';

        $sendRes = $this->postJson(route('otp.send'), [
            'phone'   => $phone,
            'email'   => $email,
            'name'    => 'Meera Academy',
            'purpose' => 'seller_register',
        ]);
        $sendRes->assertStatus(200)
            ->assertJsonPath('provider', 'webhook')
            ->assertJsonPath('email_sent', true);

        $otp = $sendRes->json('debug_otp');

        Mail::assertSent(OtpVerificationMail::class, function (OtpVerificationMail $mail) use ($email, $otp) {
            return $mail->hasTo($email) && $mail->otp === $otp;
        });

        $this->postJson(route('otp.verify'), [
            'phone'   => $phone,
            'otp'     => $otp,
            'purpose' => 'seller_register',
        ])->assertStatus(200)->assertJsonPath('success', true);

        $regRes = $this->post(route('seller.register.submit'), [
            'name'                  => 'Meera Academy',
            'email'                 => $email,
            'phone'                 => $phone,
            'password'              => 'Secret123!',
            'password_confirmation' => 'Secret123!',
            'account_type'          => Seller::ACCOUNT_TYPE_INSTITUTE,
            'business_name'         => 'Meera Coaching Hub',
            'otp_flow'              => '1',
        ]);
        $regRes->assertRedirect(route('seller.register.success'));

        Mail::assertSent(AccountThankYouMail::class, function (AccountThankYouMail $mail) use ($email) {
            return $mail->hasTo($email)
                && $mail->accountKind === 'seller'
                && !empty($mail->sellerCode)
                && $mail->businessName === 'Meera Coaching Hub';
        });

        $user = User::where('email', $email)->first();
        $this->assertNotNull($user);
        $this->assertNotNull($user->phone_verified_at);

        $thankYouLog = DB::table('sms_logs')
            ->where('phone', $phone)
            ->where('sms_type', 'thank_you')
            ->first();
        $this->assertNotNull($thankYouLog);
        $this->assertSame('sent', $thankYouLog->status);
        $this->assertStringContainsString('Thank you for creating your Seller account', $thankYouLog->message);

        Http::assertSentCount(2);

        $successPage = $this->get(route('seller.register.success'));
        $successPage->assertStatus(200);
        $successPage->assertSee('Thank-You SMS Dispatched');
        $successPage->assertSee('Thank-You Email Sent:');
    }

    public function test_interakt_whatsapp_welcome_sent_on_customer_and_seller_account_creation(): void
    {
        Mail::fake();
        Http::fake([
            'https://api.interakt.ai/*' => Http::response(['result' => true, 'message' => 'Queued'], 200),
            '*'                         => Http::response(['ok' => true], 200),
        ]);

        config([
            'services.interakt.enabled'          => true,
            'services.interakt.api_key'          => 'test_interakt_secret_key',
            'services.interakt.welcome_template' => 'digital_class_welcome_account',
            'services.interakt.seller_template'  => 'digital_class_welcome_account',
            'services.interakt.language_code'    => 'en',
        ]);

        // 1. Customer registration immediately triggers Interakt WhatsApp Template
        $custPhone = '9876501122';
        $custRes = $this->postJson(route('customer.register.submit'), [
            'name'                  => 'Kiran Sharma',
            'email'                 => 'kiran.interakt@example.com',
            'phone'                 => $custPhone,
            'profession'            => 'Student',
            'city'                  => 'Ahmedabad',
            'state'                 => 'Gujarat',
            'password'              => 'Secret123!',
            'password_confirmation' => 'Secret123!',
        ]);
        $custRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('whatsapp_welcome.success', true)
            ->assertJsonPath('whatsapp_welcome.template_name', 'digital_class_welcome_account');

        $custUser = User::where('email', 'kiran.interakt@example.com')->firstOrFail();
        $expectedCustCode = User::formatCustomerCode((int) $custUser->id);

        Http::assertSent(function ($request) use ($custPhone, $expectedCustCode) {
            if ($request->url() !== 'https://api.interakt.ai/v1/public/message/') {
                return false;
            }
            $data = $request->data();
            return $request->hasHeader('Authorization', 'Basic test_interakt_secret_key')
                && ($data['countryCode'] ?? null) === '+91'
                && ($data['phoneNumber'] ?? null) === $custPhone
                && ($data['type'] ?? null) === 'Template'
                && ($data['template']['name'] ?? null) === 'digital_class_welcome_account'
                && ($data['template']['languageCode'] ?? null) === 'en'
                && ($data['template']['bodyValues'] ?? []) === ['Kiran Sharma', 'Customer Account (' . $expectedCustCode . ')'];
        });

        $this->assertDatabaseHas('sms_logs', [
            'user_id'  => $custUser->id,
            'phone'    => $custPhone,
            'sms_type' => 'whatsapp_welcome',
            'provider' => 'interakt',
            'status'   => 'sent',
        ]);

        // 2. Seller registration immediately triggers Interakt WhatsApp Template with Seller ID
        $sellerPhone = '9876502233';
        $sellerRes = $this->post(route('seller.register.submit'), [
            'name'                  => 'Nisha Educator',
            'email'                 => 'nisha.interakt@example.com',
            'phone'                 => $sellerPhone,
            'password'              => 'Secret123!',
            'password_confirmation' => 'Secret123!',
            'account_type'          => Seller::ACCOUNT_TYPE_INSTITUTE,
            'business_name'         => 'Nisha Tech Institute',
            'city'                  => 'Surat',
            'state'                 => 'Gujarat',
            'pincode'               => '395007',
        ]);
        $sellerRes->assertRedirect(route('seller.register.success'));

        $sellerUser = User::where('email', 'nisha.interakt@example.com')->with('seller')->firstOrFail();
        $sellerCode = $sellerUser->seller->seller_code;

        Http::assertSent(function ($request) use ($sellerPhone, $sellerCode) {
            if ($request->url() !== 'https://api.interakt.ai/v1/public/message/') {
                return false;
            }
            $data = $request->data();
            return ($data['phoneNumber'] ?? null) === $sellerPhone
                && ($data['template']['bodyValues'] ?? []) === ['Nisha Educator', 'Seller Account (' . $sellerCode . ')'];
        });
    }

    public function test_admin_settings_saves_and_preserves_interakt_whatsapp_config(): void
    {
        $admin = User::factory()->create(['role' => 'superadmin']);

        $this->actingAs($admin, 'web')->post(route('admin.settings.update'), [
            'site_name'                  => 'Digital Class',
            'support_email'              => 'support@digitalclassworld.in',
            'commission_rate'            => 15,
            'min_payout_threshold'       => 500,
            'interakt_enabled'           => '1',
            'interakt_api_key'           => 'saved_interakt_secret_123',
            'interakt_welcome_template'  => 'digital_class_welcome_account',
            'interakt_seller_template'   => 'digital_class_seller_welcome',
            'interakt_language_code'     => 'en',
        ])->assertRedirect(route('admin.settings.index'));

        $resolved = app(\App\Services\InteraktWhatsAppService::class)->resolveSettings();
        $this->assertTrue($resolved['enabled']);
        $this->assertSame('saved_interakt_secret_123', $resolved['api_key']);
        $this->assertSame('digital_class_welcome_account', $resolved['welcome_template']);
        $this->assertSame('digital_class_seller_welcome', $resolved['seller_template']);

        // Updating unrelated settings with blank API key preserves the stored key
        $this->actingAs($admin, 'web')->post(route('admin.settings.update'), [
            'site_name'                  => 'Digital Class',
            'support_email'              => 'support@digitalclassworld.in',
            'commission_rate'            => 15,
            'min_payout_threshold'       => 500,
            'interakt_enabled'           => '1',
            'interakt_api_key'           => '',
            'interakt_welcome_template'  => 'digital_class_welcome_account',
            'interakt_seller_template'   => 'digital_class_seller_welcome',
            'interakt_language_code'     => 'en',
        ])->assertRedirect(route('admin.settings.index'));

        $resolvedAfter = app(\App\Services\InteraktWhatsAppService::class)->resolveSettings();
        $this->assertSame('saved_interakt_secret_123', $resolvedAfter['api_key']);

        $this->actingAs($admin, 'web')->get(route('admin.settings.index'))
            ->assertStatus(200)
            ->assertSee('WhatsApp Welcome (Interakt API)')
            ->assertSee('API Key Saved');
    }
}
