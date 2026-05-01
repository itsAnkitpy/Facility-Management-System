<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            line-height: 1.6;
            color: #1f2937;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f3f4f6;
        }

        .container {
            background-color: #ffffff;
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: 50%;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .icon svg {
            width: 30px;
            height: 30px;
            color: white;
        }

        h1 {
            color: #059669;
            font-size: 24px;
            margin: 0;
        }

        .otp-box {
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
            border: 2px solid #10b981;
            border-radius: 12px;
            padding: 24px;
            text-align: center;
            margin: 30px 0;
        }

        .otp-code {
            font-size: 36px;
            font-weight: 700;
            letter-spacing: 8px;
            color: #047857;
            font-family: monospace;
        }

        .otp-label {
            font-size: 14px;
            color: #6b7280;
            margin-top: 8px;
        }

        .info {
            background-color: #f9fafb;
            border-radius: 8px;
            padding: 16px;
            margin-top: 20px;
        }

        .info-item {
            display: flex;
            align-items: center;
            margin-bottom: 8px;
            font-size: 14px;
            color: #4b5563;
        }

        .info-item:last-child {
            margin-bottom: 0;
        }

        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            font-size: 12px;
            color: #9ca3af;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <div class="icon">
                <svg fill="none" stroke="white" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
            </div>
            <h1>Verify Your Email</h1>
        </div>

        <p>You're registering as a resident. Please use the verification code below to confirm your email address:</p>

        <div class="otp-box">
            <div class="otp-code">{{ $otpCode }}</div>
            <div class="otp-label">Verification Code</div>
        </div>

        <div class="info">
            <div class="info-item">
                ⏱️ This code expires in <strong>&nbsp;5 minutes</strong>
            </div>
            <div class="info-item">
                🔒 Never share this code with anyone
            </div>
            <div class="info-item">
                ❓ If you didn't request this, please ignore this email
            </div>
        </div>

        <div class="footer">
            <p>This is an automated message from the Facility Management System.</p>
            <p>Please do not reply to this email.</p>
        </div>
    </div>
</body>

</html>