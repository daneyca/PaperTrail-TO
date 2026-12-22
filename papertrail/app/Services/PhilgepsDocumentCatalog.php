<?php

namespace App\Services;

use App\Models\AbstractQuotation;
use App\Models\AnnualProcurementPlan;
use App\Models\BacResolution;
use App\Models\InspectionAcceptanceRecord;
use App\Models\ProcurementDocument;
use App\Models\PurchaseOrder;
use App\Models\Rfq;
use App\Models\SupplementalApp;
use Illuminate\Database\Eloquent\Model;

class PhilgepsDocumentCatalog
{
    private const DOCUMENT_TYPES = [
        'purchase_request' => ['label' => 'Purchase Request', 'model' => ProcurementDocument::class],
        'ppmp' => ['label' => 'PPMP', 'model' => ProcurementDocument::class],
        'app' => ['label' => 'Annual Procurement Plan', 'model' => AnnualProcurementPlan::class],
        'supplemental_app' => ['label' => 'Supplemental APP', 'model' => SupplementalApp::class],
        'bac_resolution' => ['label' => 'BAC Resolution', 'model' => BacResolution::class],
        'rfq' => ['label' => 'Request for Quotation', 'model' => Rfq::class],
        'abstract' => ['label' => 'Abstract of Quotations', 'model' => AbstractQuotation::class],
        'purchase_order' => ['label' => 'Purchase Order', 'model' => PurchaseOrder::class],
        'inspection_acceptance' => ['label' => 'Inspection and Acceptance', 'model' => InspectionAcceptanceRecord::class],
    ];

    public function types(): array
    {
        return collect(self::DOCUMENT_TYPES)
            ->map(fn (array $type, string $key) => ['value' => $key, 'label' => $type['label']])
            ->values()
            ->all();
    }

    public function typeKeys(): array
    {
        return array_keys(self::DOCUMENT_TYPES);
    }

    public function options(): array
    {
        $options = [];

        foreach (self::DOCUMENT_TYPES as $type => $definition) {
            $query = $definition['model']::query();

            if ($type === 'purchase_request') {
                $query->whereIn('document_type', ['PR', 'Purchase Request']);
            } elseif ($type === 'ppmp') {
                $query->where('document_type', 'PPMP');
            }

            foreach ($query->latest('id')->limit(150)->get() as $document) {
                $number = $this->numberFor($document);
                $title = $this->projectTitleFor($document);

                $options[] = [
                    'type' => $type,
                    'type_label' => $definition['label'],
                    'id' => $document->getKey(),
                    'number' => $number,
                    'title' => $title,
                    'label' => $definition['label'] . ' · ' . $number . ($title ? ' — ' . $title : ''),
                ];
            }
        }

        return $options;
    }

    public function resolve(string $type, int|string $id): Model
    {
        abort_unless(isset(self::DOCUMENT_TYPES[$type]), 404);

        $query = self::DOCUMENT_TYPES[$type]['model']::query();

        if ($type === 'purchase_request') {
            $query->whereIn('document_type', ['PR', 'Purchase Request']);
        } elseif ($type === 'ppmp') {
            $query->where('document_type', 'PPMP');
        }

        return $query->findOrFail($id);
    }

    public function typeFor(?Model $document): ?string
    {
        if (! $document) {
            return null;
        }

        if ($document instanceof ProcurementDocument) {
            return strtoupper((string) $document->document_type) === 'PPMP' ? 'ppmp' : 'purchase_request';
        }

        foreach (self::DOCUMENT_TYPES as $type => $definition) {
            if ($document instanceof $definition['model']) {
                return $type;
            }
        }

        return null;
    }

    public function projectTitleFor(Model $document): string
    {
        foreach (['project_title', 'title', 'procurement_title', 'purpose', 'name'] as $attribute) {
            if (filled($document->{$attribute} ?? null)) {
                return trim((string) $document->{$attribute});
            }
        }

        foreach (['sourcePrDocument', 'procurementDocument'] as $relation) {
            if (method_exists($document, $relation)) {
                $source = $document->{$relation};
                if ($source && filled($source->title ?? $source->description ?? null)) {
                    return trim((string) ($source->title ?? $source->description));
                }
            }
        }

        return $this->numberFor($document);
    }

    private function numberFor(Model $document): string
    {
        if (method_exists($document, 'displayNumber')) {
            return (string) $document->displayNumber();
        }

        foreach ([
            'document_reference_number', 'tracking_number', 'pr_no', 'rfq_number',
            'resolution_number', 'abstract_number', 'po_number', 'inspection_number', 'app_number',
        ] as $attribute) {
            if (filled($document->{$attribute} ?? null)) {
                return (string) $document->{$attribute};
            }
        }

        return class_basename($document) . ' #' . $document->getKey();
    }
}
