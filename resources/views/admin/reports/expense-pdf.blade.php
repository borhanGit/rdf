<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta charset="UTF-8">
    <title>Expense Report</title>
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
                        EXPENSE REPORT
                    </div>
                    <div style="font-size: 12px; color: #555;">
                        <strong>
                            @if ($from || $to)
                                {{ $from ? \Illuminate\Support\Carbon::parse($from)->format('d M Y') : 'Start' }} — {{ $to ? \Illuminate\Support\Carbon::parse($to)->format('d M Y') : 'Today' }}
                            @else
                                All time
                            @endif
                        </strong>
                        @if ($typeLabel)
                            · Type: {{ $typeLabel }}
                        @endif
                        @if ($category)
                            · Category: {{ $category }}
                        @endif
                    </div>
                </td>
            </tr>
        </table>
    </div>

    {{-- ========== SUMMARY CARDS ========== --}}
    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: separate; border-spacing: 0 6px; margin-bottom: 16px;">
        <tr>
            <td width="24%" style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px 14px;">
                <div style="font-size: 10px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Total In</div>
                <div style="font-size: 18px; font-weight: 700; margin-top: 4px; color: #059669;">{{ format_price($summary['in']) }}</div>
            </td>
            <td width="1%">&nbsp;</td>
            <td width="24%" style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px 14px;">
                <div style="font-size: 10px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Total Out</div>
                <div style="font-size: 18px; font-weight: 700; margin-top: 4px; color: #dc2626;">{{ format_price($summary['out']) }}</div>
            </td>
            <td width="1%">&nbsp;</td>
            <td width="24%" style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px 14px;">
                <div style="font-size: 10px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Net</div>
                <div style="font-size: 18px; font-weight: 700; margin-top: 4px; color: {{ $summary['net'] >= 0 ? '#c2410c' : '#dc2626' }};">{{ format_price($summary['net']) }}</div>
            </td>
            <td width="1%">&nbsp;</td>
            <td width="24%" style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px 14px;">
                <div style="font-size: 10px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Entries</div>
                <div style="font-size: 18px; font-weight: 700; margin-top: 4px; color: #1a1a1a;">{{ $summary['count'] }}</div>
            </td>
        </tr>
    </table>

    {{-- ========== LEDGER TABLE ========== --}}
    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
        <thead>
            <tr style="background: #f3f4f6;">
                <th style="text-align: left; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Date</th>
                <th style="text-align: left; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Type</th>
                <th style="text-align: left; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Description</th>
                <th style="text-align: right; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $transaction)
                <tr>
                    <td style="padding: 9px 12px; border-bottom: 1px solid #f3f4f6; font-size: 13px;">{{ $transaction->transaction_date->format('M d, Y') }}</td>
                    <td style="padding: 9px 12px; border-bottom: 1px solid #f3f4f6; font-size: 13px; font-weight: 600;">{{ \App\Models\MoneyTransaction::labelFor($transaction->type) }}</td>
                    <td style="padding: 9px 12px; border-bottom: 1px solid #f3f4f6; font-size: 13px;">
                        @if ($transaction->reference_type === 'App\Models\Expense' && $transaction->reference)
                            {{ $transaction->reference->category }}{{ $transaction->reference->staff ? ' — '.$transaction->reference->staff->user->name : '' }}{{ $transaction->description ? ' '.$transaction->description : '' }}
                        @else
                            {{ $transaction->description ?? '—' }}
                        @endif
                    </td>
                    <td style="padding: 9px 12px; border-bottom: 1px solid #f3f4f6; font-size: 13px; font-weight: 700; text-align: right; color: {{ $transaction->direction === 'in' ? '#059669' : '#dc2626' }};">
                        {{ $transaction->direction === 'in' ? '+' : '−' }}{{ format_price($transaction->amount) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="4" style="text-align: center; padding: 24px; color: #9ca3af;">No transactions found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

</body>
</html>
