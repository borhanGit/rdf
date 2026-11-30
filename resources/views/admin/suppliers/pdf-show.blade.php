<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta charset="UTF-8">
    <title>Supplier — {{ $supplier->name }}</title>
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
                        SUPPLIER STATEMENT
                    </div>
                    <div style="font-size: 12px; color: #555;">
                        {{ $supplier->name }}{{ $supplier->phone ? ' — '.$supplier->phone : '' }}
                    </div>
                    @if ($supplier->address)
                        <div style="font-size: 12px; color: #555;">{{ $supplier->address }}</div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    {{-- ========== SUMMARY ========== --}}
    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: separate; border-spacing: 0 6px; margin-bottom: 16px;">
        <tr>
            <td width="50%" style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px 14px;">
                <div style="font-size: 10px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Total Purchases</div>
                <div style="font-size: 20px; font-weight: 700; margin-top: 4px; color: #000;">{{ $purchases->count() }}</div>
            </td>
            <td width="2%">&nbsp;</td>
            <td width="48%" style="background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px 14px;">
                <div style="font-size: 10px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Current Payable</div>
                <div style="font-size: 20px; font-weight: 700; margin-top: 4px; color: {{ $payable > 0 ? '#be123c' : '#059669' }};">{{ format_price($payable) }}</div>
            </td>
        </tr>
    </table>

    {{-- ========== TABLE ========== --}}
    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: collapse;">
        <thead>
            <tr style="background: #f3f4f6;">
                <th style="text-align: left; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Number</th>
                <th style="text-align: left; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Date</th>
                <th style="text-align: right; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Total</th>
                <th style="text-align: right; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Paid</th>
                <th style="text-align: right; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Due</th>
                <th style="text-align: left; padding: 10px 12px; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; color: #374151; border-bottom: 2px solid #d1d5db;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($purchases as $purchase)
                <tr>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb;">{{ $purchase->purchase_number }}</td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb;">{{ $purchase->purchase_date->format('d M Y') }}</td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb; text-align: right;">{{ format_price($purchase->total_amount) }}</td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb; text-align: right; color: #059669;">{{ format_price($purchase->paid_amount) }}</td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb; text-align: right; font-weight: 600; color: {{ $purchase->due_amount > 0 ? '#be123c' : '#6b7280' }};">{{ format_price($purchase->due_amount) }}</td>
                    <td style="padding: 8px 12px; border-bottom: 1px solid #e5e7eb; text-transform: uppercase; font-size: 11px; font-weight: 700;">{{ $purchase->payment_status }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" style="padding: 20px; text-align: center; color: #6b7280;">No purchases from this supplier yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

</body>
</html>
