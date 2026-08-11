<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Manifest Label - {{ $manifest->manifest_number }}</title>
    <style>
        body { font-family: sans-serif; margin: 0; padding: 10px; font-size: 14px; }
        .label-container { width: 100%; border: 3px solid #000; padding: 15px; box-sizing: border-box; }
        .header { text-align: center; font-size: 20px; font-weight: bold; margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 10px; }
        .routing { font-size: 28px; font-weight: bold; text-align: center; margin: 20px 0; background: #eee; padding: 10px; }
        .barcode-container { text-align: center; margin: 20px 0; }
        .barcode { max-width: 100%; height: 60px; }
        .details { margin-top: 20px; font-size: 16px; line-height: 1.5; }
        .qr-container { text-align: center; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="label-container">
        <div class="header">
            MANIFEST DOCUMENT
        </div>
        
        <div class="routing">
            {{ $manifest->originHub?->code ?? 'ORG' }} &rarr; {{ $manifest->destinationHub?->code ?? 'DST' }}
        </div>

        <div class="barcode-container">
            <div class="barcode">{!! $barcodeSvg !!}</div>
            <div style="margin-top: 5px; font-family: monospace; font-size: 16px;">{{ $manifest->manifest_number }}</div>
        </div>

        <div class="details">
            <strong>Date:</strong> {{ $manifest->created_at?->format('Y-m-d H:i') }}<br>
            <strong>Status:</strong> {{ $manifest->status?->name ?? 'Pending' }}<br>
            <strong>Total Shipments:</strong> {{ $manifest->shipment_count ?? 0 }}<br>
            <strong>Vehicle:</strong> {{ $manifest->vehicle_number ?? 'N/A' }}<br>
            <strong>Driver:</strong> {{ $manifest->driver_name ?? 'N/A' }}
        </div>

        <div class="qr-container">
            {!! $qrSvg !!}
        </div>
    </div>
</body>
</html>
