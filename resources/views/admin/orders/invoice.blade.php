<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta charset="UTF-8">
    <title>Invoice - {{ $order->order_number }}</title>
    <style>
        @page { margin: 0; padding: 0; }
        * { box-sizing: border-box; }
        body {
            font-family: 'lohit_bengali', 'dejavusanscondensed', sans-serif;
            font-size: 13px;
            color: #1a1a1a;
            font-weight: 500;
            margin: 0;
            padding: 0;
        }
        table { width: 100%; border-collapse: collapse; }
        .header-bg { background: #eceff4; }
        .border-bottom td, .border-bottom th { border-bottom: 1px solid #eceff4; }
        .strong { font-weight: 700; }
        .small { font-size: 12px; font-weight: 500; }
        .gry-color { color: #666; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .px-1 { padding-left: 0.5rem; padding-right: 0.5rem; }
        .py-half { padding-top: 0.25rem; padding-bottom: 0.25rem; }
        .section { padding: 1rem; }
        .totals-table { width: 100%; }
        .totals-table th { font-weight: 700; padding: 0.4rem 0.5rem; text-align: left; font-size: 12px; }
        .totals-table td { padding: 0.4rem 0.5rem; text-align: right; font-size: 13px; font-weight: 600; }
        .totals-box {
            border: 1px solid #eceff4;
            border-radius: 4px;
            padding: 0.5rem 0;
        }
        .grand-total-row th,
        .grand-total-row td {
            font-size: 16px;
            font-weight: 700;
            border-top: 2px solid #1C2434;
            padding-top: 10px;
            background: #f7f9fc;
        }
        .logo-img { max-width: 150px; max-height: 60px; }
    </style>
</head>
<body>
    <div>

        {{-- ========== HEADER ========== --}}
        <div class="header-bg" style="padding: 1rem;">
            <table>
                <tr>
                    {{-- Logo (top-left) --}}
                    <td width="50%" style="vertical-align: middle;">
                        @if (setting('site_logo') && file_exists(\Storage::disk('public')->path(setting('site_logo'))))
                            <img src="{{ \Storage::disk('public')->path(setting('site_logo')) }}" class="logo-img" alt="{{ setting('site_name', config('app.name', 'Shop')) }}">
                        @else
                            <span style="font-size: 20px; font-weight: 700; color: #1C2434;">
                                {{ setting('site_name', config('app.name', 'Shop')) }}
                            </span>
                        @endif
                    </td>
                    {{-- Order meta (top-right) --}}
                    <td width="50%" class="text-right small" style="vertical-align: middle;">
                        <div style="font-size: 16px; font-weight: 700; color: #1C2434; margin-bottom: 4px;">
                            INVOICE
                        </div>
                        <div><span class="gry-color">Order ID:</span> <span class="strong">{{ $order->order_number }}</span></div>
                        <div><span class="gry-color">Order Date:</span> <span class="strong">{{ $order->created_at->format('d-m-Y') }}</span></div>
                        <div><span class="gry-color">Payment Method:</span> <span class="strong">{{ ucfirst(str_replace('_', ' ', $order->payment_method)) }}</span></div>
                        <div><span class="gry-color">Payment Status:</span> <span class="strong">{{ ucfirst($order->payment_status) }}</span></div>
                        @if ($order->is_delivery_free)
                            <div><span class="gry-color">Delivery:</span> <span class="strong" style="color: #059669;">Free Delivery</span></div>
                        @endif
                    </td>
                </tr>
            </table>
            @if (config('app.invoice_logo'))
                <div class="small gry-color" style="margin-top: 6px;">
                    Email: {{ config('mail.from.address', '') }}
                </div>
            @endif
        </div>

        {{-- ========== BILL TO ========== --}}
        <div class="section" style="padding-top: 0.25rem; padding-bottom: 0.5rem;">
            <table>
                <tr><td class="strong small gry-color">Bill To:</td></tr>
                <tr><td class="strong">{{ $order->customer_name }}</td></tr>
                <tr><td class="gry-color small">
                    {{ implode(', ', array_filter([
                        $order->shipping_address,
                        ($order->district ?? $order->user?->district)?->name,
                        ($order->division ?? $order->user?->division)?->name,
                    ])) ?: 'No address provided' }}
                </td></tr>
                @if ($order->customer_email)
                    <tr><td class="gry-color small">Email: {{ $order->customer_email }}</td></tr>
                @endif
                @if ($order->customer_phone)
                    <tr><td class="gry-color small">Phone: {{ $order->customer_phone }}</td></tr>
                @endif
            </table>
        </div>

        {{-- ========== ITEMS TABLE ========== --}}
        <div class="section" style="padding-top: 0;">
            <table class="border-bottom small">
                <thead>
                    <tr class="header-bg">
                        <th width="5%" class="text-left" style="padding: 8px 0.5rem; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">#</th>
                        <th width="33%" class="text-left" style="padding: 8px 0.5rem; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Product Name</th>
                        <th width="15%" class="text-left" style="padding: 8px 0.5rem; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Delivery Type</th>
                        <th width="7%" class="text-left" style="padding: 8px 0.5rem; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Qty</th>
                        <th width="18%" class="text-right" style="padding: 8px 0.5rem; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Unit Price</th>
                        <th width="22%" class="text-right" style="padding: 8px 0.5rem; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">Total</th>
                    </tr>
                </thead>
                <tbody class="strong">
                    @foreach ($order->items as $index => $item)
                        <tr class="border-bottom">
                            <td style="padding: 8px 0.5rem; font-size: 13px; font-weight: 600;">{{ $index + 1 }}</td>
                            <td style="padding: 8px 0.5rem; font-size: 13px; font-weight: 600;">
                                {{ $item->product_name }}
                                @if ($item->variant) <small class="gry-color">({{ $item->variant }})</small>@endif
                                <br>
                                <small class="gry-color">SKU: {{ $item->product_sku ?: 'N/A' }}</small>
                            </td>
                            <td style="padding: 8px 0.5rem; font-size: 13px; font-weight: 600;">
                                @if($order->is_delivery_free)
                                    <span style="color: #059669;">Free Delivery</span>
                                @else
                                    Home Delivery
                                @endif
                            </td>
                            <td style="padding: 8px 0.5rem; font-size: 13px; font-weight: 600;">{{ format_quantity($item->quantity, $item->product->unit ?? null) }}</td>
                            <td class="text-right" style="padding: 8px 0.5rem; font-size: 13px; font-weight: 600;">{{ format_price($item->unit_price) }}</td>
                            <td class="text-right" style="padding: 8px 0.5rem; font-size: 13px; font-weight: 600;">{{ format_price($item->line_total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- ========== TOTALS ========== --}}
        <div style="padding: 0 1.5rem;">
            <table>
                <tr>
                    <td width="55%"></td>
                    <td width="45%">
                        <table class="totals-table totals-box">
                            <tbody>
                                <tr>
                                    <th class="gry-color">Sub Total</th>
                                    <td>{{ format_price($order->subtotal) }}</td>
                                </tr>
                                @if ($order->discount > 0)
                                    <tr>
                                        <th class="gry-color">Discount</th>
                                        <td style="color: #e53e3e;">-{{ format_price($order->discount) }}</td>
                                    </tr>
                                @endif
                                @if ($order->is_delivery_free)
                                    <tr>
                                        <th class="gry-color">Delivery</th>
                                        <td style="color: #059669; font-weight: 600;">Free</td>
                                    </tr>
                                @endif
                                <tr class="grand-total-row">
                                    <th>Grand Total</th>
                                    <td>{{ format_price($order->total) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>
            </table>
        </div>

        {{-- ========== FOOTER ========== --}}
        <div style="margin-top: 60px; padding: 1rem; border-top: 1px solid #eceff4; text-align: center; font-size: 11px; color: #aaa;">
            Thank you for your order!
        </div>

    </div>
</body>
</html>
