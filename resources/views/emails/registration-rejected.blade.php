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
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            border-radius: 50%;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        h1 {
            color: #dc2626;
            font-size: 24px;
            margin: 0;
        }

        .reject-banner {
            background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
            border: 2px solid #ef4444;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            margin: 24px 0;
        }

        .reject-banner h2 {
            color: #991b1b;
            margin: 0 0 8px 0;
            font-size: 18px;
        }

        .reject-banner p {
            color: #991b1b;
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

        .contact-box {
            background-color: #f9fafb;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: 16px;
            margin: 24px 0;
            text-align: center;
        }

        .contact-box p {
            color: #6b7280;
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
                <svg fill="none" stroke="white" viewBox="0 0 24 24" width="30" height="30">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <h1>Registration Rejected</h1>
        </div>

        <div class="reject-banner">
            <h2>❌ Your Registration Has Been Rejected</h2>
            <p>Unfortunately, your registration could not be approved</p>
        </div>

        <p>Hi {{ $registration->name }},</p>

        <p>We regret to inform you that your registration ({{ $registration->public_id }}) has been reviewed and
            rejected by the property management team.</p>

        @if($remarks)
            <div class="remarks-box">
                <h3>📝 Reason for Rejection:</h3>
                <p>{{ $remarks }}</p>
            </div>
        @endif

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
                <span class="detail-value" style="color: #dc2626;">Rejected</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Reviewed On</span>
                <span
                    class="detail-value">{{ $registration->reviewed_at?->format('M d, Y h:i A') ?? now()->format('M d, Y h:i A') }}</span>
            </div>
        </div>

        <div class="contact-box">
            <p>If you believe this was a mistake or have questions, please contact the property management office
                directly.</p>
        </div>

        <div class="footer">
            <p>This is an automated message from the Facility Management System.</p>
        </div>
    </div>
</body>

</html>