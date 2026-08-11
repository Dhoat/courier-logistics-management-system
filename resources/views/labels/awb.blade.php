<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>AWB Label - {{ $shipment->awb_number }}</title>
    <style>
        body { font-family: sans-serif; margin: 0; padding: 10px; font-size: 12px; }
        .label-container { width: 100%; border: 2px solid #000; padding: 10px; box-sizing: border-box; }
        .header { display: table; width: 100%; border-bottom: 2px solid #000; padding-bottom: 5px; margin-bottom: 5px; }
        .header-left, .header-right { display: table-cell; vertical-align: middle; }
        .header-right { text-align: right; }
        .qr-code { height: 80px; width: 80px; }
        .routing { font-size: 24px; font-weight: bold; text-align: center; margin: 10px 0; border-bottom: 2px solid #000; padding-bottom: 10px; }
        .barcode-container { text-align: center; margin: 15px 0; }
        .barcode { max-width: 100%; height: 50px; }
        .addresses { display: table; width: 100%; margin-top: 10px; border-top: 2px solid #000; padding-top: 10px; }
        .address-box { display: table-cell; width: 50%; padding-right: 10px; }
        .footer { margin-top: 15px; border-top: 2px solid #000; padding-top: 5px; font-weight: bold; text-align: center; }
        .cod-alert { font-size: 18px; color: #000; font-weight: bold; border: 2px solid #000; text-align: center; padding: 5px; margin: 10px 0; }
        .rto-alert { font-size: 18px; color: #fff; background-color: #000; font-weight: bold; text-align: center; padding: 5px; margin: 10px 0; }
    </style>
</head>
<body>
    <div class="label-container">
        <div class="header">
            <div class="header-left">
                <h2>COURIER LOGISTICS</h2>
                <strong>Date:</strong> {{ $shipment->created_at?->format('Y-m-d') }}<br>
                <strong>Weight:</strong> {{ $shipment->weight }} kg<br>
                <strong>Service:</strong> {{ $shipment->parcelType?->name ?? 'Standard' }}
            </div>
            <div class="header-right">
                <div class="qr-code">
                    {!! $qrSvg !!}
                </div>
            </div>
        </div>

        <div class="routing">
            {{ $shipment->originBranch?->code ?? 'ORG' }} &rarr; {{ $shipment->destinationBranch?->code ?? 'DST' }}
        </div>

        @if($isCod)
        <div class="cod-alert">
            COD: {{ number_format($shipment->cod_amount, 2) }}
        </div>
        @endif

        @if(isset($isRto) && $isRto)
        <div class="rto-alert">
            RETURN TO ORIGIN (RTO)
        </div>
        @endif

        <div class="barcode-container">
            <div class="barcode">{!! $barcodeSvg !!}</div>
            <div style="margin-top: 5px; font-family: monospace; font-size: 14px;">{{ $shipment->awb_number }}</div>
        </div>

        <div class="addresses">
            <div class="address-box">
                <strong>From:</strong><br>
                {{ $shipment->sender?->name ?? 'Walk-in' }}<br>
                {{ $shipment->originBranch?->name ?? 'Origin Branch' }}
            </div>
            <div class="address-box">
                <strong>To:</strong><br>
                @if(isset($isRto) && $isRto)
                    {{ $shipment->sender?->name ?? 'Sender' }}<br>
                    {{ $shipment->sender?->phone ?? '' }}<br>
                    {{ $shipment->sender?->address ?? '' }}
                @else
                    {{ $shipment->receiver_name }}<br>
                    {{ $shipment->receiver_phone }}<br>
                    {{ $shipment->receiver_address }}
                @endif
            </div>
        </div>
        
        <div class="footer">
            Powered by Antigravity OS
        </div>
    </div>
</body>
</html>
