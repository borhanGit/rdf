<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta charset="UTF-8">
    <title>Due Orders — {{ $customer->name }}</title>
    <style>
        @page { margin: 12mm; }
        * { box-sizing: border-box; }
        body {
            font-family: 'dejavusanscondensed', 'lohit_bengali', sans-serif;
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
                        DUE ORDERS
                    </div>
                    <div style="font-size: 12px; color: #555;">
                        {{ $customer->name }}{{ $customer->phone ? ' — '.$customer->phone : '' }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    {{-- ========== SUMMARY ========== --}}
    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: separate; border-spacing: 0 6px; margin-bottom: 16px;">
        <tr>
            <td width="50%" style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px 14px;">
                <div style="font-size: 10px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Outstanding Orders</div>
                <div style="font-size: 20px; font-weight: 700; margin-top: 4px; color: #000;">{{ $dueOrders->count() }}</div>
            </td>
            <td width="2%">&nbsp;</td>
            <td width="48%" style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px 14px;">
                <div style="font-size: 10px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Total Due</div>
                <div style="font-size: 20px; font-weight: 700; margin-top: 4px; color: #be123c;">{{ format_price($totalDue) }}</div>
                @if ((float) $customer->previous_due > 0)
                    <div style="font-size: 10px; color: #be123c;">incl. previous due {{ format_price($customer->previous_due) }}</div>
                @endif
            </td>
        </tr>
    </table>

    {{-- ========== TABLE ========== --}}
    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
        <thead>
            <tr style="background: #f3f4f6;">
                <th style="text-align: left; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Order</th>
                <th style="text-align: right; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Total</th>
                <th style="text-align: right; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Due Amount</th>
                <th style="text-align: left; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Payment Status</th>
                <th style="text-align: left; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Date</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($dueOrders as $order)
                <tr>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb;">{{ $order->order_number }}</td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb; text-align: right;">{{ format_price($order->total) }}</td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb; text-align: right; font-weight: 600; color: #be123c;">{{ format_price($order->due_amount) }}</td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb; text-transform: uppercase; font-size: 11px; font-weight: 700;">{{ $order->payment_status }}</td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb;">{{ $order->created_at->format('d M Y') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" style="padding: 20px; text-align: center; color: #6b7280;">No outstanding orders for this customer.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

</body>
</html>
