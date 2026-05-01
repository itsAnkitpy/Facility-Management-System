<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Issue Resolved</title>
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

        .success-banner {
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
            color: white;
            text-align: center;
            padding: 24px;
            border-radius: 8px;
            margin-bottom: 24px;
        }

        .success-icon {
            font-size: 48px;
            margin-bottom: 12px;
        }

        .success-title {
            font-size: 24px;
            font-weight: 600;
            margin: 0;
        }

        .request-id {
            display: inline-block;
            background: #d1fae5;
            color: #065f46;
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

        .resolution-notes {
            background: #ecfdf5;
            border-left: 4px solid #10b981;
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
            <div class="success-banner">
                <div class="success-icon">✅</div>
                <h1 class="success-title">Issue Resolved!</h1>
                <span class="request-id">{{ $issue->public_id }}</span>
            </div>

            <p>Dear <strong>{{ $issue->name }}</strong>,</p>

            <p>
                Great news! Your reported issue has been resolved.
                Thank you for bringing this to our attention.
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
                    <span class="info-label">Resolved</span>
                    <span class="info-value">{{ $issue->resolved_at?->format('M d, Y H:i') ?? 'Just now' }}</span>
                </div>
                @if($issue->assigned_to_name)
                    <div class="info-row">
                        <span class="info-label">Handled By</span>
                        <span class="info-value">{{ $issue->assigned_to_name }}</span>
                    </div>
                @endif
            </div>

            @if($issue->resolution_notes)
                <div class="resolution-notes">
                    <strong>📝 Resolution Notes:</strong>
                    <p style="margin: 12px 0 0 0;">{{ $issue->resolution_notes }}</p>
                </div>
            @endif

            <p style="color: #6b7280; font-size: 14px;">
                If you have any concerns about this resolution, please contact the property management office.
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