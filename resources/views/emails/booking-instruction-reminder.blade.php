<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Reminder</title>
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

        .reminder-badge {
            background: #3b82f6;
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            display: inline-block;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .booking-id {
            background: #f9fafb;
            border-left: 4px solid #3b82f6;
            padding: 16px;
            margin: 20px 0;
            font-size: 18px;
            font-weight: bold;
            color: #1f2937;
        }

        .booking-id-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 8px;
        }

        .booking-id-item {
            background: #e5e7eb;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            color: #374151;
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

        .schedule-card {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 16px;
            margin: 10px 0;
        }

        .schedule-header {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 8px;
        }

        .day-number {
            background: #3b82f6;
            color: white;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14px;
        }

        .day-date {
            font-weight: 600;
            color: #1f2937;
        }

        .day-time {
            color: #6b7280;
            font-size: 14px;
            margin-left: 40px;
        }

        .day-details {
            display: flex;
            justify-content: space-between;
            margin-left: 40px;
            margin-top: 8px;
            font-size: 14px;
        }

        .instructions-box {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }

        .instructions-box h3 {
            color: #1e40af;
            margin: 0 0 12px 0;
            font-size: 16px;
        }

        .instructions-box ul {
            margin: 0;
            padding-left: 20px;
        }

        .instructions-box li {
            margin-bottom: 8px;
            color: #1f2937;
        }

        .highlight {
            background: #fef3c7;
            padding: 16px;
            border-radius: 6px;
            margin: 20px 0;
        }

        .attachment-note {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            padding: 16px;
            border-radius: 6px;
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

        .amount-badge {
            background: #d1fae5;
            color: #047857;
            padding: 4px 12px;
            border-radius: 6px;
            font-weight: 600;
        }
    </style>
</head>

<body>
    <div class="container">
        <div style="text-align: center;">
            <span class="reminder-badge">⏰ REMINDER</span>
            <h1 style="color: #1f2937; margin: 20px 0;">Your Booking Starts in About 12 Hours!</h1>
            <p style="color: #6b7280;">Here are your booking details and instructions</p>
        </div>

        {{-- Booking Reference(s) --}}
        <div class="booking-id">
            @if($isMultiDay && $groupBookings)
                <div>Booking References ({{ $groupBookings->count() }}-Day Booking)</div>
                <div class="booking-id-list">
                    @foreach($groupBookings as $groupBooking)
                        <span class="booking-id-item">{{ $groupBooking->public_id }}</span>
                    @endforeach
                </div>
            @else
                Booking ID: {{ $booking->public_id }}
            @endif
        </div>

        <h3 style="color: #1f2937; margin: 30px 0 15px 0;">Booking Details</h3>
        <table class="details-table">
            <tr>
                <td>Guest Name</td>
                <td>{{ $booking->guest_name }}</td>
            </tr>
            @if($booking->guest_unit_number)
                <tr>
                    <td>Unit Number</td>
                    <td>{{ $booking->guest_unit_number }}</td>
                </tr>
            @endif
            <tr>
                <td>Facility</td>
                <td>{{ $facility->name }}</td>
            </tr>
            <tr>
                <td>Location</td>
                <td>{{ $site->name }}</td>
            </tr>
            @if(!$isMultiDay)
                <tr>
                    <td>Start Time</td>
                    <td>{{ $booking->local_start_time->format('l, F j, Y - g:i A') }}</td>
                </tr>
                <tr>
                    <td>End Time</td>
                    <td>{{ $booking->local_end_time->format('l, F j, Y - g:i A') }}</td>
                </tr>
            @endif
            <tr>
                <td>Total Amount</td>
                <td><span class="amount-badge">${{ number_format($totalAmount, 2) }}</span></td>
            </tr>
        </table>

        {{-- Multi-Day Schedule --}}
        @if($isMultiDay && $groupBookings)
            <h3 style="color: #1f2937; margin: 30px 0 15px 0;">📅 Your Booking Schedule</h3>
            @foreach($groupBookings as $index => $dayBooking)
                <div class="schedule-card">
                    <div class="schedule-header">
                        <div class="day-number">{{ $index + 1 }}</div>
                        <div class="day-date">{{ $dayBooking->local_start_time->format('l, F j, Y') }}</div>
                    </div>
                    <div class="day-time">
                        {{ $dayBooking->local_start_time->format('g:i A') }} -
                        {{ $dayBooking->local_end_time->format('g:i A') }}
                    </div>
                    <div class="day-details">
                        <span style="color: #6b7280;">{{ $dayBooking->public_id }}</span>
                        <span
                            style="color: #047857; font-weight: 600;">${{ number_format($dayBooking->total_amount, 2) }}</span>
                    </div>
                </div>
            @endforeach
        @endif

        {{-- Instructions Section --}}
        <div class="instructions-box">
            <h3>📋 Booking Instructions</h3>
            <ul>
                <li><strong>Arrival:</strong> Please arrive 5–10 minutes before your scheduled time to allow for check-in.</li>
                <li><strong>Identification:</strong> Present your Booking ID(s) at the front desk or to the on-site staff if requested.</li>
                <li><strong>Access:</strong> Follow the building's access procedures. If you have a fob or access card, bring it with you.</li>
                <li><strong>Facility Rules:</strong> Please review the facility usage rules in the attached guide. Ensure the space is left clean and in the same condition as found.</li>
                <li><strong>Cancellation:</strong> If you need to cancel, please do so as soon as possible — cancellations must be made at least 24 hours before your booking start time.</li>
                <li><strong>Questions:</strong> For any issues or questions, contact your building management.</li>
            </ul>
        </div>

        {{-- PDF Attachment Note --}}
        <div class="attachment-note">
            <strong>📎 Attached:</strong> Booking Instructions Guide (PDF)
            <p style="margin: 8px 0 0 0; font-size: 14px; color: #6b7280;">
                Please review the attached PDF for detailed facility usage guidelines and building-specific information.
            </p>
        </div>

        @if($booking->extras_notes)
            <div style="background: #f3f4f6; padding: 16px; border-radius: 6px; margin: 20px 0;">
                <strong>Additional Requests:</strong>
                <p style="margin: 8px 0 0 0;">{{ $booking->extras_notes }}</p>
            </div>
        @endif

        <div class="footer">
            <p>Need help? Contact us at {{ $site->name }}</p>
            <p style="margin: 10px 0 0 0;">© {{ date('Y') }} Facility Management System</p>
        </div>
    </div>
</body>

</html>
