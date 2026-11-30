<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta charset="UTF-8">
    <title>Profit &amp; Loss Report</title>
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
                        PROFIT &amp; LOSS REPORT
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
                <div style="font-size: 10px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Total Profit</div>
                <div style="font-size: 20px; font-weight: 700; margin-top: 4px; color: #c2410c;">{{ format_price($profit) }}</div>
            </td>
            <td width="2%">&nbsp;</td>
            <td width="33%" style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px 14px;">
                <div style="font-size: 10px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Total Expenses</div>
                <div style="font-size: 20px; font-weight: 700; margin-top: 4px; color: #000;">{{ format_price($totalExpenses) }}</div>
            </td>
            <td width="2%">&nbsp;</td>
            <td width="33%" style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px 14px;">
                <div style="font-size: 10px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Total Net Profit</div>
                <div style="font-size: 20px; font-weight: 700; margin-top: 4px; color: {{ $netProfit >= 0 ? '#059669' : '#dc2626' }};">{{ format_price($netProfit) }}</div>
            </td>
        </tr>
    </table>

    {{-- ========== DAILY BREAKDOWN TABLE ========== --}}
    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
        <thead>
            <tr style="background: #f3f4f6;">
                <th style="text-align: left; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Date</th>
                <th style="text-align: right; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Profit</th>
                <th style="text-align: right; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Expense</th>
                <th style="text-align: right; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Net Profit</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daily as $day)
                <tr>
                    <td style="padding: 9px 12px; border-bottom: 1px solid #f3f4f6; font-size: 13px; font-weight: 600;">{{ $day['day_name'] }}, {{ $day['date'] }}</td>
                    <td style="padding: 9px 12px; border-bottom: 1px solid #f3f4f6; font-size: 13px; font-weight: 600; text-align: right;">{{ format_price($day['profit']) }}</td>
                    <td style="padding: 9px 12px; border-bottom: 1px solid #f3f4f6; font-size: 13px; font-weight: 600; text-align: right;">{{ format_price($day['expense']) }}</td>
                    <td style="padding: 9px 12px; border-bottom: 1px solid #f3f4f6; font-size: 13px; font-weight: 700; text-align: right;">{{ format_price($day['net_profit']) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align: center; padding: 24px; color: #9ca3af;">No data for this period.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

</body>
</html>
