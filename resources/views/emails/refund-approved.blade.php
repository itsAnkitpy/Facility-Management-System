<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Refund Approved</title>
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

        .success-badge {
            background: #10b981;
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            display: inline-block;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .amount-box {
            background: #ecfdf5;
            border: 2px solid #10b981;
            border-radius: 12px;
            padding: 24px;
            text-align: center;
            margin: 24px 0;
        }

        .amount-label {
            color: #065f46;
            font-size: 14px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }

        .amount-value {
            color: #059669;
            font-size: 36px;
            font-weight: 700;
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

        .refunded-days {
            background: #f9fafb;
            border-left: 4px solid #10b981;
            padding: 16px;
            margin: 20px 0;
        }

        .refunded-day-item {
            padding: 8px 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .refunded-day-item:last-child {
            border-bottom: none;
        }

        .info-box {
            background: #fef3c7;
            border-left: 4px solid #f59e0b;
            padding: 16px;
            margin: 20px 0;
        }

        .stripe-ref {
            background: #f3f4f6;
            padding: 12px;
            border-radius: 6px;
            font-family: monospace;
            font-size: 12px;
            color: #6b7280;
            word-break: break-all;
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
            <span class="success-badge">✓ REFUND APPROVED</span>
            <h1 style="color: #1f2937; margin: 20px 0;">Your Refund Has Been Processed</h1>
            <p style="color: #6b7280;">Great news! Your refund request has been approved.</p>
        </div>

        <div class="amount-box">
            <div class="amount-label">Refund Amount</div>
            <div class="amount-value">${{ number_format($refundAmount, 2) }}</div>
        </div>

        <h3 style="color: #1f2937; margin: 30px 0 15px 0;">Refund Details</h3>
        <table class="details-table">
            <tr>
                <td>Guest Name</td>
                <td>{{ $booking->guest_name }}</td>
            </tr>
            <tr>
                <td>Facility</td>
                <td>{{ $facility->name }}</td>
            </tr>
            <tr>
                <td>Location</td>
                <td>{{ $site->name }}</td>
            </tr>
            <tr>
                <td>Bookings Refunded</td>
                <td>{{ $refundedBookings->count() }} {{ Str::plural('day', $refundedBookings->count()) }}</td>
            </tr>
        </table>

        @if($refundedBookings->count() > 1)
            <div class="refunded-days">
                <strong style="color: #065f46;">📅 Refunded Dates:</strong>
                @foreach($refundedBookings as $refundedBooking)
                    <div class="refunded-day-item">
                        <strong>{{ $refundedBooking->public_id }}</strong> —
                        {{ $refundedBooking->start_datetime->timezone($timezone)->format('M d, Y') }}
                        ({{ $refundedBooking->start_datetime->timezone($timezone)->format('g:i A') }} -
                        {{ $refundedBooking->end_datetime->timezone($timezone)->format('g:i A') }})
                        — ${{ number_format($refundedBooking->refund_amount ?? $refundedBooking->total_amount, 2) }}
                    </div>
                @endforeach
            </div>
        @else
            <div class="refunded-days">
                <strong style="color: #065f46;">📅 Refunded Booking:</strong>
                <div class="refunded-day-item">
                    <strong>{{ $refundedBookings->first()->public_id }}</strong><br>
                    {{ $refundedBookings->first()->start_datetime->timezone($timezone)->format('l, F j, Y') }}<br>
                    {{ $refundedBookings->first()->start_datetime->timezone($timezone)->format('g:i A') }} -
                    {{ $refundedBookings->first()->end_datetime->timezone($timezone)->format('g:i A') }}
                </div>
            </div>
        @endif

        <div class="info-box">
            <strong>⏳ When will I receive my refund?</strong>
            <p style="margin: 8px 0 0 0;">
                Your refund has been submitted to your original payment method.
                Depending on your bank, it may take <strong>5-10 business days</strong>
                to appear on your statement.
            </p>
        </div>

        <div class="stripe-ref">
            <strong>Payment Reference:</strong><br>
            {{ $refundId }}
        </div>

        <div class="footer">
            <p>Questions about your refund? Contact us at {{ $site->name }}</p>
            <p style="margin: 10px 0 0 0;">© {{ date('Y') }} Facility Management System</p>
        </div>
    </div>
</body>

</html>