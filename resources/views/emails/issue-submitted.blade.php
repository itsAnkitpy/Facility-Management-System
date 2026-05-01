<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Issue Submitted</title>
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

        .header {
            text-align: center;
            margin-bottom: 24px;
        }

        .header-icon {
            font-size: 48px;
            margin-bottom: 12px;
        }

        .header-title {
            font-size: 24px;
            font-weight: 600;
            color: #111827;
            margin: 0;
        }

        .request-id {
            display: inline-block;
            background: #fef3c7;
            color: #92400e;
            font-size: 20px;
            font-weight: bold;
            padding: 8px 16px;
            border-radius: 8px;
            margin: 16px 0;
        }

        .info-box {
            background: #f8fafc;
            border-radius: 8px;
            padding: 20px;
            margin: 24px 0;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e5e7eb;
        }

        .info-row:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }

        .info-label {
            color: #6b7280;
            font-size: 14px;
        }

        .info-value {
            color: #111827;
            font-weight: 500;
        }

        .next-steps {
            background: #eff6ff;
            border-left: 4px solid #3b82f6;
            padding: 16px;
            margin: 24px 0;
            border-radius: 0 8px 8px 0;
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
    </style>
</head>

<body>
    <div class="email-wrapper">
        <div class="email-content">
            <div class="header">
                <div class="header-icon">📋</div>
                <h1 class="header-title">Issue Reported Successfully</h1>
            </div>

            <p>Dear <strong>{{ $issue->name }}</strong>,</p>

            <p>
                Your issue has been submitted and logged in our system.
                Our team will review it and take appropriate action.
            </p>

            <div style="text-align: center;">
                <span class="request-id">{{ $issue->public_id }}</span>
                <p style="color: #6b7280; font-size: 14px; margin-top: 8px;">
                    Save this ID to track your request
                </p>
            </div>

            <div class="info-box">
                <div class="info-row">
                    <span class="info-label">Category</span>
                    <span class="info-value">{{ $issue->category?->name ?? 'General' }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Type</span>
                    <span class="info-value">{{ $issue->type === 'outside' ? 'Outside Unit' : 'Inside Unit' }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Priority</span>
                    <span class="info-value">{{ ucfirst($issue->category?->priority ?? 'Medium') }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Expected Resolution</span>
                    <span class="info-value">Within {{ $issue->category?->sla_hours ?? 24 }} hours</span>
                </div>
            </div>

            <div class="next-steps">
                <strong>📌 What's Next?</strong>
                <ul style="margin: 12px 0 0 0; padding-left: 20px;">
                    <li>Our team will review your issue</li>
                    <li>A caretaker or vendor will be assigned</li>
                    <li>You'll receive updates via email</li>
                    <li>Track progress using your Request ID</li>
                </ul>
            </div>

            <div class="footer">
                <p class="footer-text">
                    This is an automated message from Facility Management System.
                    <br>
                    Unit {{ $issue->unit_number }} | Submitted {{ $issue->created_at->format('M d, Y H:i') }}
                </p>
            </div>
        </div>
    </div>
</body>

</html>