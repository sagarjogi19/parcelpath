<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesBulkUpload;
use App\Http\Requests\BulkUpload\UpdateBulkUploadRowRequest;
use App\Models\BulkUpload;
use App\Models\BulkUploadRow;
use App\Services\BulkUpload\BulkUploadReviewQueryService;
use App\Services\BulkUpload\BulkUploadRowManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BulkUploadRowController extends Controller
{
    use AuthorizesBulkUpload;

    public function __construct(
        private readonly BulkUploadReviewQueryService $reviewQuery,
        private readonly BulkUploadRowManagementService $rowManagement
    ) {}

    public function index(Request $request, BulkUpload $bulkUpload): JsonResponse
    {
        $this->authorizeBulkUpload($bulkUpload);

        return response()->json(
            $this->reviewQuery->dataTablesResponse($bulkUpload, $request->all())
        );
    }

    public function update(
        UpdateBulkUploadRowRequest $request,
        BulkUpload $bulkUpload,
        BulkUploadRow $bulkUploadRow
    ): JsonResponse {
        $this->authorizeBulkUpload($bulkUpload);
        abort_unless($bulkUploadRow->bulk_upload_id === $bulkUpload->id, 404);

        $updated = $this->rowManagement->updateRow($bulkUploadRow, $request->validated());

        return response()->json([
            'message' => 'Row updated and re-validated.',
            'row' => $this->reviewQuery->formatRow($updated),
            'upload' => $bulkUpload->fresh()->only([
                'valid_rows', 'invalid_rows', 'domestic_count', 'international_count', 'total_rows',
            ]),
        ]);
    }

    public function destroy(BulkUpload $bulkUpload, BulkUploadRow $bulkUploadRow): JsonResponse
    {
        $this->authorizeBulkUpload($bulkUpload);
        abort_unless($bulkUploadRow->bulk_upload_id === $bulkUpload->id, 404);

        $this->rowManagement->deleteRow($bulkUploadRow);

        return response()->json([
            'message' => 'Row deleted.',
            'upload' => $bulkUpload->fresh()->only([
                'valid_rows', 'invalid_rows', 'domestic_count', 'international_count', 'total_rows',
            ]),
        ]);
    }

    public function bulkDelete(BulkUpload $bulkUpload): JsonResponse
    {
        $this->authorizeBulkUpload($bulkUpload);

        $deleted = $this->rowManagement->bulkDeleteInvalid($bulkUpload);

        return response()->json([
            'message' => "{$deleted} invalid row(s) deleted.",
            'deleted' => $deleted,
            'upload' => $bulkUpload->fresh()->only([
                'valid_rows', 'invalid_rows', 'domestic_count', 'international_count', 'total_rows',
            ]),
        ]);
    }
}
