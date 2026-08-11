<?php

namespace App\Services\Labels;

interface LabelTemplateInterface
{
    /**
     * Define the target Blade view.
     */
    public function getView(): string;

    /**
     * Map model data and generated assets to view variables.
     */
    public function getViewData(object $entity): array;

    /**
     * Get the PDF paper size array for DomPDF, e.g., [0, 0, 288, 432] for 4x6.
     */
    public function getPaperSize(string $format): array|string;
}
