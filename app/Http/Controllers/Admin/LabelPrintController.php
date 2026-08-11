<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\Manifest;
use App\Models\Bag;
use App\Services\LabelGenerationService;
use Illuminate\Http\Request;

class LabelPrintController extends Controller
{
    public function print(Request $request, LabelGenerationService $service, $type, $id)
    {
        $entity = null;
        switch ($type) {
            case 'awb':
                $entity = Shipment::findOrFail($id);
                break;
            case 'manifest':
                $entity = Manifest::findOrFail($id);
                break;
            case 'bag':
                $entity = Bag::findOrFail($id);
                break;
            default:
                abort(404, "Invalid label type");
        }

        $format = $request->query('format', '4x6');
        $pdf = $service->generateLabel($entity, $format);

        return $pdf->stream("{$type}_{$id}.pdf");
    }

    public function printBulk(Request $request, LabelGenerationService $service, $type)
    {
        $ids = explode(',', $request->query('ids', ''));
        if (empty($ids)) {
            abort(400, "No IDs provided");
        }

        $entities = collect();
        switch ($type) {
            case 'awb':
                $entities = Shipment::whereIn('id', $ids)->get();
                break;
            case 'manifest':
                $entities = Manifest::whereIn('id', $ids)->get();
                break;
            case 'bag':
                $entities = Bag::whereIn('id', $ids)->get();
                break;
            default:
                abort(404, "Invalid label type");
        }

        if ($entities->isEmpty()) {
            abort(404, "No entities found");
        }

        $format = $request->query('format', '4x6');
        $pdf = $service->generateBulkLabels($entities, $format);

        return $pdf->stream("bulk_{$type}_labels.pdf");
    }
}
