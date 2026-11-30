<!DOCTYPE html>
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta charset="UTF-8">
    <title>Purchase &amp; Sale Report</title>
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
        .panel { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 6px; padding: 12px 14px; vertical-align: top; }
        .panel-title { font-size: 10px; color: #6b7280; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600; margin-bottom: 8px; }
        .row { width: 100%; border-collapse: collapse; }
        .row td { padding: 5px 0; font-size: 13px; }
        .row .label { color: #555; }
        .row .value { text-align: right; font-weight: 700; }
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
                        PURCHASE &amp; SALE REPORT
                    </div>
                    <div style="font-size: 12px; color: #555;">
                        <strong>{{ $from->format('d M Y') }} — {{ $to->format('d M Y') }}</strong>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    {{-- ========== SUMMARY PANELS ========== --}}
    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse: separate; border-spacing: 0 6px; margin-bottom: 8px;">
        <tr>
            <td width="32%" class="panel">
                <div class="panel-title">Purchases</div>
                <table class="row">
                    <tr>
                        <td class="label">Total Purchase</td>
                        <td class="value">{{ format_price($totalPurchase) }}</td>
                    </tr>
                    <tr>
                        <td class="label">Purchase Due</td>
                        <td class="value" style="color: #b45309;">{{ format_price($purchaseDue) }}</td>
                    </tr>
                </table>
            </td>
            <td width="2%">&nbsp;</td>
            <td width="32%" class="panel">
                <div class="panel-title">Sales</div>
                <table class="row">
                    <tr>
                        <td class="label">Total Sale</td>
                        <td class="value">{{ format_price($totalSale) }}</td>
                    </tr>
                    <tr>
                        <td class="label">Sale Due</td>
                        <td class="value" style="color: #b45309;">{{ format_price($saleDue) }}</td>
                    </tr>
                </table>
            </td>
            <td width="2%">&nbsp;</td>
            <td width="32%" class="panel">
                <div class="panel-title">Overall</div>
                <table class="row">
                    <tr>
                        <td class="label">Sale - Purchase</td>
                        <td class="value" style="color: {{ $saleMinusPurchase >= 0 ? '#059669' : '#dc2626' }};">{{ format_price($saleMinusPurchase) }}</td>
                    </tr>
                    <tr>
                        <td class="label">Net Due</td>
                        <td class="value" style="color: {{ $netDue >= 0 ? '#059669' : '#dc2626' }};">{{ format_price($netDue) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div style="font-size: 11px; color: #6b7280; margin-top: 4px;">
        Cancelled orders are excluded. Sale totals use order creation date; purchases use purchase date.
    </div>

</body>
</html>
