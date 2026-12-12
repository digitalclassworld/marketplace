<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Digital Class Verification OTP</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; background-color: #f8fafc; margin: 0; padding: 24px; color: #0f172a;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden;">
        <div style="background: linear-gradient(135deg, #4f46e5, #7c3aed); color: #ffffff; padding: 22px 28px;">
            <h2 style="margin: 0; font-size: 20px;">Digital Class Marketplace</h2>
            <p style="margin: 4px 0 0; font-size: 13px; opacity: 0.9;">{{ $purposeLabel }} Verification</p>
        </div>
        <div style="padding: 28px;">
            <p style="margin: 0 0 14px; font-size: 15px;">Hello <strong>{{ $recipientName }}</strong>,</p>
            <p style="margin: 0 0 18px; font-size: 14px; line-height: 1.5; color: #475569;">
                Use the 6-digit One-Time Password (OTP) below to verify your account registration on Digital Class:
            </p>
            <div style="text-align: center; background: #f5f3ff; border: 1.5px dashed #7c3aed; border-radius: 10px; padding: 16px; margin: 0 0 18px;">
                <span style="font-size: 30px; font-weight: 800; letter-spacing: 6px; color: #4f46e5; font-family: monospace;">{{ $otp }}</span>
            </div>
            <p style="margin: 0 0 8px; font-size: 13px; color: #64748b;">
                This OTP is valid for <strong>10 minutes</strong>. Do not share this code with anyone for your security.
            </p>
            <p style="margin: 18px 0 0; font-size: 13px; color: #64748b;">
                Warm regards,<br>
                <strong>Digital Class Marketplace Team</strong>
            </p>
        </div>
    </div>
</body>
</html>
