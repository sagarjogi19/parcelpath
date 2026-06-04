<?php

namespace App\Http\Controllers;

use App\Enums\AdjustmentUploadStatus;
use App\Exceptions\InsufficientWalletBalanceException;
use App\Exports\AdjustmentReviewExport;
use App\Exports\AdjustmentReviewPdfExport;
use App\Http\Requests\Adjustments\ApplyAdjustmentsRequest;
use App\Http\Requests\Adjustments\UpdateShipmentAdjustmentRequest;
use App\Models\AdjustmentUpload;
use App\Models\ShipmentAdjustment;
use App\Services\Adjustments\AdjustmentApplyService;
use App\Services\Adjustments\AdjustmentReviewQueryService;
use App\Services\Adjustments\AdjustmentRowUpdateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdjustmentReviewController extends Controller
{
    public function __construct(
        private readonly AdjustmentReviewQueryService $reviewQuery,
        private readonly AdjustmentRowUpdateService $rowUpdateService,
        private readonly AdjustmentApplyService $applyService
    ) {}

    public function review(AdjustmentUpload $adjustmentUpload): View
    {
        $this->authorize('view', $adjustmentUpload);

        return view('adjustments.review', ['upload' => $adjustmentUpload]);
    }

    public function rows(Request $request, AdjustmentUpload $adjustmentUpload): JsonResponse
    {
        $this->authorize('view', $adjustmentUpload);

        return response()->json(
            $this->reviewQuery->dataTablesResponse($adjustmentUpload, $request->all())
        );
    }

    public function update(
        UpdateShipmentAdjustmentRequest $request,
        AdjustmentUpload $adjustmentUpload,
        ShipmentAdjustment $shipmentAdjustment
    ): JsonResponse {
        abort_unless($shipmentAdjustment->adjustment_upload_id === $adjustmentUpload->id, 404);

        if ($adjustmentUpload->status === AdjustmentUploadStatus::Applied) {
            return response()->json(['message' => 'Adjustments already applied.'], 422);
        }

        $updated = $this->rowUpdateService->update($shipmentAdjustment, $request->validated());

        return response()->json([
            'message' => 'Adjustment updated.',
            'row' => $this->reviewQuery->formatRow($updated),
        ]);
    }

    public function apply(ApplyAdjustmentsRequest $request, AdjustmentUpload $adjustmentUpload): JsonResponse
    {
        $this->authorize('apply', $adjustmentUpload);

        if ($adjustmentUpload->status === AdjustmentUploadStatus::Applied) {
            return response()->json(['message' => 'Adjustments already applied.'], 422);
        }

        if ($adjustmentUpload->status !== AdjustmentUploadStatus::Staged) {
            return response()->json(['message' => 'Upload must be staged before applying.'], 422);
        }

        try {
            $result = $this->applyService->apply(
                $adjustmentUpload,
                $request->validated('idempotency_key')
            );

            return response()->json([
                'message' => "Applied {$result['applied']} adjustment(s).",
                'result' => $result,
            ]);
        } catch (InsufficientWalletBalanceException $e) {
            return response()->json(['message' => $e->getMessage()], 402);
        }
    }

    public function export(Request $request, AdjustmentUpload $adjustmentUpload): BinaryFileResponse|JsonResponse
    {
        $this->authorize('view', $adjustmentUpload);

        $format = $request->query('format', 'excel');
        $filter = $request->query('filter', 'all');
        $search = $request->query('search');

        if ($format === 'pdf') {
            return response()->json([
                'message' => 'PDF export is not yet implemented.',
                'todo' => 'Install dompdf and implement '.AdjustmentReviewPdfExport::class,
            ], 501);
        }

        $filename = sprintf('adjustments-%d-%s.xlsx', $adjustmentUpload->id, now()->format('Ymd-His'));

        return Excel::download(
            new AdjustmentReviewExport($adjustmentUpload, $filter, $search),
            $filename
        );
    }

    public function status(AdjustmentUpload $adjustmentUpload): JsonResponse
    {
        $this->authorize('view', $adjustmentUpload);

        return response()->json([
            'id' => $adjustmentUpload->id,
            'status' => $adjustmentUpload->status->value,
            'total_rows' => $adjustmentUpload->total_rows,
            'matched_rows' => $adjustmentUpload->matched_rows,
            'unmatched_rows' => $adjustmentUpload->unmatched_rows,
            'applied_rows' => $adjustmentUpload->applied_rows,
            'timing_log' => $adjustmentUpload->timing_log,
        ]);
    }
}
