<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verification Code</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f4f4f4;
        }

        .container {
            background: white;
            border-radius: 8px;
            padding: 40px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .otp-code {
            background: #f0f7ff;
            border: 2px dashed #3b82f6;
            border-radius: 8px;
            padding: 20px;
            text-align: center;
            margin: 30px 0;
        }

        .otp-code h1 {
            font-size: 48px;
            margin: 0;
            color: #3b82f6;
            letter-spacing: 8px;
            font-weight: bold;
        }

        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            font-size: 14px;
            color: #6b7280;
            text-align: center;
        }

        .warning {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 12px;
            margin: 20px 0;
            font-size: 14px;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h2 style="color: #1f2937; margin: 0;">Facility Booking Verification</h2>
            <p style="color: #6b7280; margin: 10px 0 0 0;">Enter this code to complete your booking</p>
        </div>

        <div class="otp-code">
            <p style="margin: 0 0 10px 0; color: #6b7280; font-size: 14px;">Your Verification Code</p>
            <h1>{{ $otpCode }}</h1>
            <p style="margin: 10px 0 0 0; color: #6b7280; font-size: 14px;">Valid for 5 minutes</p>
        </div>

        <p style="text-align: center; color: #4b5563;">
            Please enter this code on the booking page to verify your email and continue with your reservation.
        </p>

        <div class="warning">
            <strong>⚠️ Security Notice:</strong> Never share this code with anyone. Our staff will never ask for your
            verification code.
        </div>

        <div class="footer">
            <p>If you didn't request this code, please ignore this email.</p>
            <p style="margin: 10px 0 0 0;">© {{ date('Y') }} Facility Management System</p>
        </div>
    </div>
</body>

</html>