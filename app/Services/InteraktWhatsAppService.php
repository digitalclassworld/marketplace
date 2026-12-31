<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class InteraktWhatsAppService
{
    public const DEFAULT_TEMPLATE_NAME = 'digital_class_welcome_account';

    public function __construct(private SmsOtpService $smsOtpService)
    {
    }

    /**
     * Resolve effective Interakt configuration from Super Admin Settings cache falling back to .env / config/services.php.
     */
    public function resolveSettings(): array
    {
        $cached = Cache::get('admin_platform_settings', []);
        $cfg = config('services.interakt', []);

        $enabled = array_key_exists('interakt_enabled', $cached)
            ? (bool) $cached['interakt_enabled']
            : (bool) ($cfg['enabled'] ?? true);

        $apiKey = trim((string) (($cached['interakt_api_key'] ?? '') !== ''
            ? $cached['interakt_api_key']
            : ($cfg['api_key'] ?? '')));

        $welcomeTemplate = trim((string) (($cached['interakt_welcome_template'] ?? '') !== ''
            ? $cached['interakt_welcome_template']
            : ($cfg['welcome_template'] ?? self::DEFAULT_TEMPLATE_NAME)));

        $sellerTemplate = trim((string) (($cached['interakt_seller_template'] ?? '') !== ''
            ? $cached['interakt_seller_template']
            : ($cfg['seller_template'] ?? $welcomeTemplate)));

        $languageCode = trim((string) (($cached['interakt_language_code'] ?? '') !== ''
            ? $cached['interakt_language_code']
            : ($cfg['language_code'] ?? 'en')));

        $countryCode = trim((string) ($cfg['country_code'] ?? '+91'));
        if ($countryCode !== '' && !str_starts_with($countryCode, '+')) {
            $countryCode = '+' . ltrim($countryCode, '+');
        }

        return [
            'enabled'          => $enabled,
            'api_key'          => $apiKey,
            'api_url'          => (string) ($cfg['api_url'] ?? 'https://api.interakt.ai/v1/public/message/'),
            'track_user_url'   => (string) ($cfg['track_user_url'] ?? 'https://api.interakt.ai/v1/public/track/users/'),
            'welcome_template' => $welcomeTemplate ?: self::DEFAULT_TEMPLATE_NAME,
            'seller_template'  => $sellerTemplate ?: ($welcomeTemplate ?: self::DEFAULT_TEMPLATE_NAME),
            'language_code'    => $languageCode ?: 'en',
            'country_code'     => $countryCode ?: '+91',
        ];
    }

    /**
     * Send an immediate Interakt WhatsApp welcome template message right after account creation.
     */
    public function sendAccountWelcome(
        ?User $user,
        ?string $phone,
        string $accountKind = 'customer',
        ?string $accountCode = null
    ): array {
        $this->smsOtpService->ensureTablesExist();

        $normalized = $this->smsOtpService->normalizePhone($phone ?: ($user?->phone ?? ''));
        if ($normalized === '' || strlen($normalized) < 10) {
            return [
                'success' => false,
                'status'  => 'skipped',
                'message' => 'No valid 10-digit WhatsApp mobile number provided.',
            ];
        }

        $settings = $this->resolveSettings();
        $templateName = ($accountKind === 'seller')
            ? $settings['seller_template']
            : $settings['welcome_template'];

        $recipientName = trim((string) ($user?->name ?? 'Learner')) ?: 'Learner';
        if ($accountKind === 'seller') {
            $roleSummary = $accountCode
                ? "Seller Account ({$accountCode})"
                : 'Seller Account';
        } else {
            $code = $accountCode ?: ($user ? User::formatCustomerCode((int) $user->id) : '');
            $roleSummary = $code !== ''
                ? "Customer Account ({$code})"
                : 'Customer Account';
        }

        $bodyValues = [$recipientName, $roleSummary];
        $payload = [
            'countryCode'  => $settings['country_code'],
            'phoneNumber'  => $normalized,
            'callbackData' => ($accountKind === 'seller' ? 'seller_welcome_' : 'customer_welcome_') . ($user?->id ?? '0'),
            'type'         => 'Template',
            'template'     => [
                'name'         => $templateName,
                'languageCode' => $settings['language_code'],
                'bodyValues'   => $bodyValues,
            ],
        ];

        $logSummary = "[Interakt WhatsApp Template: {$templateName}] Name={$recipientName} | Account={$roleSummary}";

        if (!$settings['enabled'] || $settings['api_key'] === '') {
            $status = !$settings['enabled'] ? 'disabled' : 'logged';
            $this->writeLog($user?->id, $normalized, $logSummary, $status, !$settings['enabled']
                ? 'Interakt WhatsApp integration disabled in settings.'
                : 'INTERAKT_API_KEY not configured yet.');

            return [
                'success'       => false,
                'status'        => $status,
                'template_name' => $templateName,
                'phone'         => $normalized,
                'payload'       => $payload,
                'message'       => 'Interakt API key not configured yet; welcome payload logged.',
            ];
        }

        $status = 'failed';
        $providerResponse = null;

        try {
            $headers = [
                'Authorization' => 'Basic ' . $settings['api_key'],
                'Content-Type'  => 'application/json',
            ];

            // 1. Track/create user profile in Interakt CRM so contact attributes stay synced
            if ($user) {
                try {
                    Http::withHeaders($headers)
                        ->timeout(8)
                        ->post($settings['track_user_url'], [
                            'userId'      => (string) $user->id,
                            'phoneNumber' => $normalized,
                            'countryCode' => $settings['country_code'],
                            'traits'      => array_filter([
                                'name'         => $recipientName,
                                'email'        => $user->email,
                                'account_type' => $accountKind,
                                'account_id'   => $accountCode,
                                'city'         => $user->city ?? null,
                            ], fn ($v) => $v !== null && $v !== ''),
                        ]);
                } catch (\Throwable $trackEx) {
                    Log::warning('Interakt track user skipped: ' . $trackEx->getMessage());
                }
            }

            // 2. Immediately send the approved WhatsApp Template message
            $res = Http::withHeaders($headers)
                ->timeout(10)
                ->post($settings['api_url'], $payload);

            $providerResponse = $res->body();
            $status = $res->successful() ? 'sent' : 'failed';

            if ($res->failed()) {
                Log::warning('Interakt WhatsApp template send failed', [
                    'status' => $res->status(),
                    'body'   => $providerResponse,
                    'phone'  => $normalized,
                ]);
            }
        } catch (\Throwable $e) {
            $status = 'failed';
            $providerResponse = $e->getMessage();
            Log::warning('Interakt WhatsApp exception: ' . $e->getMessage());
        }

        $this->writeLog($user?->id, $normalized, $logSummary, $status, $providerResponse);

        return [
            'success'       => ($status === 'sent'),
            'status'        => $status,
            'template_name' => $templateName,
            'phone'         => $normalized,
            'payload'       => $payload,
            'message'       => $status === 'sent'
                ? "Immediate WhatsApp welcome message sent to {$settings['country_code']} {$normalized} via Interakt."
                : 'Interakt WhatsApp dispatch attempted (' . $status . ').',
        ];
    }

    private function writeLog(?int $userId, string $phone, string $message, string $status, ?string $providerResponse = null): void
    {
        try {
            if (Schema::hasTable('sms_logs')) {
                DB::table('sms_logs')->insert([
                    'user_id'           => $userId,
                    'phone'             => $phone,
                    'sms_type'          => 'whatsapp_welcome',
                    'message'           => $message,
                    'provider'          => 'interakt',
                    'status'            => $status,
                    'provider_response' => $providerResponse,
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Could not insert Interakt WhatsApp log: ' . $e->getMessage());
        }
    }
}
