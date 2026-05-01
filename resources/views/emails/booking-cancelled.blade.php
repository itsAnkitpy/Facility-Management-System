<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Cancelled</title>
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

        .cancelled-badge {
            background: #ef4444;
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            display: inline-block;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .booking-id {
            background: #f9fafb;
            border-left: 4px solid #ef4444;
            padding: 16px;
            margin: 20px 0;
            font-size: 18px;
            font-weight: bold;
            color: #1f2937;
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

        .info-box {
            background: #f0f9ff;
            border-left: 4px solid #3b82f6;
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
            <span class="cancelled-badge">✕ CANCELLED</span>
            <h1 style="color: #1f2937; margin: 20px 0;">Booking Cancelled</h1>
            <p style="color: #6b7280;">Your reservation has been cancelled</p>
        </div>

        <div class="booking-id">
            Booking ID: {{ $booking->public_id }}
        </div>

        <p style="color: #4b5563; margin: 20px 0;">
            This email confirms that your booking has been cancelled. If a refund is applicable,
            it will be processed within 5-7 business days.
        </p>

        <h3 style="color: #1f2937; margin: 30px 0 15px 0;">Cancelled Booking Details</h3>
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
                <td>Original Start Time</td>
                <td>{{ $booking->local_start_time->format('l, F j, Y - g:i A') }}</td>
            </tr>
            <tr>
                <td>Original End Time</td>
                <td>{{ $booking->local_end_time->format('l, F j, Y - g:i A') }}</td>
            </tr>
            <tr>
                <td>Amount Paid</td>
                <td>${{ number_format($booking->total_amount, 2) }}</td>
            </tr>
        </table>

        <div class="info-box">
            <strong>💡 Want to book again?</strong>
            <p style="margin: 8px 0 0 0;">
                You can make a new booking anytime through our facility booking system.
                We appreciate your understanding!
            </p>
        </div>

        <div class="footer">
            <p>Questions? Contact us at {{ $site->name }}</p>
            <p style="margin: 10px 0 0 0;">© {{ date('Y') }} Facility Management System</p>
        </div>
    </div>
</body>

</html>