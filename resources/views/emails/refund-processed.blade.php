<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Refund Processed</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f4f4f4;
        }

        .container {
            background: white;
            border-radius: 8px;
            padding: 40px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .refund-badge {
            background: #8b5cf6;
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            display: inline-block;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .refund-amount {
            background: linear-gradient(135deg, #8b5cf6 0%, #6366f1 100%);
            color: white;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
            margin: 30px 0;
        }

        .refund-amount h2 {
            margin: 0;
            font-size: 48px;
            font-weight: bold;
        }

        .refund-amount p {
            margin: 10px 0 0 0;
            opacity: 0.9;
        }

        .details-table {
            width: 100%;
            margin: 20px 0;
            border-collapse: collapse;
        }

        .details-table tr {
            border-bottom: 1px solid #e5e7eb;
        }

        .details-table td {
            padding: 12px 8px;
        }

        .details-table td:first-child {
            color: #6b7280;
            font-weight: 500;
            width: 40%;
        }

        .details-table td:last-child {
            color: #1f2937;
            font-weight: 600;
        }

        .timeline {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 16px;
            margin: 20px 0;
        }

        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            font-size: 14px;
            color: #6b7280;
            text-align: center;
        }
    </style>
</head>

<body>
    <div class="container">
        <div style="text-align: center;">
            <span class="refund-badge">💰 REFUND PROCESSED</span>
            <h1 style="color: #1f2937; margin: 20px 0;">Refund Confirmed</h1>
            <p style="color: #6b7280;">Your refund has been successfully processed</p>
        </div>

        <div class="refund-amount">
            <p style="font-size: 16px; margin: 0;">Refund Amount</p>
            <h2>${{ number_format($refundAmount, 2) }}</h2>
            <p>Booking ID: {{ $booking->public_id }}</p>
        </div>

        <div class="timeline">
            <strong>⏱️ Expected Timeline:</strong>
            <p style="margin: 8px 0 0 0;">
                The refund will appear in your original payment method within <strong>5-7 business days</strong>.
                The exact timing depends on your bank or card issuer.
            </p>
        </div>

        <h3 style="color: #1f2937; margin: 30px 0 15px 0;">Refund Details</h3>
        <table class="details-table">
            <tr>
                <td>Booking ID</td>
                <td>{{ $booking->public_id }}</td>
            </tr>
            <tr>
                <td>Guest Name</td>
                <td>{{ $booking->guest_name }}</td>
            </tr>
            <tr>
                <td>Facility</td>
                <td>{{ $facility->name }}</td>
            </tr>
            <tr>
                <td>Original Amount</td>
                <td>${{ number_format($booking->total_amount, 2) }}</td>
            </tr>
            <tr>
                <td>Refund Amount</td>
                <td style="color: #8b5cf6;">${{ number_format($refundAmount, 2) }}</td>
            </tr>
            <tr>
                <td>Processed On</td>
                <td>{{ now()->format('F j, Y - g:i A') }}</td>
            </tr>
        </table>

        <div style="background: #f0f9ff; padding: 16px; border-radius: 6px; margin: 20px 0;">
            <strong>📧 Questions about your refund?</strong>
            <p style="margin: 8px 0 0 0;">
                If you don't see the refund in your account after 7 business days,
                please contact your bank or reach out to us with your Booking ID.
            </p>
        </div>

        <div class="footer">
            <p>Contact us at {{ $site->name }} for assistance</p>
            <p style="margin: 10px 0 0 0;">© {{ date('Y') }} Facility Management System</p>
        </div>
    </div>
</body>

</html>