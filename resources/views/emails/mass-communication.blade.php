<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $communication->subject }}</title>
    <style>
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif; 
            line-height: 1.6; 
            color: #333; 
            margin: 0;
            padding: 0;
            background-color: #f7f7f7;
        }
        .wrapper {
            max-width: 600px; 
            margin: 0 auto; 
            padding: 20px;
        }
        .container {
            background: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .header { 
            padding: 20px; 
            margin: 0;
        }
        .header.hazard { 
            background: linear-gradient(135deg, #FEE2E2, #FECACA); 
            border-left: 4px solid #DC2626; 
        }
        .header.maintenance { 
            background: linear-gradient(135deg, #FEF3C7, #FDE68A); 
            border-left: 4px solid #D97706; 
        }
        .header.announcement { 
            background: linear-gradient(135deg, #DBEAFE, #BFDBFE); 
            border-left: 4px solid #2563EB; 
        }
        .header-title {
            font-size: 14px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0;
        }
        .content { 
            padding: 30px; 
        }
        .greeting {
            font-size: 16px;
            margin-bottom: 20px;
        }
        .message-body {
            font-size: 15px;
            line-height: 1.7;
            color: #374151;
            white-space: pre-wrap;
        }
        .attachments {
            margin-top: 25px;
            padding: 15px;
            background: #F3F4F6;
            border-radius: 6px;
        }
        .attachments-title {
            font-size: 13px;
            font-weight: 600;
            color: #6B7280;
            margin: 0 0 8px 0;
        }
        .attachments-count {
            font-size: 14px;
            color: #374151;
            margin: 0;
        }
        .footer { 
            padding: 20px 30px; 
            border-top: 1px solid #E5E7EB; 
            font-size: 12px; 
            color: #6B7280;
            background: #F9FAFB;
        }
        .footer p {
            margin: 5px 0;
        }
    </style>
</head>
<body>
    <div class="wrapper">
        <div class="container">
            <div class="header {{ $communication->category ?? 'announcement' }}">
                <p class="header-title">
                    @switch($communication->category)
                        @case('hazard')
                            🚨 HAZARD ALERT
                            @break
                        @case('maintenance')
                            🔧 MAINTENANCE NOTICE
                            @break
                        @default
                            📢 ANNOUNCEMENT
                    @endswitch
                </p>
            </div>

            <div class="content">
                <p class="greeting">Dear {{ $recipientName }},</p>

                <div class="message-body">{!! nl2br(e($communication->body)) !!}</div>

                @if($communication->getMedia('attachments')->count() > 0)
                    <div class="attachments">
                        <p class="attachments-title">📎 ATTACHMENTS</p>
                        <p class="attachments-count">{{ $communication->getMedia('attachments')->count() }} file(s) attached to this email</p>
                    </div>
                @endif
            </div>

            <div class="footer">
                <p>This is an automated message from your Property Management.</p>
                @if($communication->sent_at)
                    <p>Sent on {{ $communication->sent_at->format('F j, Y \a\t g:i A') }}</p>
                @endif
            </div>
        </div>
    </div>
</body>
</html>
