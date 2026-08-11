<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>DRS Label - {{ $drs->drs_number }}</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; margin: 0; padding: 20px; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 10px; }
        .header h1 { margin: 0 0 10px 0; font-size: 24px; }
        .info-table { width: 100%; margin-bottom: 20px; border-collapse: collapse; }
        .info-table td { padding: 5px; vertical-align: top; }
        .info-table strong { display: inline-block; width: 100px; }
        .barcode { text-align: right; }
        .barcode img { max-height: 50px; }
        
        .shipments-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        .shipments-table th, .shipments-table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        .shipments-table th { background-color: #f5f5f5; }
        
        .summary { display: flex; justify-content: space-between; margin-bottom: 40px; }
        .summary div { border: 1px solid #ddd; padding: 10px; width: 30%; text-align: center; }
        
        .signatures { display: flex; justify-content: space-between; margin-top: 50px; }
        .signature-box { width: 45%; text-align: center; }
        .signature-line { border-top: 1px solid #000; margin-top: 40px; padding-top: 5px; }
    </style>
</head>
<body>

    <div class="header">
        <h1>DELIVERY RUN SHEET</h1>
    </div>

    <table class="info-table">
        <tr>
            <td style="width: 50%;">
                <strong>DRS No:</strong> {{ $drs->drs_number }}<br>
                <strong>Date:</strong> {{ $drs->created_at->format('Y-m-d') }}<br>
                <strong>Driver:</strong> {{ $drs->driver->name ?? 'N/A' }}<br>
                <strong>Vehicle:</strong> {{ $drs->vehicle_number ?? 'N/A' }}<br>
                <strong>Branch:</strong> {{ $drs->branch->name ?? 'N/A' }}
            </td>
            <td class="barcode" style="width: 50%;">
                <img src="data:image/png;base64,{{ $barcode }}" alt="Barcode"><br>
                <small>{{ $drs->drs_number }}</small>
            </td>
        </tr>
    </table>

    <table class="shipments-table">
        <thead>
            <tr>
                <th>Seq</th>
                <th>AWB Number</th>
                <th>Receiver Name</th>
                <th>Address</th>
                <th>COD Amount</th>
                <th>Signature / Stamp</th>
            </tr>
        </thead>
        <tbody>
            @foreach($shipments as $shipment)
            <tr>
                <td>{{ $shipment->pivot->sequence_number ?? 0 }}</td>
                <td><strong>{{ $shipment->awb_number }}</strong></td>
                <td>{{ $shipment->receiver_name }}</td>
                <td>{{ $shipment->receiver_address }}</td>
                <td>{{ $shipment->cod_amount > 0 ? number_format($shipment->cod_amount, 2) : 'N/A' }}</td>
                <td></td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div style="margin-bottom: 30px;">
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="border: 1px solid #ddd; padding: 10px; text-align: center; width: 33%;">
                    <strong>Total Shipments</strong><br>
                    {{ $drs->total_shipments }}
                </td>
                <td style="border: 1px solid #ddd; padding: 10px; text-align: center; width: 33%;">
                    <strong>Delivered Count</strong><br>
                    {{ $drs->delivered_count }}
                </td>
                <td style="border: 1px solid #ddd; padding: 10px; text-align: center; width: 33%;">
                    <strong>Pending Count</strong><br>
                    {{ $drs->pending_count }}
                </td>
            </tr>
        </table>
    </div>

    <table style="width: 100%; margin-top: 50px;">
        <tr>
            <td style="width: 45%; text-align: center;">
                <div style="border-top: 1px solid #000; padding-top: 5px; margin-top: 40px;">
                    <strong>Driver Signature</strong>
                </div>
            </td>
            <td style="width: 10%;"></td>
            <td style="width: 45%; text-align: center;">
                <div style="border-top: 1px solid #000; padding-top: 5px; margin-top: 40px;">
                    <strong>Branch Supervisor Signature</strong>
                </div>
            </td>
        </tr>
    </table>

</body>
</html>
