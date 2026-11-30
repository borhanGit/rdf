<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt - {{ $order->order_number }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Courier New', 'Consolas', monospace;
            background: #f0f0f0;
            display: flex;
            justify-content: center;
            padding: 20px;
        }

        .receipt {
            width: 320px;
            background: #fff;
            padding: 20px 16px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            color: #333;
            font-size: 13px;
            line-height: 1.5;
        }

        /* Header */
        .receipt-header {
            text-align: center;
            border-bottom: 2px dashed #333;
            padding-bottom: 12px;
            margin-bottom: 12px;
        }
        .receipt-header .store-name {
            font-size: 20px;
            font-weight: 900;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #1a1a1a;
        }
        .receipt-header .store-tagline {
            font-size: 10px;
            color: #888;
            margin-top: 2px;
            letter-spacing: 1px;
        }
        .receipt-header .store-info {
            font-size: 10px;
            color: #666;
            margin-top: 6px;
            line-height: 1.4;
        }

        /* Order Info */
        .order-info {
            margin-bottom: 12px;
            font-size: 11px;
            color: #555;
        }
        .order-info .row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
        }
        .order-info .label { color: #888; }
        .order-info .value { font-weight: 700; color: #333; }

        /* Separator */
        .separator {
            border: none;
            border-top: 1px dashed #ccc;
            margin: 10px 0;
        }
        .separator-bold {
            border: none;
            border-top: 2px dashed #333;
            margin: 10px 0;
        }

        /* Items */
        .items-header {
            display: flex;
            justify-content: space-between;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            color: #888;
            padding: 0 0 4px 0;
            letter-spacing: 0.5px;
        }
        .item {
            padding: 6px 0;
            border-bottom: 1px dotted #e5e5e5;
        }
        .item:last-child {
            border-bottom: none;
        }
        .item-top {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
        }
        .item-name {
            font-weight: 700;
            color: #222;
            flex: 1;
            margin-right: 8px;
            word-break: break-word;
        }
        .item-total {
            font-weight: 700;
            white-space: nowrap;
        }
        .item-bottom {
            display: flex;
            justify-content: space-between;
            font-size: 11px;
            color: #888;
            margin-top: 2px;
        }

        /* Summary */
        .summary {
            margin-top: 10px;
        }
        .summary .row {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            margin-bottom: 3px;
        }
        .summary .row.discount {
            color: #e53e3e;
        }
        .summary .row.total {
            font-size: 16px;
            font-weight: 900;
            border-top: 2px dashed #333;
            padding-top: 8px;
            margin-top: 8px;
            color: #000;
        }
        .summary .row.paid {
            color: #16a34a;
            font-weight: 700;
            font-size: 13px;
        }
        .summary .row.due {
            color: #ea580c;
            font-weight: 700;
            font-size: 13px;
        }
        .summary .row.change {
            color: #2563eb;
            font-weight: 700;
        }

        /* Footer */
        .receipt-footer {
            text-align: center;
            margin-top: 14px;
            padding-top: 12px;
            border-top: 2px dashed #333;
        }
        .receipt-footer .thank-you {
            font-size: 14px;
            font-weight: 900;
            letter-spacing: 1px;
            color: #333;
        }
        .receipt-footer .msg {
            font-size: 10px;
            color: #999;
            margin-top: 4px;
            line-height: 1.4;
        }
        .receipt-footer .barcode {
            margin-top: 10px;
            font-size: 11px;
            letter-spacing: 2px;
            color: #333;
            font-weight: 700;
        }

        /* Print */
        .no-print {
            text-align: center;
            margin-top: 16px;
        }
        .no-print button {
            padding: 10px 30px;
            background: #1C2434;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin: 0 4px;
        }
        .no-print button:hover {
            background: #2a3a52;
        }
        .no-print button.secondary {
            background: #6b7280;
        }

        @media print {
            body { background: none; padding: 0; }
            .receipt { box-shadow: none; padding: 10px 8px; width: 280px; }
            .no-print { display: none !important; }
            @page { margin: 5mm; }
        }
    </style>
</head>
<body>
    @php
        $storeName = setting('site_name', config('app.name', 'Shop'));
        $storeTagline = setting('site_tagline', '');
        $storeAddress = setting('site_address', '');
        $storePhone = setting('site_phone', '');
    @endphp
    <div>
        <div class="receipt" id="receipt">
            {{-- Store Header --}}
            <div class="receipt-header">
                <div class="store-name">{{ $storeName }}</div>
                @if ($storeTagline)
                    <div class="store-tagline">{{ $storeTagline }}</div>
                @endif
                @if ($storeAddress || $storePhone)
                    <div class="store-info">
                        {{ $storeAddress }}
                        @if ($storePhone)<br>{{ $storePhone }}@endif
                    </div>
                @endif
            </div>

            {{-- Order Info --}}
            <div class="order-info">
                <div class="row">
                    <span class="label">Receipt No.</span>
                    <span class="value">{{ $order->order_number }}</span>
                </div>
                <div class="row">
                    <span class="label">Date</span>
                    <span class="value">{{ $order->created_at->format('d-M-Y') }}</span>
                </div>
                <div class="row">
                    <span class="label">Time</span>
                    <span class="value">{{ $order->created_at->format('h:i:s A') }}</span>
                </div>
                <div class="row">
                    <span class="label">Customer</span>
                    <span class="value">{{ $order->customer_name }}</span>
                </div>
                @if ($order->customer_phone)
                <div class="row">
                    <span class="label">Phone</span>
                    <span class="value">{{ $order->customer_phone }}</span>
                </div>
                @endif
                <div class="row">
                    <span class="label">Payment</span>
                    <span class="value">{{ strtoupper($order->payment_method) }}</span>
                </div>
            </div>

            <hr class="separator-bold">

            {{-- Items --}}
            <div class="items-header">
                <span>Item</span>
                <span>Total</span>
            </div>

            @foreach ($order->items as $item)
                <div class="item">
                    <div class="item-top">
                        <span class="item-name">{{ $item->product_name }}@if($item->variant) <span style="font-weight:400;color:#888;">({{ $item->variant }})</span>@endif</span>
                        <span class="item-total">{{ format_price($item->line_total) }}</span>
                    </div>
                    <div class="item-bottom">
                        <span>{{ format_quantity($item->quantity) }} × {{ format_price($item->unit_price) }}</span>
                        <span></span>
                    </div>
                </div>
            @endforeach

            <hr class="separator">

            {{-- Summary --}}
            <div class="summary">
                <div class="row">
                    <span>Subtotal</span>
                    <span>{{ format_price($order->subtotal) }}</span>
                </div>
                @if ($order->discount > 0)
                    <div class="row discount">
                        <span>Discount</span>
                        <span>-{{ format_price($order->discount) }}</span>
                    </div>
                @endif
                <div class="row total">
                    <span>TOTAL</span>
                    <span>{{ format_price($order->total) }}</span>
                </div>
                @if ($order->paid_amount > 0)
                    <div class="row paid">
                        <span>Paid</span>
                        <span>{{ format_price($order->paid_amount) }}</span>
                    </div>
                @endif
                @if ($order->due_amount > 0)
                    <div class="row due">
                        <span>DUE</span>
                        <span>{{ format_price($order->due_amount) }}</span>
                    </div>
                @endif
            </div>

            {{-- Footer --}}
            <div class="receipt-footer">
                <div class="thank-you">Thank You!</div>
                <div class="msg">We appreciate your trust and support.<br>Please visit us again.</div>
                <div class="barcode">{{ $order->order_number }}</div>
            </div>
        </div>

        {{-- Print / Close buttons --}}
        <div class="no-print">
            <button onclick="window.print()">🖨️ Print Receipt</button>
            <button class="secondary" onclick="window.close()">✕ Close</button>
        </div>
    </div>

    <script>
        // Auto-print when opened in new window
        if (window.opener) {
            window.onload = function() {
                setTimeout(function() { window.print(); }, 300);
            };
        }
    </script>
</body>
</html>
