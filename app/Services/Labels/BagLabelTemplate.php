<?php

namespace App\Services\Labels;

class BagLabelTemplate extends AbstractLabelTemplate
{
    public function getView(): string
    {
        return 'labels.bag';
    }

    public function getViewData(object $entity): array
    {
        $payload = [
            't' => 'bag',
            'id' => $entity->bag_number,
            'dst' => $entity->destinationBranch?->code ?? 'N/A',
        ];

        return [
            'bag' => $entity,
            'barcodeSvg' => $this->generateBarcode($entity->bag_number),
            'qrSvg' => $this->generateQrCode($payload),
        ];
    }
}
