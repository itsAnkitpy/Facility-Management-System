<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            line-height: 1.6;
            color: #1f2937;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f3f4f6;
        }

        .container {
            background-color: #ffffff;
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
            border-radius: 50%;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        h1 {
            color: #4f46e5;
            font-size: 24px;
            margin: 0;
        }

        .subtitle {
            color: #6b7280;
            font-size: 14px;
            margin-top: 8px;
        }

        .info-banner {
            background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
            border: 2px solid #6366f1;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            margin: 24px 0;
        }

        .info-banner h2 {
            color: #3730a3;
            margin: 0 0 8px 0;
            font-size: 18px;
        }

        .info-banner p {
            color: #4338ca;
            margin: 0;
            font-size: 14px;
        }

        .changes-table {
            width: 100%;
            border-collapse: collapse;
            margin: 24px 0;
            border-radius: 8px;
            overflow: hidden;
            border: 1px solid #e5e7eb;
        }

        .changes-table th {
            background-color: #f9fafb;
            color: #6b7280;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 10px 14px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }

        .changes-table td {
            padding: 10px 14px;
            font-size: 13px;
            border-bottom: 1px solid #f3f4f6;
        }

        .changes-table tr:last-child td {
            border-bottom: none;
        }

        .field-name {
            color: #374151;
            font-weight: 500;
        }

        .old-value {
            color: #9ca3af;
            text-decoration: line-through;
        }

        .new-value {
            color: #059669;
            font-weight: 500;
        }

        .docs-section {
            background-color: #f0fdf4;
            border: 1px solid #86efac;
            border-radius: 8px;
            padding: 16px;
            margin: 24px 0;
        }

        .docs-section h3 {
            color: #166534;
            margin: 0 0 8px 0;
            font-size: 14px;
        }

        .docs-section ul {
            margin: 0;
            padding-left: 20px;
        }

        .docs-section li {
            color: #15803d;
            font-size: 13px;
            margin-bottom: 4px;
        }

        .details {
            background-color: #f9fafb;
            border-radius: 8px;
            padding: 16px;
            margin: 24px 0;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 6px 0;
            border-bottom: 1px solid #e5e7eb;
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            color: #6b7280;
            font-size: 13px;
        }

        .detail-value {
            color: #1f2937;
            font-weight: 500;
            font-size: 13px;
        }

        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            font-size: 12px;
            color: #9ca3af;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <div class="icon">
                <svg fill="none" stroke="white" viewBox="0 0 24 24" width="30" height="30">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
            </div>
            <h1>Information Updated</h1>
            <p class="subtitle">Your registration details have been modified</p>
        </div>

        <p>Hi {{ $registration->name }},</p>

        <p>This is a confirmation that your registration details ({{ $registration->public_id }}) have been updated
            successfully.</p>

        {{-- Field Changes --}}
        @if(count($changes) > 0)
            <table class="changes-table">
                <thead>
                    <tr>
                        <th>Field</th>
                        <th>Previous</th>
                        <th>Updated To</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($changes as $change)
                        <tr>
                            <td class="field-name">{{ $change['field'] }}</td>
                            <td class="old-value">{{ $change['old'] }}</td>
                            <td class="new-value">{{ $change['new'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        {{-- Document Changes --}}
        @if(count($documentChanges) > 0)
            <div class="docs-section">
                <h3>📎 Documents Replaced</h3>
                <ul>
                    @foreach($documentChanges as $doc)
                        <li>{{ $doc }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="details">
            <div class="detail-row">
                <span class="detail-label">Registration ID</span>
                <span class="detail-value">{{ $registration->public_id }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Property</span>
                <span class="detail-value">{{ $site?->name ?? 'N/A' }}</span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Updated On</span>
                <span class="detail-value">{{ now()->format('M d, Y h:i A') }}</span>
            </div>
        </div>

        <div class="footer">
            <p>This is an automated confirmation from the Facility Management System.</p>
            <p>If you did not make these changes, please contact the property management office immediately.</p>
        </div>
    </div>
</body>

</html>
