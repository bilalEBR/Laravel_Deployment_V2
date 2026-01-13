<!DOCTYPE html>
<html>
<head>
    <title>Password Reset OTP</title>
</head>
<body style="font-family: Arial, sans-serif; color: #333;">
    <div style="max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 10px;">
        <h2 style="color: #d1651c; text-align: center;">Reset Your Password</h2>
        <p>Hello,</p>
        <p>You requested a password reset for your Tossa menu account. Please use the following One-Time Password (OTP) to complete the process:</p>
        
        <div style="background: #f8f9fa; padding: 20px; text-align: center; font-size: 32px; font-weight: bold; letter-spacing: 10px; color: #d1651c; margin: 20px 0;">
            {{ $otp }}
        </div>

        <p><strong>Note:</strong> This code is valid for 10 minutes only.</p>
        <p>If you did not request this, please ignore this email or contact support.</p>
        <hr style="border: none; border-top: 1px solid #eee; margin: 20px 0;">
        <p style="font-size: 12px; color: #777; text-align: center;">Sent from Tossa menu</p>
    </div>
</body>
</html>