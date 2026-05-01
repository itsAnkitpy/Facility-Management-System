<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quote Accepted</title>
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

        .quote-amount {
            font-size: 32px;
            font-weight: bold;
            color: #059669;
            text-align: center;
            margin: 24px 0;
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
            <div class="success-banner">
                <div class="success-icon">🎉</div>
                <h1 class="success-title">Congratulations!</h1>
                <p style="margin: 8px 0 0 0; opacity: 0.9;">Your quote has been accepted</p>
            </div>

            <p>Dear <strong>{{ $quote->vendor->name }}</strong>,</p>

            <p>
                Great news! Your quote for the maintenance request has been accepted.
                You have been assigned to resolve this issue.
            </p>

            <div class="quote-amount">${{ number_format($quote->amount, 2) }}</div>

            <div class="info-box">
                <div class="info-row">
                    <span class="info-label">Request ID</span>
                    <span class="info-value">{{ $quote->issue->public_id }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Category</span>
                    <span class="info-value">{{ $quote->issue->category?->name ?? 'N/A' }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Type</span>
                    <span
                        class="info-value">{{ $quote->issue->type === 'outside' ? 'Outside Unit' : 'Inside Unit' }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label">Location</span>
                    <span class="info-value">Unit {{ $quote->issue->unit_number }}</span>
                </div>
            </div>

            <div
                style="background: #fef3c7; border-left: 4px solid #f59e0b; padding: 16px; margin: 24px 0; border-radius: 0 8px 8px 0;">
                <strong>Issue Description:</strong><br>
                {{ $quote->issue->description }}
            </div>

            <div class="next-steps">
                <strong>📋 Next Steps:</strong>
                <ol style="margin: 12px 0 0 0; padding-left: 20px;">
                    <li>Contact the property manager to schedule the work</li>
                    <li>Complete the work as per the agreed quote</li>
                    <li>Report completion to the property manager</li>
                </ol>
            </div>

            <div class="footer">
                <p class="footer-text">
                    This is an automated message from Facility Management System.
                    <br>
                    If you have questions, please contact the property manager.
                </p>
            </div>
        </div>
    </div>
</body>

</html>