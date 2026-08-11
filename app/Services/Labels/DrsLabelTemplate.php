<?php

namespace App\Services\Labels;

use App\Models\DeliveryRunSheet;

class DrsLabelTemplate extends AbstractLabelTemplate
{
    public function getView(): string
    {
        return 'labels.drs';
    }

    public function getViewData(object $entity): array
    {
        /** @var DeliveryRunSheet $entity */
        return [
            'drs' => $entity,
            'shipments' => $entity->shipments,
            'barcode' => $this->generateBarcode($entity->drs_number),
            'qr_code' => $this->generateQrCode([
                't' => 'drs',
                'id' => $entity->drs_number,
            ]),
        ];
    }

    public function getPaperSize(string $format = 'A4'): array|string
    {
        return 'a4';
    }
}
