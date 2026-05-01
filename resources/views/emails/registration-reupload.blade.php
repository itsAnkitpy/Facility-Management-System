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
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            border-radius: 50%;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        h1 {
            color: #d97706;
            font-size: 24px;
            margin: 0;
        }

        .alert-banner {
            background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
            border: 2px solid #f59e0b;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            margin: 24px 0;
        }

        .alert-banner h2 {
            color: #92400e;
            margin: 0 0 8px 0;
            font-size: 18px;
        }

        .alert-banner p {
            color: #92400e;
            margin: 0;
            font-size: 14px;
        }

        .remarks-box {
            background-color: #fef2f2;
            border: 1px solid #ef4444;
            border-radius: 8px;
            padding: 20px;
            margin: 24px 0;
        }

        .remarks-box h3 {
            color: #b91c1c;
            margin: 0 0 12px 0;
            font-size: 14px;
        }

        .remarks-box p {
            color: #7f1d1d;
            margin: 0;
            font-size: 14px;
            white-space: pre-wrap;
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

        .action-box {
            background-color: #eff6ff;
            border: 1px solid #3b82f6;
            border-radius: 8px;
            padding: 16px;
            margin: 24px 0;
            text-align: center;
        }

        .action-box h3 {
            color: #1d4ed8;
            margin: 0 0 8px 0;
            font-size: 14px;
        }

        .action-box p {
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
                <svg fill="none" stroke="white" viewBox="0 0 24 24" width="30" height="30">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <h1>Update Requested</h1>
        </div>

        <div class="alert-banner">
            <h2>📋 Information Update Required</h2>
            <p>The admin has reviewed your registration and needs you to update some details</p>
        </div>

        <p>Hi {{ $registration->name }},</p>

        <p>The property management team has reviewed your registration ({{ $registration->public_id }}) and is requesting
            you to update your information as per the instructions below.</p>

        <div class="remarks-box">
            <h3>📝 Instructions for Reupload:</h3>
            <p>{{ $remarks }}</p>
        </div>

        <div class="details">
            <div class="detail-row">
                <span class="detail-label">Registration ID</span>
                <span class="detail-value">{{ $registration->public_id }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Property</span>
                <span class="detail-value">{{ $site?->name ?? 'N/A' }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Status</span>
                <span class="detail-value" style="color: #d97706;">Requires Update</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Reviewed On</span>
                <span
                    class="detail-value">{{ $registration->reviewed_at?->format('M d, Y h:i A') ?? now()->format('M d, Y h:i A') }}</span>
            </div>
        </div>

        <div class="action-box">
            <h3>🔄 How to update your registration</h3>
            <p>Log in to your dashboard and visit the Registration section to re-upload documents or update your
                information as per the admin's instructions above.</p>
        </div>

        <div class="footer">
            <p>This is an automated message from the Facility Management System.</p>
            <p>If you have questions, please contact the property management office.</p>
        </div>
    </div>
</body>

</html>
