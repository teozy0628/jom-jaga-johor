<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Password Reset Verification Code</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; background-color: #f8fafc; margin: 0; padding: 24px; color: #0f172a;">
    <div style="max-width: 520px; margin: 0 auto; background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; overflow: hidden;">
        <div style="background: linear-gradient(90deg, #002B7F, #DA291C); padding: 20px 24px; color: #ffffff;">
            <div style="font-size: 11px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; opacity: 0.9;">
                Johor Tourism Year 2026
            </div>
            <h1 style="margin: 6px 0 0; font-size: 20px;">Jom Jaga Johor — Password Reset</h1>
        </div>

        <div style="padding: 24px;">
            <p style="margin: 0 0 12px; font-size: 14px; line-height: 1.6;">
                Hello <strong>{{ $user->name }}</strong>,
            </p>
            <p style="margin: 0 0 18px; font-size: 14px; line-height: 1.6; color: #475569;">
                We received a request to reset your Jom Jaga Johor mobile/web account password. Enter the 6-digit verification code below inside the app:
            </p>

            <div style="background: #eff6ff; border: 1px dashed #3b82f6; border-radius: 12px; padding: 18px; text-align: center; margin-bottom: 18px;">
                <span style="font-family: 'Courier New', monospace; font-size: 32px; font-weight: 900; letter-spacing: 8px; color: #002B7F;">
                    {{ $code }}
                </span>
            </div>

            <p style="margin: 0 0 10px; font-size: 12px; color: #64748b;">
                This code expires in <strong>{{ $expiresMinutes }} minutes</strong>. If you did not request a password reset, you can safely ignore this email.
            </p>
        </div>

        <div style="background: #f1f5f9; padding: 14px 24px; font-size: 11px; color: #64748b; text-align: center;">
            Tourism Complaint Management System • Johor Tourism Year 2026
        </div>
    </div>
</body>
</html>
