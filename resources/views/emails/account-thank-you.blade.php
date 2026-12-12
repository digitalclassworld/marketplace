<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Welcome to Digital Class Marketplace</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; background-color: #f8fafc; margin: 0; padding: 24px; color: #0f172a;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden;">
        <div style="background: linear-gradient(135deg, #0f172a, #4f46e5); color: #ffffff; padding: 24px 28px;">
            <h2 style="margin: 0; font-size: 21px;">Thank You for Joining Digital Class!</h2>
            <p style="margin: 6px 0 0; font-size: 13px; opacity: 0.9;">
                {{ $accountKind === 'seller' ? 'Seller & Business Partner Portal' : 'Customer & Learning Portal' }}
            </p>
        </div>
        <div style="padding: 28px;">
            <p style="margin: 0 0 14px; font-size: 15px;">Hello <strong>{{ $user->name }}</strong>,</p>
            @if($accountKind === 'seller')
                <p style="margin: 0 0 16px; font-size: 14px; line-height: 1.6; color: #334155;">
                    Thank you for creating your Seller account on <strong>Digital Class Marketplace</strong>! Your seller profile is registered and ready inside your dashboard.
                </p>
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 18px; margin: 0 0 18px; font-size: 13px;">
                    @if($sellerCode)
                        <p style="margin: 0 0 6px;"><strong>Seller ID:</strong> {{ $sellerCode }}</p>
                    @endif
                    @if($businessName)
                        <p style="margin: 0 0 6px;"><strong>Store / Business Name:</strong> {{ $businessName }}</p>
                    @endif
                    <p style="margin: 0 0 6px;"><strong>Registered Email:</strong> {{ $user->email }}</p>
                    @if($user->phone)
                        <p style="margin: 0;"><strong>Verified Mobile:</strong> {{ $user->phone }}</p>
                    @endif
                </div>
                <p style="margin: 0 0 18px;">
                    <a href="{{ url('/seller/dashboard') }}" style="display: inline-block; background: #4f46e5; color: #ffffff; text-decoration: none; font-weight: bold; padding: 11px 22px; border-radius: 8px; font-size: 14px;">
                        Go to Seller Dashboard &rarr;
                    </a>
                </p>
            @else
                <p style="margin: 0 0 16px; font-size: 14px; line-height: 1.6; color: #334155;">
                    Thank you for creating your account on <strong>Digital Class Marketplace</strong>! Your customer account is active immediately—you can enroll in courses, hire verified experts, shop products, and message institutes directly.
                </p>
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px 18px; margin: 0 0 18px; font-size: 13px;">
                    <p style="margin: 0 0 6px;"><strong>Account Email:</strong> {{ $user->email }}</p>
                    @if($user->profession)
                        <p style="margin: 0 0 6px;"><strong>Profile Type:</strong> {{ $user->profession }}</p>
                    @endif
                    @if($user->phone)
                        <p style="margin: 0;"><strong>Mobile Number:</strong> {{ $user->phone }}</p>
                    @endif
                </div>
                <p style="margin: 0 0 18px;">
                    <a href="{{ url('/courses') }}" style="display: inline-block; background: #4f46e5; color: #ffffff; text-decoration: none; font-weight: bold; padding: 11px 22px; border-radius: 8px; font-size: 14px;">
                        Explore Courses &amp; Marketplace &rarr;
                    </a>
                </p>
            @endif
            <p style="margin: 16px 0 0; font-size: 13px; color: #64748b;">
                Thank you for choosing us,<br>
                <strong>Digital Class Marketplace Team</strong>
            </p>
        </div>
    </div>
</body>
</html>
