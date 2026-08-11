<?php

namespace App\Services\Labels;

use Picqer\Barcode\BarcodeGeneratorSVG;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

abstract class AbstractLabelTemplate implements LabelTemplateInterface
{
    /**
     * Helper to generate a Code128 SVG barcode.
     */
    protected function generateBarcode(string $data): string
    {
        $generator = new BarcodeGeneratorSVG();
        // Generate Code128 SVG, scale 2, height 50, black
        return $generator->getBarcode($data, $generator::TYPE_CODE_128, 2, 50, 'black');
    }

    /**
     * Helper to generate an SVG QR Code containing JSON payload.
     */
    protected function generateQrCode(array $payload): string
    {
        $json = json_encode($payload);
        return QrCode::size(120)->format('svg')->generate($json);
    }

    /**
     * Convert descriptive format to DomPDF points.
     */
    public function getPaperSize(string $format): array|string
    {
        switch (strtolower($format)) {
            case '4x6':
                // 4x6 inches = 288x432 points
                return [0, 0, 288, 432];
            case 'a6':
                // A6 standard size
                return 'A6';
            case 'a4':
                return 'A4';
            default:
                return [0, 0, 288, 432]; // Default 4x6
        }
    }
}
