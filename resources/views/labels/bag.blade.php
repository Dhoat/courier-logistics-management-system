<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Bag Label - {{ $bag->bag_number }}</title>
    <style>
        body { font-family: sans-serif; margin: 0; padding: 10px; font-size: 14px; }
        .label-container { width: 100%; border: 3px dashed #000; padding: 15px; box-sizing: border-box; }
        .header { text-align: center; font-size: 22px; font-weight: bold; margin-bottom: 15px; border-bottom: 2px solid #000; padding-bottom: 10px; }
        .routing { font-size: 32px; font-weight: bold; text-align: center; margin: 20px 0; }
        .barcode-container { text-align: center; margin: 20px 0; }
        .barcode { max-width: 100%; height: 60px; }
        .details { margin-top: 20px; font-size: 16px; line-height: 1.5; text-align: center; }
        .qr-container { text-align: center; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="label-container">
        <div class="header">
            CONSOLIDATION BAG
        </div>
        
        <div class="routing">
            {{ $bag->originBranch?->code ?? 'ORG' }} &rarr; {{ $bag->destinationBranch?->code ?? 'DST' }}
        </div>

        <div class="barcode-container">
            <div class="barcode">{!! $barcodeSvg !!}</div>
            <div style="margin-top: 5px; font-family: monospace; font-size: 18px;">{{ $bag->bag_number }}</div>
        </div>

        <div class="details">
            <strong>Weight:</strong> {{ $bag->weight ?? 0 }} kg<br>
            <strong>Shipments:</strong> {{ $bag->shipment_count ?? 0 }}<br>
            <strong>Seal:</strong> {{ $bag->seal_number ?? 'UNSEALED' }}
        </div>

        <div class="qr-container">
            {!! $qrSvg !!}
        </div>
    </div>
</body>
</html>
