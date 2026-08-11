<?php

namespace App\Services\Labels;

class ManifestLabelTemplate extends AbstractLabelTemplate
{
    public function getView(): string
    {
        return 'labels.manifest';
    }

    public function getViewData(object $entity): array
    {
        $payload = [
            't' => 'mnf',
            'id' => $entity->manifest_number,
            'dst' => $entity->destinationHub?->code ?? 'N/A',
        ];

        return [
            'manifest' => $entity,
            'barcodeSvg' => $this->generateBarcode($entity->manifest_number),
            'qrSvg' => $this->generateQrCode($payload),
        ];
    }
}
