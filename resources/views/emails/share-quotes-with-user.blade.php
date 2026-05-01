<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Quotes</title>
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
            color: #059669;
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

        .request-id {
            font-size: 24px;
            font-weight: bold;
            color: #dc2626;
            text-align: center;
            margin-bottom: 16px;
        }

        .quote-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 16px;
            margin: 12px 0;
        }

        .quote-vendor {
            font-weight: 600;
            color: #111827;
            margin-bottom: 4px;
        }

        .quote-amount {
            font-size: 24px;
            font-weight: bold;
            color: #059669;
        }

        .quote-notes {
            color: #6b7280;
            font-size: 14px;
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px solid #e5e7eb;
        }

        .cta-button {
            display: block;
            width: 100%;
            text-align: center;
            background: #059669;
            color: white !important;
            padding: 16px 32px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            font-size: 16px;
            margin: 24px 0;
        }

        .info-text {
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
            <div class="logo-section">
                <div class="logo">📋 Quotes Ready</div>
            </div>

            <h1 class="title">Review Your Quotes</h1>

            <p class="description">
                We've received quotes for your maintenance request. Please review and select a vendor to proceed.
            </p>

            <div class="request-id">{{ $issue->public_id }}</div>

            <div class="info-box">
                <strong>Issue:</strong> {{ $issue->category?->name ?? 'N/A' }}<br>
                <strong>Description:</strong> {{ Str::limit($issue->description, 100) }}
            </div>

            <h3>Quotes Received:</h3>

            @foreach($quotes as $quote)
                <div class="quote-card">
                    <div class="quote-vendor">{{ $quote->vendor->company_name ?? $quote->vendor->name }}</div>
                    <div class="quote-amount">${{ number_format($quote->amount, 2) }}</div>
                    @if($quote->notes)
                        <div class="quote-notes">{{ $quote->notes }}</div>
                    @endif
                </div>
            @endforeach

            <a href="{{ $reviewUrl }}" class="cta-button">
                Review & Select Vendor →
            </a>

            <div class="info-text">
                <p style="margin: 0; color: #1e40af; font-size: 14px;">
                    💡 <strong>Tip:</strong> You can also mark the issue as "Resolved Externally" if you've already
                    fixed it yourself or hired someone else.
                </p>
            </div>

            <div class="footer">
                <p class="footer-text">
                    This is an automated message from Facility Management System.
                    <br>
                    If you have questions, please contact your property manager.
                </p>
            </div>
        </div>
    </div>
</body>

</html>