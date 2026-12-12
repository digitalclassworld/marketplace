<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\SmsOtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SmsOtpController extends Controller
{
    public function __construct(private SmsOtpService $smsOtpService)
    {
    }

    /**
     * Send a 6-digit SMS verification OTP to the provided mobile number.
     */
    public function send(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone'   => 'required|string|min:10|max:20',
            'email'   => 'nullable|email|max:120',
            'name'    => 'nullable|string|max:100',
            'purpose' => 'nullable|string|in:customer_register,seller_register',
        ]);

        $normalized = $this->smsOtpService->normalizePhone($validated['phone']);
        if (strlen($normalized) < 10) {
            return response()->json([
                'success' => false,
                'message' => 'Please enter a valid 10-digit mobile number.',
            ], 422);
        }

        $purpose = $validated['purpose'] ?? SmsOtpService::PURPOSE_CUSTOMER_REGISTER;
        $result = $this->smsOtpService->sendOtp(
            $normalized,
            $purpose,
            $request->ip(),
            $validated['email'] ?? null,
            $validated['name'] ?? null
        );

        return response()->json($result);
    }

    /**
     * Verify a 6-digit SMS OTP submitted by the user before account registration.
     */
    public function verify(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'phone'   => 'required|string|min:10|max:20',
            'otp'     => 'required|string|digits:6',
            'purpose' => 'nullable|string|in:customer_register,seller_register',
        ]);

        $normalized = $this->smsOtpService->normalizePhone($validated['phone']);
        if (strlen($normalized) < 10) {
            return response()->json([
                'success' => false,
                'message' => 'Please enter a valid 10-digit mobile number.',
            ], 422);
        }

        $purpose = $validated['purpose'] ?? SmsOtpService::PURPOSE_CUSTOMER_REGISTER;
        $result = $this->smsOtpService->verifyOtp($normalized, $validated['otp'], $purpose);

        return response()->json($result, $result['success'] ? 200 : 422);
    }
}
