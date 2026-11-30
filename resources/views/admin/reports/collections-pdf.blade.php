<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta charset="UTF-8">
    <title>Online Collections Report</title>
    <style>
        @page { margin: 12mm; }
        * { box-sizing: border-box; }
        body {
            font-family: 'lohit_bengali', 'dejavusanscondensed', sans-serif;
            font-size: 13px;
            color: #1a1a1a;
            margin: 0;
            padding: 0;
        }
        .header-bg { background: #f3f4f6; }
        .logo-img { max-width: 140px; max-height: 50px; }
    </style>
</head>
<body>

    {{-- ========== HEADER ========== --}}
    <div class="header-bg" style="padding: 14px 16px; border-radius: 6px; margin-bottom: 16px;">
        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
            <tr>
                <td width="50%" style="vertical-align: middle;">
                    @if (setting('site_logo') && file_exists(\Storage::disk('public')->path(setting('site_logo'))))
                        <img src="{{ \Storage::disk('public')->path(setting('site_logo')) }}" class="logo-img" alt="{{ setting('site_name', config('app.name', 'Shop')) }}">
                    @else
                        <span style="font-size: 20px; font-weight: 700; color: #1a1a1a;">
                            {{ setting('site_name', config('app.name', 'Shop')) }}
                        </span>
                    @endif
                </td>
                <td width="50%" style="vertical-align: middle; text-align: right;">
                    <div style="font-size: 16px; font-weight: 700; color: #1a1a1a; margin-bottom: 4px;">
                        ONLINE COLLECTIONS
                    </div>
                    <div style="font-size: 12px; color: #555;">
                        <strong>{{ $from->format('d M Y') }} — {{ $to->format('d M Y') }}</strong>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    {{-- ========== SUMMARY CARDS ========== --}}
    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: separate; border-spacing: 0 6px; margin-bottom: 16px;">
        <tr>
            <td width="33%" style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px 14px;">
                <div style="font-size: 10px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Total Collected</div>
                <div style="font-size: 20px; font-weight: 700; margin-top: 4px; color: #059669;">{{ format_price($totalCollected) }}</div>
            </td>
            <td width="2%">&nbsp;</td>
            <td width="33%" style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px 14px;">
                <div style="font-size: 10px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Total Orders</div>
                <div style="font-size: 20px; font-weight: 700; margin-top: 4px; color: #2563eb;">{{ $totalOrders }}</div>
            </td>
            <td width="2%">&nbsp;</td>
            <td width="33%" style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px 14px;">
                <div style="font-size: 10px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Delivery Fees</div>
                <div style="font-size: 20px; font-weight: 700; margin-top: 4px; color: #d97706;">{{ format_price($totalDeliveryFees) }}</div>
            </td>
        </tr>
    </table>

    {{-- ========== COLLECTIONS TABLE ========== --}}
    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
        <thead>
            <tr style="background: #f3f4f6;">
                <th style="text-align: left; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Date</th>
                <th style="text-align: left; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Order #</th>
                <th style="text-align: left; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Customer</th>
                <th style="text-align: left; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Phone</th>
                <th style="text-align: right; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Delivery Fee</th>
                <th style="text-align: right; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($collections as $row)
                <tr>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb;">{{ \Carbon\Carbon::parse($row->paid_at)->format('d M Y, h:i A') }}</td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb;">#{{ $row->order_number }}@if (! empty($row->courier_collected_at)) <span style="font-weight: 700; color: #059669;">✓</span>@endif</td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb;">{{ $row->customer_name }}</td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb;">{{ $row->customer_phone ?: '—' }}</td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb; text-align: right; color: #d97706;">{{ $row->delivery_fee > 0 ? format_price($row->delivery_fee) : 'Free' }}</td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb; text-align: right; font-weight: 600; color: #059669;">{{ format_price($row->amount) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="padding: 20px; text-align: center; color: #6b7280;">No collections for this period.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

</body>
</html>
