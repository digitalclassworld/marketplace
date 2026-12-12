<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SmsOtpService
{
    public const PURPOSE_CUSTOMER_REGISTER = 'customer_register';
    public const PURPOSE_SELLER_REGISTER = 'seller_register';

    /**
     * Normalize mobile input to canonical digits (e.g. last 10 Indian digits when +91 prefix exists).
     */
    public function normalizePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            return substr($digits, 2);
        }
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            return substr($digits, 1);
        }
        return $digits;
    }

    public function maskPhone(string $phone): string
    {
        $norm = $this->normalizePhone($phone);
        if (strlen($norm) <= 4) {
            return $norm;
        }
        return str_repeat('X', strlen($norm) - 4) . substr($norm, -4);
    }

    /**
     * Generate a 6-digit OTP, persist its hash, dispatch via configured SMS provider, and log.
     */
    public function sendOtp(string $phone, string $purpose = self::PURPOSE_CUSTOMER_REGISTER, ?string $ip = null): array
    {
        $normalized = $this->normalizePhone($phone);
        $otp = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes(10);

        if (Schema::hasTable('otp_verifications')) {
            // Invalidate previous unverified OTPs for same phone + purpose
            DB::table('otp_verifications')
                ->where('phone', $normalized)
                ->where('purpose', $purpose)
                ->whereNull('verified_at')
                ->delete();

            DB::table('otp_verifications')->insert([
                'phone'      => $normalized,
                'purpose'    => $purpose,
                'otp_hash'   => Hash::make($otp),
                'attempts'   => 0,
                'expires_at' => $expiresAt,
                'ip_address' => $ip,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Clear any stale verification flag in session until the new OTP is verified
        session()->forget('otp_verified_' . $purpose);

        $smsText = "Your Digital Class verification OTP is {$otp}. It is valid for 10 minutes. Never share your OTP with anyone.";
        $delivery = $this->dispatchSms($normalized, $smsText, 'otp', null, ['otp' => $otp]);

        $driver = (string) config('services.sms.driver', 'log');
        $exposeDebugOtp = ($driver === 'log' || app()->environment('local', 'testing'));

        return [
            'success'      => true,
            'phone'        => $normalized,
            'masked_phone' => '+91 ' . $this->maskPhone($normalized),
            'expires_in'   => 600,
            'provider'     => $delivery['provider'],
            'status'       => $delivery['status'],
            'debug_otp'    => $exposeDebugOtp ? $otp : null,
            'message'      => "OTP sent via SMS to +91 {$this->maskPhone($normalized)}.",
        ];
    }

    /**
     * Verify a 6-digit OTP against otp_verifications and mark phone verified in session + DB.
     */
    public function verifyOtp(string $phone, string $otp, string $purpose = self::PURPOSE_CUSTOMER_REGISTER): array
    {
        $normalized = $this->normalizePhone($phone);
        $code = trim($otp);

        if (!Schema::hasTable('otp_verifications')) {
            return ['success' => false, 'message' => 'OTP service table is unavailable.'];
        }

        $record = DB::table('otp_verifications')
            ->where('phone', $normalized)
            ->where('purpose', $purpose)
            ->orderByDesc('id')
            ->first();

        if (!$record) {
            return ['success' => false, 'message' => 'No OTP request found for this mobile number. Please click Send OTP first.'];
        }

        if ($record->verified_at !== null) {
            $this->markSessionVerified($normalized, $purpose);
            return [
                'success' => true,
                'phone'   => $normalized,
                'message' => 'Mobile number verified successfully.',
            ];
        }

        if (now()->greaterThan($record->expires_at)) {
            return ['success' => false, 'message' => 'This OTP has expired. Please request a new OTP.'];
        }

        if ((int) $record->attempts >= 5) {
            return ['success' => false, 'message' => 'Maximum verification attempts exceeded. Please request a new OTP.'];
        }

        if (!Hash::check($code, $record->otp_hash)) {
            DB::table('otp_verifications')
                ->where('id', $record->id)
                ->update([
                    'attempts'   => (int) $record->attempts + 1,
                    'updated_at' => now(),
                ]);

            return ['success' => false, 'message' => 'Invalid OTP code. Please check the SMS and try again.'];
        }

        DB::table('otp_verifications')
            ->where('id', $record->id)
            ->update([
                'verified_at' => now(),
                'updated_at'  => now(),
            ]);

        $this->markSessionVerified($normalized, $purpose);

        return [
            'success' => true,
            'phone'   => $normalized,
            'message' => 'Mobile number verified via OTP!',
        ];
    }

    /**
     * Check whether this phone has been verified for the purpose recently (or verifies inline code).
     */
    public function isPhoneVerified(string $phone, string $purpose, ?string $inlineOtpCode = null): bool
    {
        $normalized = $this->normalizePhone($phone);
        if ($normalized === '') {
            return false;
        }

        if ($inlineOtpCode !== null && trim($inlineOtpCode) !== '') {
            $res = $this->verifyOtp($normalized, $inlineOtpCode, $purpose);
            return (bool) ($res['success'] ?? false);
        }

        $sessionFlag = session('otp_verified_' . $purpose);
        if (is_array($sessionFlag)
            && ($sessionFlag['phone'] ?? '') === $normalized
            && (time() - (int) ($sessionFlag['verified_at'] ?? 0)) <= 1800) {
            return true;
        }

        if (Schema::hasTable('otp_verifications')) {
            return DB::table('otp_verifications')
                ->where('phone', $normalized)
                ->where('purpose', $purpose)
                ->whereNotNull('verified_at')
                ->where('verified_at', '>=', now()->subMinutes(30))
                ->exists();
        }

        return false;
    }

    public function consumeVerification(string $phone, string $purpose): void
    {
        session()->forget('otp_verified_' . $purpose);
    }

    /**
     * Dispatch Thank-You welcome SMS after account creation.
     */
    public function sendThankYouSms(?User $user, ?string $phone, string $accountKind = 'customer', ?string $sellerCode = null): array
    {
        $normalized = $this->normalizePhone($phone ?: ($user?->phone ?? ''));
        if ($normalized === '' || strlen($normalized) < 10) {
            return [
                'success' => false,
                'status'  => 'skipped',
                'message' => 'No valid mobile number provided for thank-you SMS.',
            ];
        }

        $name = trim((string) ($user?->name ?? 'Learner'));
        if ($accountKind === 'seller') {
            $sellerIdPart = $sellerCode ? " Your Seller ID is {$sellerCode}." : '';
            $message = "Thank you for creating your Seller account on Digital Class Marketplace, {$name}!{$sellerIdPart} Welcome aboard — start listing courses, services, products & businesses.";
        } else {
            $message = "Thank you for creating your account on Digital Class Marketplace, {$name}! Your account is active. Start learning courses, hiring experts & shopping today.";
        }

        return $this->dispatchSms($normalized, $message, 'thank_you', $user?->id);
    }

    private function markSessionVerified(string $normalizedPhone, string $purpose): void
    {
        session([
            'otp_verified_' . $purpose => [
                'phone'       => $normalizedPhone,
                'verified_at' => time(),
            ],
        ]);
    }

    /**
     * Send SMS through configured gateway (msg91, fast2sms, twilio, webhook, or log) and write sms_logs.
     */
    public function dispatchSms(string $normalizedPhone, string $message, string $smsType = 'otp', ?int $userId = null, array $meta = []): array
    {
        $driver = strtolower((string) config('services.sms.driver', 'log'));
        $countryCode = (string) config('services.sms.country_code', '91');
        $e164 = '+' . $countryCode . $normalizedPhone;
        $status = 'logged';
        $providerResponse = null;

        try {
            if ($driver === 'fast2sms' && !empty(config('services.sms.fast2sms_api_key'))) {
                $res = Http::withHeaders([
                    'authorization' => config('services.sms.fast2sms_api_key'),
                ])->post('https://www.fast2sms.com/dev/bulkV2', [
                    'route'            => !empty($meta['otp']) ? 'otp' : 'q',
                    'variables_values' => $meta['otp'] ?? $message,
                    'message'          => $message,
                    'language'         => 'english',
                    'numbers'          => $normalizedPhone,
                ]);
                $status = $res->successful() ? 'sent' : 'failed';
                $providerResponse = $res->body();
            } elseif ($driver === 'msg91' && !empty(config('services.sms.msg91_auth_key'))) {
                $res = Http::withHeaders([
                    'authkey' => config('services.sms.msg91_auth_key'),
                ])->post('https://control.msg91.com/api/v5/flow/', [
                    'template_id' => !empty($meta['otp'])
                        ? config('services.sms.msg91_otp_template')
                        : config('services.sms.msg91_thanks_template'),
                    'short_url'  => '0',
                    'recipients' => [[
                        'mobiles' => $countryCode . $normalizedPhone,
                        'var'     => $meta['otp'] ?? $message,
                    ]],
                ]);
                $status = $res->successful() ? 'sent' : 'failed';
                $providerResponse = $res->body();
            } elseif ($driver === 'twilio' && !empty(config('services.sms.twilio_sid'))) {
                $sid = config('services.sms.twilio_sid');
                $res = Http::withBasicAuth($sid, config('services.sms.twilio_token'))
                    ->asForm()
                    ->post("https://api.twilio.com/2010-04-01/Accounts/{$sid}/Messages.json", [
                        'From' => config('services.sms.twilio_from'),
                        'To'   => $e164,
                        'Body' => $message,
                    ]);
                $status = $res->successful() ? 'sent' : 'failed';
                $providerResponse = $res->body();
            } elseif ($driver === 'webhook' && !empty(config('services.sms.webhook_url'))) {
                $headers = [];
                if (!empty(config('services.sms.webhook_token'))) {
                    $headers['Authorization'] = 'Bearer ' . config('services.sms.webhook_token');
                }
                $res = Http::withHeaders($headers)->post(config('services.sms.webhook_url'), [
                    'phone'    => $e164,
                    'message'  => $message,
                    'sms_type' => $smsType,
                    'sender'   => config('services.sms.sender_id', 'DIGCLS'),
                    'otp'      => $meta['otp'] ?? null,
                ]);
                $status = $res->successful() ? 'sent' : 'failed';
                $providerResponse = $res->body();
            } else {
                Log::info("[SMS:{$smsType}] To {$e164}: {$message}");
                $status = 'logged';
                $providerResponse = 'Logged locally (set SMS_DRIVER=msg91|fast2sms|twilio|webhook in .env for carrier dispatch).';
            }
        } catch (\Throwable $e) {
            Log::warning("SMS dispatch error ({$driver}): " . $e->getMessage());
            $status = 'failed';
            $providerResponse = $e->getMessage();
        }

        if (Schema::hasTable('sms_logs')) {
            try {
                DB::table('sms_logs')->insert([
                    'user_id'           => $userId,
                    'phone'             => $normalizedPhone,
                    'sms_type'          => $smsType,
                    'message'           => $message,
                    'provider'          => $driver,
                    'status'            => $status,
                    'provider_response' => $providerResponse,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]);
            } catch (\Throwable $e) {
            }
        }

        return [
            'success'  => $status !== 'failed',
            'phone'    => $normalizedPhone,
            'status'   => $status,
            'provider' => $driver,
            'message'  => $message,
        ];
    }
}
