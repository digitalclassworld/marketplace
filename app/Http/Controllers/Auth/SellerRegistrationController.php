<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\SellerRegistrationRequest;
use App\Models\Seller;
use App\Models\SellerBusinessDetail;
use App\Models\User;
use App\Services\InteraktWhatsAppService;
use App\Services\SellerIdService;
use App\Services\SmsOtpService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class SellerRegistrationController extends Controller
{
    protected SellerIdService $sellerIdService;

    public function __construct(SellerIdService $sellerIdService)
    {
        $this->sellerIdService = $sellerIdService;
    }

    /**
     * Show the 4-step seller registration form.
     */
    public function showRegistrationForm(): \Illuminate\Http\Response
    {
        return response()
            ->view('auth.seller-register')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
    }

    /**
     * Process seller registration with database transaction and automatic Seller ID generation.
     */
    public function register(SellerRegistrationRequest $request): View|RedirectResponse
    {
        $validated = $request->validated();

        $requireOtp = $request->boolean('otp_flow') || $request->filled('otp_code');
        $smsOtp = app(SmsOtpService::class);
        $normPhone = $smsOtp->normalizePhone($validated['phone']);
        if ($requireOtp && !$smsOtp->isPhoneVerified($normPhone, SmsOtpService::PURPOSE_SELLER_REGISTER, $request->input('otp_code'))) {
            return back()
                ->withErrors(['otp_code' => 'Please verify your mobile number with the 6-digit SMS OTP before creating your Seller account.'])
                ->withInput();
        }

        // Persist uploaded avatar outside the DB transaction so DDL checks never commit prematurely
        $avatarPath = null;
        if ($request->hasFile('avatar') && $request->file('avatar')->isValid()) {
            $file = $request->file('avatar');
            $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'jpg');
            $filename = 'avatar_' . time() . '_' . \Illuminate\Support\Str::random(8) . '.' . $ext;
            $avatarPath = \App\Support\PersistentUpload::save($file, 'avatars', $filename);
        } elseif (!empty($validated['avatar_data'])) {
            $avatarPath = \App\Support\PersistentUpload::saveDataUrl($validated['avatar_data'], 'avatars', 'avatar');
        } elseif (!empty($validated['avatar_url'])) {
            $avatarPath = $validated['avatar_url'];
        }

        DB::beginTransaction();
        try {
            // 1. Create User account
            $userPayload = [
                'name'               => $validated['name'],
                'email'              => $validated['email'],
                'phone'              => $validated['phone'],
                'password'           => Hash::make($validated['password']),
                'encrypted_password' => User::encryptPasswordForAdmin($validated['password']),
                'avatar'             => $avatarPath,
                'role'               => 'seller',
            ];
            if ($requireOtp && Schema::hasColumn('users', 'phone_verified_at')) {
                $userPayload['phone_verified_at'] = now();
            }
            $user = User::create($userPayload);

            // 2. Create Seller record with a temporary unique code
            $seller = new Seller([
                'user_id'             => $user->id,
                'seller_code'         => SellerIdService::generateTempCode(),
                'account_type'        => $validated['account_type'],
                'seller_status'       => Seller::STATUS_PENDING_APPROVAL,
                'verification_status' => Seller::VERIFICATION_NOT_VERIFIED,
                'registration_date'   => now(),
            ]);
            $seller->save();

            // 3. Assign permanent formatted Seller ID: DC-SELL-00000X
            $this->sellerIdService->assignSellerCode($seller);

            // 4. Create Seller Business Details
            $businessName = $validated['business_name'] ?? null;
            if (empty($businessName)) {
                $businessName = ($validated['account_type'] === Seller::ACCOUNT_TYPE_INDIVIDUAL)
                    ? $validated['name']
                    : ($validated['name'] . "'s Store");
            }

            SellerBusinessDetail::create([
                'seller_id'            => $seller->id,
                'business_name'        => $businessName,
                'business_email'       => $validated['business_email'] ?? $validated['email'],
                'business_phone'       => $validated['business_phone'] ?? $validated['phone'],
                'business_category'    => $validated['business_category'] ?? null,
                'business_description' => $validated['business_description'] ?? null,
                'logo'                 => $avatarPath,
                'website'              => $validated['website'] ?? null,
                'address'              => $validated['address'] ?? null,
                'city'                 => $validated['city'] ?? null,
                'state'                => $validated['state'] ?? null,
                'country'              => 'India',
                'pincode'              => $validated['pincode'] ?? null,
            ]);

            DB::commit();

            if ($requireOtp) {
                $smsOtp->consumeVerification($normPhone, SmsOtpService::PURPOSE_SELLER_REGISTER);
            }
            $thankYouSms = $smsOtp->sendThankYouSms($user, $validated['phone'], 'seller', $seller->seller_code);
            $thankYouEmail = $smsOtp->sendThankYouEmail($user, 'seller', $seller->seller_code, $businessName);
            $welcomeWhatsapp = app(InteraktWhatsAppService::class)->sendAccountWelcome(
                $user,
                $validated['phone'],
                'seller',
                $seller->seller_code
            );

            // Clear any previous session and log in the newly registered seller
            // Authenticate on dedicated seller guard so Customer web session in other tabs is never overwritten
            Auth::guard('seller')->login($user, true);

            // Store success details in session for the Go-Live / confirmation view
            session()->flash('registered_seller', [
                'seller_id'               => $seller->seller_code,
                'name'                    => $user->name,
                'email'                   => $user->email,
                'phone'                   => $validated['phone'],
                'phone_verified'          => $requireOtp,
                'thank_you_sms'           => $thankYouSms['message'] ?? null,
                'thank_you_sms_sent'      => (bool) ($thankYouSms['success'] ?? false),
                'thank_you_email_sent'    => (bool) ($thankYouEmail['success'] ?? false),
                'thank_you_email_msg'     => $thankYouEmail['message'] ?? null,
                'thank_you_whatsapp_sent' => (bool) ($welcomeWhatsapp['success'] ?? false),
                'thank_you_whatsapp_msg'  => $welcomeWhatsapp['message'] ?? null,
                'business_name'       => $businessName,
                'account_type'        => $seller->account_type,
                'registration_date'   => $seller->registration_date->format('d M, Y H:i A'),
                'seller_status'       => $seller->seller_status,
                'verification_status' => $seller->verification_status,
            ]);

            return redirect()->route('seller.register.success');

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Seller Registration Failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return back()->withInput()->with('error', 'Registration failed due to a server error. Please try again.');
        }
    }

    /**
     * Show Go Live / Registration Success Page (Step 4)
     */
    public function success(): View|RedirectResponse
    {
        $sellerData = session('registered_seller');

        // If accessed directly without session flash, pull from authenticated seller
        $authSellerUser = Auth::guard('seller')->user() ?: (Auth::guard('web')->user()?->isSeller() ? Auth::guard('web')->user() : null);
        if (!$sellerData && $authSellerUser && $authSellerUser->isSeller()) {
            $seller = $authSellerUser->seller;
            $sellerData = [
                'seller_id'           => $seller->seller_code,
                'name'                => $authSellerUser->name,
                'business_name'       => $seller->businessDetail?->business_name ?? $authSellerUser->name,
                'account_type'        => $seller->account_type,
                'registration_date'   => $seller->registration_date ? $seller->registration_date->format('d M, Y H:i A') : now()->format('d M, Y H:i A'),
                'seller_status'       => $seller->seller_status,
                'verification_status' => $seller->verification_status,
            ];
        }

        if (!$sellerData) {
            return redirect()->route('seller.register');
        }

        return view('auth.seller-register-success', [
            'seller' => $sellerData,
        ]);
    }
}

