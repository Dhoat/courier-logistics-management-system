<?php

namespace App\Services\Labels;

class StandardAwbTemplate extends AbstractLabelTemplate
{
    public function getView(): string
    {
        return 'labels.awb';
    }

    public function getViewData(object $entity): array
    {
        $payload = [
            't' => 'awb',
            'id' => $entity->awb_number,
            'cod' => (float) $entity->cod_amount ?? 0,
            'dst' => $entity->destinationBranch?->code ?? 'N/A',
        ];

        return [
            'shipment' => $entity,
            'barcodeSvg' => $this->generateBarcode($entity->awb_number),
            'qrSvg' => $this->generateQrCode($payload),
            'isCod' => $payload['cod'] > 0,
            'isRto' => (bool) $entity->is_rto,
        ];
    }
}
