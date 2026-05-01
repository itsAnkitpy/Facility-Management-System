<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your Issue Report</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: #374151;
            margin: 0;
            padding: 0;
            background-color: #f3f4f6;
        }

        .email-wrapper {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }

        .email-content {
            background: white;
            border-radius: 12px;
            padding: 32px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .logo-section {
            text-align: center;
            margin-bottom: 24px;
        }

        .logo {
            font-size: 28px;
            font-weight: bold;
            color: #dc2626;
        }

        .title {
            font-size: 24px;
            font-weight: 600;
            color: #111827;
            margin-bottom: 16px;
            text-align: center;
        }

        .description {
            color: #6b7280;
            margin-bottom: 24px;
            text-align: center;
        }

        .otp-box {
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            border: 2px solid #fecaca;
            border-radius: 12px;
            padding: 24px;
            text-align: center;
            margin: 24px 0;
        }

        .otp-label {
            font-size: 14px;
            color: #991b1b;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }

        .otp-code {
            font-size: 36px;
            font-weight: bold;
            font-family: 'Courier New', monospace;
            color: #dc2626;
            letter-spacing: 6px;
        }

        .warning-box {
            background: #fffbeb;
            border-left: 4px solid #f59e0b;
            padding: 16px;
            margin: 24px 0;
            border-radius: 0 8px 8px 0;
        }

        .warning-text {
            color: #92400e;
            font-size: 14px;
            margin: 0;
        }

        .footer {
            text-align: center;
            margin-top: 24px;
            padding-top: 24px;
            border-top: 1px solid #e5e7eb;
        }

        .footer-text {
            color: #9ca3af;
            font-size: 12px;
        }

        .highlight {
            color: #dc2626;
            font-weight: 600;
        }
    </style>
</head>

<body>
    <div class="email-wrapper">
        <div class="email-content">
            <div class="logo-section">
                <div class="logo">⚠️ Report Issue</div>
            </div>

            <h1 class="title">Verify Your Issue Report</h1>

            <p class="description">
                Use the verification code below to complete your issue report.
                This ensures we can contact you about the resolution.
            </p>

            <div class="otp-box">
                <div class="otp-label">Your Verification Code</div>
                <div class="otp-code">{{ $code }}</div>
            </div>

            <div class="warning-box">
                <p class="warning-text">
                    🔒 This code expires in <span class="highlight">{{ $expiresIn }}</span>.
                    Do not share this code with anyone.
                </p>
            </div>

            <p class="description">
                If you didn't request this code, please ignore this email.
                This is an automated security measure for issue reporting.
            </p>

            <div class="footer">
                <p class="footer-text">
                    This is an automated message from Facility Management System.
                    <br>
                    Please do not reply to this email.
                </p>
            </div>
        </div>
    </div>
</body>

</html>