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
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            border-radius: 50%;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        h1 {
            color: #059669;
            font-size: 28px;
            margin: 0;
        }

        .subtitle {
            color: #6b7280;
            font-size: 16px;
            margin-top: 8px;
        }

        .success-banner {
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
            border: 2px solid #10b981;
            border-radius: 12px;
            padding: 24px;
            text-align: center;
            margin: 24px 0;
        }

        .success-banner h2 {
            color: #047857;
            margin: 0 0 8px 0;
            font-size: 20px;
        }

        .success-banner p {
            color: #065f46;
            margin: 0;
        }

        .details {
            background-color: #f9fafb;
            border-radius: 8px;
            padding: 20px;
            margin: 24px 0;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #e5e7eb;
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
            font-weight: 500;
            font-size: 14px;
        }

        .welcome-box {
            background-color: #eff6ff;
            border: 1px solid #3b82f6;
            border-radius: 8px;
            padding: 16px;
            margin: 24px 0;
        }

        .welcome-box h3 {
            color: #1d4ed8;
            margin: 0 0 8px 0;
            font-size: 14px;
        }

        .welcome-box p {
            color: #1e40af;
            margin: 0;
            font-size: 14px;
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
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h1>Welcome!</h1>
            <p class="subtitle">Your registration has been approved</p>
        </div>

        <div class="success-banner">
            <h2>✓ Registration Approved</h2>
            <p>You are now officially registered at {{ $site?->name ?? 'the property' }}</p>
        </div>

        <p>Hi {{ $registration->name }},</p>

        <p>Great news! Your registration ({{ $registration->public_id }}) has been reviewed and approved by the property
            management team.</p>

        <div class="details">
            <div class="detail-row">
                <span class="detail-label">Registration ID</span>
                <span class="detail-value">{{ $registration->public_id }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Status</span>
                <span class="detail-value" style="color: #059669;">Approved ✓</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Type</span>
                <span class="detail-value">{{ ucfirst($registration->user_type) }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Unit Number</span>
                <span class="detail-value">{{ $registration->unit_number }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Approved On</span>
                <span
                    class="detail-value">{{ $registration->reviewed_at?->format('M d, Y h:i A') ?? now()->format('M d, Y h:i A') }}</span>
            </div>
        </div>

        <div class="welcome-box">
            <h3>🏠 What's next?</h3>
            <p>You now have access to all resident amenities. Log in to your dashboard to book facilities and explore
                available services.</p>
        </div>

        <div class="footer">
            <p>This is an automated message from the Facility Management System.</p>
            <p>Welcome to the community!</p>
        </div>
    </div>
</body>

</html>