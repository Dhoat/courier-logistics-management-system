<?php

namespace App\Services;

use App\Models\Shipment;
use App\Models\Manifest;
use App\Models\Bag;
use App\Services\Labels\LabelTemplateInterface;
use App\Services\Labels\StandardAwbTemplate;
use App\Services\Labels\ManifestLabelTemplate;
use App\Services\Labels\BagLabelTemplate;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;

class LabelGenerationService
{
    /**
     * Resolves the correct template for a given entity.
     * Future: Add logic here to return CodAwbTemplate, etc based on shipment data.
     */
    protected function resolveTemplate(object $entity): LabelTemplateInterface
    {
        if ($entity instanceof Shipment) {
            return new StandardAwbTemplate();
        } elseif ($entity instanceof Manifest) {
            return new ManifestLabelTemplate();
        } elseif ($entity instanceof Bag) {
            return new BagLabelTemplate();
        } elseif ($entity instanceof \App\Models\DeliveryRunSheet) {
            return new \App\Services\Labels\DrsLabelTemplate();
        }

        throw new \InvalidArgumentException("No label template registered for entity type.");
    }

    /**
     * Generate a PDF label for a single entity.
     */
    public function generateLabel(object $entity, string $format = '4x6')
    {
        $template = $this->resolveTemplate($entity);
        $data = $template->getViewData($entity);
        $paper = $template->getPaperSize($format);

        $pdf = Pdf::loadView($template->getView(), $data);
        
        if (is_array($paper)) {
            $pdf->setPaper($paper);
        } else {
            $pdf->setPaper($paper, 'portrait');
        }

        return $pdf;
    }

    /**
     * Generate a bulk PDF containing multiple labels.
     */
    public function generateBulkLabels(Collection $entities, string $format = '4x6')
    {
        // Instead of a single model view, we need a bulk view that wraps multiple models
        // But the simplest way is to compile the HTML for each and concatenate them with page breaks.
        $htmlContent = '';
        $paper = null;

        foreach ($entities as $entity) {
            $template = $this->resolveTemplate($entity);
            if (!$paper) {
                $paper = $template->getPaperSize($format);
            }
            $data = $template->getViewData($entity);
            $html = view($template->getView(), $data)->render();
            
            // Add a page break after each label (except possibly the last, but dompdf handles it)
            $htmlContent .= '<div style="page-break-after: always;">' . $html . '</div>';
        }

        $pdf = Pdf::loadHTML($htmlContent);

        if (is_array($paper)) {
            $pdf->setPaper($paper);
        } else {
            $pdf->setPaper($paper, 'portrait');
        }

        return $pdf;
    }
}
