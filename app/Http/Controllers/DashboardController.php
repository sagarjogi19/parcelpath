<?php

namespace App\Http\Controllers;

use App\Enums\BulkUploadStatus;
use App\Models\BulkUpload;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $merchant = auth()->user()->merchant;

        $recentUploads = BulkUpload::query()
            ->where('merchant_id', $merchant->id)
            ->latest()
            ->limit(10)
            ->get();

        $stats = [
            'total_uploads' => BulkUpload::where('merchant_id', $merchant->id)->count(),
            'validated_uploads' => BulkUpload::where('merchant_id', $merchant->id)
                ->where('status', BulkUploadStatus::Validated)
                ->count(),
            'processing_uploads' => BulkUpload::where('merchant_id', $merchant->id)
                ->where('status', BulkUploadStatus::Processing)
                ->count(),
        ];

        return view('dashboard', compact('recentUploads', 'stats'));
    }
}
