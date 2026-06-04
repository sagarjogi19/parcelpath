<?php

namespace App\Exports;

/**
 * PDF export stub — implement with barryvdh/laravel-dompdf or similar.
 *
 * TODO: Install dompdf package and render adjustment review Blade view to PDF.
 */
class AdjustmentReviewPdfExport
{
    public function __construct(
        public readonly int $adjustmentUploadId
    ) {}

    public function downloadFilename(): string
    {
        return 'adjustments-'.$this->adjustmentUploadId.'.pdf';
    }
}
