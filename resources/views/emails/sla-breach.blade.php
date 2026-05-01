<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SLA Exceeded</title>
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

        .warning-banner {
            background: linear-gradient(135deg, #dc2626 0%, #ef4444 100%);
            color: white;
            text-align: center;
            padding: 24px;
            border-radius: 8px;
            margin-bottom: 24px;
        }

        .warning-icon {
            font-size: 48px;
            margin-bottom: 12px;
        }

        .warning-title {
            font-size: 24px;
            font-weight: 600;
            margin: 0;
        }

        .request-id {
            display: inline-block;
            background: #fee2e2;
            color: #991b1b;
            font-size: 18px;
            font-weight: bold;
            padding: 8px 16px;
            border-radius: 8px;
            margin: 8px 0 0 0;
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

        .overdue-badge {
            background: #fee2e2;
            color: #991b1b;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .action-box {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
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
            <div class="warning-banner">
                <div class="warning-icon">⚠️</div>
                <h1 class="warning-title">SLA Exceeded</h1>
                <span class="request-id">{{ $issue->public_id }}</span>
            </div>

            <p>Dear <strong>{{ $issue->name }}</strong>,</p>

            <p>
                We regret to inform you that the expected resolution time for your reported issue
                has been exceeded. Our team has been notified and is prioritizing your request.
            </p>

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
                    <span class="info-label">Reported</span>
                    <span class="info-value">{{ $issue->created_at->format('M d, Y H:i') }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Expected By</span>
                    <span class="info-value">
                        {{ $issue->sla_due_at?->format('M d, Y H:i') ?? 'N/A' }}
                        <span class="overdue-badge">OVERDUE</span>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label">Current Status</span>
                    <span class="info-value">{{ ucfirst(str_replace('_', ' ', $issue->status)) }}</span>
                </div>
                @if($issue->assigned_to_name)
                    <div class="info-row">
                        <span class="info-label">Assigned To</span>
                        <span class="info-value">{{ $issue->assigned_to_name }}</span>
                    </div>
                @endif
            </div>

            <div class="action-box" style="background: #fee2e2; border-left: 4px solid #dc2626;">
                <strong>🚨 Want to Escalate This Issue?</strong>
                <p style="margin: 12px 0 0 0;">
                    If you feel this issue needs urgent attention, you can escalate it to management:
                </p>
                <ol style="margin: 12px 0 0 0; padding-left: 20px;">
                    <li>Visit the kiosk or use <strong>"Track Request"</strong> on your device</li>
                    <li>Enter your Request ID: <strong>{{ $issue->public_id }}</strong></li>
                    <li>Click the <strong>"Escalate"</strong> button</li>
                    <li>Verify your identity with OTP</li>
                </ol>
                <p style="margin: 12px 0 0 0; font-size: 14px; color: #991b1b;">
                    Escalation will notify senior management and prioritize your request.
                </p>
            </div>

            <div class="action-box">
                <strong>📋 Current Status:</strong>
                <ul style="margin: 12px 0 0 0; padding-left: 20px;">
                    <li>Your issue has exceeded the expected resolution time</li>
                    <li>Our team has been notified</li>
                    <li>You may escalate if you need faster resolution</li>
                </ul>
            </div>

            <p style="color: #6b7280; font-size: 14px;">
                If you need immediate assistance, please contact the property management office directly.
            </p>

            <div class="footer">
                <p class="footer-text">
                    This is an automated message from Facility Management System.
                    <br>
                    Unit {{ $issue->unit_number }}
                </p>
            </div>
        </div>
    </div>
</body>

</html>