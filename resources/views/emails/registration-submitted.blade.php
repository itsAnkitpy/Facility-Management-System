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

        h1 {
            color: #059669;
            font-size: 24px;
            margin: 0;
        }

        .id-box {
            background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
            border: 2px solid #10b981;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            margin: 24px 0;
        }

        .id-code {
            font-size: 28px;
            font-weight: 700;
            color: #047857;
            font-family: monospace;
        }

        .id-label {
            font-size: 14px;
            color: #6b7280;
            margin-top: 4px;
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

        .next-steps {
            background-color: #fef3c7;
            border: 1px solid #f59e0b;
            border-radius: 8px;
            padding: 16px;
            margin: 24px 0;
        }

        .next-steps h3 {
            color: #92400e;
            margin: 0 0 8px 0;
            font-size: 14px;
        }

        .next-steps p {
            color: #92400e;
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
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h1>Registration Submitted</h1>
        </div>

        <p>Hi {{ $registration->name }},</p>

        <p>Your registration has been successfully submitted and is now pending review by the property management team.
        </p>

        <div class="id-box">
            <div class="id-code">{{ $registration->public_id }}</div>
            <div class="id-label">Your Registration ID</div>
        </div>

        <div class="details">
            <div class="detail-row">
                <span class="detail-label">Type</span>
                <span class="detail-value">{{ ucfirst($registration->user_type) }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Unit Number</span>
                <span class="detail-value">{{ $registration->unit_number }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Property</span>
                <span class="detail-value">{{ $site?->name ?? 'N/A' }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Submitted</span>
                <span class="detail-value">{{ $registration->created_at->format('M d, Y h:i A') }}</span>
            </div>
        </div>

        <div class="next-steps">
            <h3>📋 What happens next?</h3>
            <p>Our team will review your registration and documents. You'll receive an email once your registration is
                approved or if any additional information is needed.</p>
        </div>

        <div class="footer">
            <p>This is an automated message from the Facility Management System.</p>
            <p>Please save your Registration ID for future reference.</p>
        </div>
    </div>
</body>

</html>