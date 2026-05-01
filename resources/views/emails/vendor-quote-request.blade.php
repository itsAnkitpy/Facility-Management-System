<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quote Request</title>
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
            color: #ea580c;
        }

        .title {
            font-size: 24px;
            font-weight: 600;
            color: #111827;
            margin-bottom: 16px;
        }

        .description {
            color: #6b7280;
            margin-bottom: 24px;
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

        .description-box {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 16px;
            margin: 24px 0;
            border-radius: 0 8px 8px 0;
        }

        .cta-button {
            display: block;
            width: 100%;
            text-align: center;
            background: #ea580c;
            color: white !important;
            padding: 16px 32px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 16px;
            margin: 24px 0;
        }

        .warning-box {
            background: #fef2f2;
            border-left: 4px solid #ef4444;
            padding: 16px;
            margin: 24px 0;
            border-radius: 0 8px 8px 0;
        }

        .warning-text {
            color: #991b1b;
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
    </style>
</head>

<body>
    <div class="email-wrapper">
        <div class="email-content">
            <div class="logo-section">
                <div class="logo">💰 Quote Request</div>
            </div>

            <h1 class="title">You've Been Requested to Provide a Quote</h1>

            <p class="description">
                A property manager has requested a quote from you for a maintenance issue.
                Please review the details below and submit your quote.
            </p>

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

            <div class="description-box">
                <strong>Issue Description:</strong><br>
                {{ $quote->issue->description }}
            </div>

            <a href="{{ $quoteUrl }}" class="cta-button">
                Submit Your Quote →
            </a>

            <div class="warning-box">
                <p class="warning-text">
                    ⏰ This quote request expires in <strong>48 hours</strong>.
                    Please submit your quote before {{ $quote->created_at->addHours(48)->format('M d, Y H:i') }}.
                </p>
            </div>

            <div class="footer">
                <p class="footer-text">
                    This is an automated message from Facility Management System.
                    <br>
                    If you did not expect this email, please ignore it.
                </p>
            </div>
        </div>
    </div>
</body>

</html>