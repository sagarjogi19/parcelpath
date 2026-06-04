<?php

namespace App\Http\Controllers;

use App\Enums\BulkUploadStatus;
use App\Http\Requests\BulkUpload\PreviewMappingRequest;
use App\Http\Requests\BulkUpload\StoreBulkUploadRequest;
use App\Http\Requests\BulkUpload\StoreColumnMappingRequest;
use App\Models\BulkUpload;
use App\Services\BulkUpload\BulkUploadService;
use App\Services\BulkUpload\ColumnMappingService;
use App\Support\ShipmentFieldDefinitions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BulkUploadController extends Controller
{
    public function __construct(
        private readonly BulkUploadService $bulkUploadService,
        private readonly ColumnMappingService $columnMappingService
    ) {}

    public function create(): View
    {
        $this->authorize('create', BulkUpload::class);

        return view('bulk-uploads.create');
    }

    public function store(StoreBulkUploadRequest $request): RedirectResponse
    {
        $merchant = $request->user()->merchant;
        $bulkUpload = $this->bulkUploadService->createFromUpload($merchant, $request->file('file'));

        return redirect()
            ->route('bulk-uploads.mapping', $bulkUpload)
            ->with('success', 'File uploaded. Map your columns to continue.');
    }

    public function mapping(BulkUpload $bulkUpload): View
    {
        $this->authorize('view', $bulkUpload);

        $profiles = auth()->user()->merchant
            ->columnMappingProfiles()
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        return view('bulk-uploads.mapping', [
            'bulkUpload' => $bulkUpload,
            'systemFields' => ShipmentFieldDefinitions::systemFields(),
            'serviceLevels' => ShipmentFieldDefinitions::SERVICE_LEVELS,
            'profiles' => $profiles,
        ]);
    }

    public function preview(PreviewMappingRequest $request, BulkUpload $bulkUpload): JsonResponse
    {
        $preview = $this->columnMappingService->previewMappedRows(
            $bulkUpload,
            $request->validated('mapping')
        );

        return response()->json(['preview' => $preview]);
    }

    public function submitMapping(StoreColumnMappingRequest $request, BulkUpload $bulkUpload): RedirectResponse
    {
        $mapping = $request->validated('mapping');
        $saveProfile = $request->boolean('save_profile');
        $profileName = $saveProfile ? ($request->input('profile_name') ?: 'Default Mapping') : null;

        $bulkUpload = $this->bulkUploadService->saveMappingAndProcess(
            $bulkUpload,
            $mapping,
            $profileName,
            $request->boolean('save_as_default')
        );

        $message = $bulkUpload->requiresQueuedProcessing()
            ? 'Upload queued for background processing. You can monitor progress on the review page.'
            : 'Upload is being processed.';

        return redirect()
            ->route('bulk-uploads.review', $bulkUpload)
            ->with('success', $message);
    }

    public function show(BulkUpload $bulkUpload): View|RedirectResponse
    {
        $this->authorize('view', $bulkUpload);

        if (in_array($bulkUpload->status->value, [
            'validated', 'rating', 'rated', 'purchasing', 'completed',
        ], true)) {
            return redirect()->route('bulk-uploads.review', $bulkUpload);
        }

        $rows = $bulkUpload->rows()
            ->orderBy('row_number')
            ->paginate(25);

        return view('bulk-uploads.show', compact('bulkUpload', 'rows'));
    }

    public function index(): View
    {
        $this->authorize('viewAny', BulkUpload::class);

        $uploads = BulkUpload::query()
            ->where('merchant_id', auth()->user()->merchant_id)
            ->latest()
            ->paginate(20);

        return view('bulk-uploads.index', compact('uploads'));
    }

}
