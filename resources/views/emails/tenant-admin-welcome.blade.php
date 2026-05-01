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
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            border-radius: 50%;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        h1 {
            color: #1d4ed8;
            font-size: 28px;
            margin: 0;
        }

        .subtitle {
            color: #6b7280;
            font-size: 16px;
            margin-top: 8px;
        }

        .credentials-box {
            background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
            border: 2px solid #3b82f6;
            border-radius: 12px;
            padding: 24px;
            margin: 24px 0;
        }

        .credentials-box h2 {
            color: #1e40af;
            margin: 0 0 16px 0;
            font-size: 18px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #bfdbfe;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            color: #6b7280;
            font-size: 14px;
        }

        .detail-value {
            color: #1f2937;
            font-weight: 600;
            font-size: 14px;
            word-break: break-all;
        }

        .cta-button {
            display: block;
            text-align: center;
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: #ffffff;
            text-decoration: none;
            padding: 14px 32px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            margin: 24px 0;
        }

        .warning-box {
            background-color: #fffbeb;
            border: 1px solid #f59e0b;
            border-radius: 8px;
            padding: 16px;
            margin: 24px 0;
        }

        .warning-box h3 {
            color: #b45309;
            margin: 0 0 8px 0;
            font-size: 14px;
        }

        .warning-box p {
            color: #92400e;
            margin: 0;
            font-size: 13px;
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
                <svg fill="none" stroke="white" viewBox="0 0 24 24" width="35" height="35">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
            </div>
            <h1>Welcome to {{ $tenantName }}</h1>
            <p class="subtitle">Your admin portal is ready</p>
        </div>

        <p>Hello,</p>

        <p>You have been set up as a <strong>{{ $roleName }}</strong> for <strong>{{ $tenantName }}</strong>.
            Below are your login credentials and portal access details.</p>

        <div class="credentials-box">
            <h2>🔐 Your Login Credentials</h2>
            <div class="detail-row">
                <span class="detail-label">Portal URL</span>
                <span class="detail-value">{{ $loginUrl }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Email</span>
                <span class="detail-value">{{ $adminEmail }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Temporary Password</span>
                <span class="detail-value">{{ $tempPassword }}</span>
            </div>
        </div>

        <a href="{{ $loginUrl }}" class="cta-button">Login to Your Portal →</a>

        <div class="warning-box">
            <h3>⚠️ Important</h3>
            <p>Please change your password after your first login for security purposes. Do not share these credentials with anyone.</p>
        </div>

        <div class="footer">
            <p>This is an automated message from LinkAbode.</p>
            <p>If you did not expect this email, please ignore it.</p>
        </div>
    </div>
</body>

</html>
