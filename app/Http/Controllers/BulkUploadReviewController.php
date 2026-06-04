<?php

namespace App\Http\Controllers;

use App\Enums\BulkUploadStatus;
use App\Exceptions\InsufficientWalletBalanceException;
use App\Exports\BulkUploadValidRowsExport;
use App\Http\Controllers\Concerns\AuthorizesBulkUpload;
use App\Http\Requests\BulkUpload\PurchaseLabelsRequest;
use App\Models\BulkUpload;
use App\Services\BulkUpload\BulkUploadRateFetchService;
use App\Services\BulkUpload\LabelPurchaseService;
use App\Services\Wallet\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BulkUploadReviewController extends Controller
{
    use AuthorizesBulkUpload;

    public function __construct(
        private readonly WalletService $walletService,
        private readonly BulkUploadRateFetchService $rateFetchService,
        private readonly LabelPurchaseService $labelPurchaseService
    ) {}

    public function review(BulkUpload $bulkUpload): View
    {
        $this->authorizeBulkUpload($bulkUpload);

        $wallet = $this->walletService->getOrCreateWallet($bulkUpload->merchant);

        return view('bulk-uploads.review', [
            'bulkUpload' => $bulkUpload,
            'walletBalanceCents' => $wallet->balance_cents,
            'carriers' => ['ups_mock', 'fedex_mock', 'usps_mock'],
        ]);
    }

    public function status(BulkUpload $bulkUpload): JsonResponse
    {
        $this->authorizeBulkUpload($bulkUpload);

        $batchProgress = null;
        if ($bulkUpload->rates_batch_id && $bulkUpload->status === BulkUploadStatus::Rating) {
            $batch = \Illuminate\Support\Facades\Bus::findBatch($bulkUpload->rates_batch_id);
            if ($batch) {
                $batchProgress = [
                    'total_jobs' => $batch->totalJobs,
                    'processed_jobs' => $batch->processedJobs(),
                    'failed_jobs' => $batch->failedJobs,
                    'progress' => $batch->progress(),
                ];
            }
        }

        return response()->json([
            'id' => $bulkUpload->id,
            'status' => $bulkUpload->status->value,
            'total_rows' => $bulkUpload->total_rows,
            'valid_rows' => $bulkUpload->valid_rows,
            'invalid_rows' => $bulkUpload->invalid_rows,
            'domestic_count' => $bulkUpload->domestic_count,
            'international_count' => $bulkUpload->international_count,
            'carrier' => $bulkUpload->carrier,
            'rated_at' => $bulkUpload->rated_at?->toIso8601String(),
            'completed_at' => $bulkUpload->completed_at?->toIso8601String(),
            'failure_reason' => $bulkUpload->failure_reason,
            'batch' => $batchProgress,
        ]);
    }

    public function export(Request $request, BulkUpload $bulkUpload): BinaryFileResponse
    {
        $this->authorizeBulkUpload($bulkUpload);

        $filter = $request->query('filter', 'valid');
        $search = $request->query('search');

        $filename = sprintf('bulk-upload-%d-%s-%s.xlsx', $bulkUpload->id, $filter, now()->format('Ymd-His'));

        return Excel::download(
            new BulkUploadValidRowsExport($bulkUpload, $filter, $search),
            $filename
        );
    }

    public function fetchRates(Request $request, BulkUpload $bulkUpload): JsonResponse
    {
        $this->authorizeBulkUpload($bulkUpload);

        if (! in_array($bulkUpload->status, [BulkUploadStatus::Validated, BulkUploadStatus::Rated], true)) {
            return response()->json(['message' => 'Rates can only be fetched for validated uploads.'], 422);
        }

        $carrier = $request->input('carrier', $bulkUpload->carrier ?? 'ups_mock');
        $batchId = $this->rateFetchService->dispatchBatch($bulkUpload->fresh(), $carrier);

        return response()->json([
            'message' => 'Rate fetch started.',
            'batch_id' => $batchId,
            'status' => BulkUploadStatus::Rating->value,
        ]);
    }

    public function purchase(PurchaseLabelsRequest $request, BulkUpload $bulkUpload): JsonResponse
    {
        $this->authorizeBulkUpload($bulkUpload);

        try {
            $result = $this->labelPurchaseService->purchase(
                $bulkUpload->fresh(),
                $request->validated('idempotency_key')
            );

            return response()->json([
                'message' => $result['message'],
                'purchase' => [
                    'id' => $result['purchase']->id,
                    'status' => $result['purchase']->status->value,
                    'total_cents' => $result['purchase']->total_cents,
                    'labels_purchased' => $result['purchase']->labels_purchased,
                ],
                'upload_status' => $bulkUpload->fresh()->status->value,
            ]);
        } catch (InsufficientWalletBalanceException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'required_cents' => $e->requiredCents,
                'available_cents' => $e->availableCents,
            ], 402);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
