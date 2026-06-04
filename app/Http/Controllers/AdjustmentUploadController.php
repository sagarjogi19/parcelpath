<?php

namespace App\Http\Controllers;

use App\Http\Requests\Adjustments\StoreAdjustmentUploadRequest;
use App\Models\AdjustmentUpload;
use App\Services\Adjustments\AdjustmentUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdjustmentUploadController extends Controller
{
    public function __construct(
        private readonly AdjustmentUploadService $uploadService
    ) {}

    public function index(): View
    {
        $this->authorize('viewAny', AdjustmentUpload::class);

        $uploads = AdjustmentUpload::query()->latest()->paginate(20);

        return view('adjustments.index', compact('uploads'));
    }

    public function create(): View
    {
        $this->authorize('create', AdjustmentUpload::class);

        return view('adjustments.create');
    }

    public function store(StoreAdjustmentUploadRequest $request): RedirectResponse
    {
        $upload = $this->uploadService->store(
            $request->file('file'),
            $request->user()->id
        );

        return redirect()
            ->route('adjustments.review', $upload)
            ->with('success', 'Carrier adjustment file queued for processing.');
    }
}
