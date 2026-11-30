<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta charset="UTF-8">
    <title>Labels</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'lohit_bengali', 'dejavusanscondensed', sans-serif;
            font-size: 12px;
            color: #000;
            font-weight: 600;
        }
        .label {
            width: 100%;
            text-align: center;
            padding: 1mm 1mm;
        }
        .site-name {
            font-size: 6px;
            font-weight: 500;
            color: #555;
            margin-bottom: 0.5mm;
            line-height: 1;
        }
        .product-name {
            font-size: 10px;
            font-weight: 700;
            color: #000;
            margin-bottom: 0.5mm;
            line-height: 1.1;
        }
        .price {
            font-size: 12px;
            font-weight: 700;
            color: #000;
            margin-bottom: 0.5mm;
            line-height: 1;
        }
        .barcode {
            text-align: center;
            margin-bottom: 0.3mm;
            padding: 0 2mm;
        }
        .barcode img {
            height: 7mm;
            width: auto;
        }
        .sku {
            font-size: 6px;
            font-weight: 700;
            color: #444;
            font-family: monospace;
            line-height: 1;
        }
    </style>
</head>
<body>
    @foreach ($labels as $index => $label)
        @if ($index > 0)
            <pagebreak />
        @endif
        <div class="label">
            <div class="site-name">{{ $label['site_name'] }}</div>

            <div class="product-name">
                {{ $label['product_name'] }}
                @if ($label['variant'])
                    - {{ $label['variant'] }}
                @endif
            </div>

            <div class="price">Tk {{ number_format($label['price'], 2) }}</div>

            <div class="barcode">
                <img src="{{ $label['barcode_img'] }}" alt="barcode">
            </div>

            <div class="sku">{{ $label['sku'] }}</div>
        </div>
    @endforeach
</body>
</html>
