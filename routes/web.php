<?php

use App\Http\Controllers\AdjustmentReviewController;
use App\Http\Controllers\AdjustmentUploadController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Webhook\IntegrationWebhookController;
use App\Http\Controllers\BulkUploadController;
use App\Http\Controllers\BulkUploadReviewController;
use App\Http\Controllers\BulkUploadRowController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/orders/{provider}', [IntegrationWebhookController::class, 'orders']);

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::middleware('merchant')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/bulk-uploads', [BulkUploadController::class, 'index'])->name('bulk-uploads.index');
        Route::get('/bulk-uploads/create', [BulkUploadController::class, 'create'])->name('bulk-uploads.create');
        Route::post('/bulk-uploads', [BulkUploadController::class, 'store'])->name('bulk-uploads.store');
        Route::get('/bulk-uploads/{bulkUpload}/mapping', [BulkUploadController::class, 'mapping'])->name('bulk-uploads.mapping');
        Route::post('/bulk-uploads/{bulkUpload}/mapping/preview', [BulkUploadController::class, 'preview'])->name('bulk-uploads.mapping.preview');
        Route::post('/bulk-uploads/{bulkUpload}/mapping', [BulkUploadController::class, 'submitMapping'])->name('bulk-uploads.mapping.submit');
        Route::get('/bulk-uploads/{bulkUpload}', [BulkUploadController::class, 'show'])->name('bulk-uploads.show');

        Route::get('/bulk-uploads/{bulkUpload}/review', [BulkUploadReviewController::class, 'review'])->name('bulk-uploads.review');
        Route::get('/bulk-uploads/{bulkUpload}/rows', [BulkUploadRowController::class, 'index'])->name('bulk-uploads.rows.index');
        Route::put('/bulk-uploads/{bulkUpload}/rows/{bulkUploadRow}', [BulkUploadRowController::class, 'update'])->name('bulk-uploads.rows.update');
        Route::delete('/bulk-uploads/{bulkUpload}/rows/{bulkUploadRow}', [BulkUploadRowController::class, 'destroy'])->name('bulk-uploads.rows.destroy');
        Route::post('/bulk-uploads/{bulkUpload}/rows/bulk-delete', [BulkUploadRowController::class, 'bulkDelete'])->name('bulk-uploads.rows.bulk-delete');
        Route::get('/bulk-uploads/{bulkUpload}/status', [BulkUploadReviewController::class, 'status'])->name('bulk-uploads.status');
        Route::get('/bulk-uploads/{bulkUpload}/export', [BulkUploadReviewController::class, 'export'])->name('bulk-uploads.export');
        Route::post('/bulk-uploads/{bulkUpload}/fetch-rates', [BulkUploadReviewController::class, 'fetchRates'])->name('bulk-uploads.fetch-rates');
        Route::post('/bulk-uploads/{bulkUpload}/purchase', [BulkUploadReviewController::class, 'purchase'])->name('bulk-uploads.purchase');

        Route::get('/adjustments', [AdjustmentUploadController::class, 'index'])->name('adjustments.index');
        Route::get('/adjustments/upload', [AdjustmentUploadController::class, 'create'])->name('adjustments.create');
        Route::post('/adjustments/upload', [AdjustmentUploadController::class, 'store'])->name('adjustments.store');
        Route::get('/adjustments/{adjustmentUpload}/review', [AdjustmentReviewController::class, 'review'])->name('adjustments.review');
        Route::get('/adjustments/{adjustmentUpload}/rows', [AdjustmentReviewController::class, 'rows'])->name('adjustments.rows');
        Route::put('/adjustments/{adjustmentUpload}/rows/{shipmentAdjustment}', [AdjustmentReviewController::class, 'update'])->name('adjustments.rows.update');
        Route::post('/adjustments/{adjustmentUpload}/apply', [AdjustmentReviewController::class, 'apply'])->name('adjustments.apply');
        Route::get('/adjustments/{adjustmentUpload}/export', [AdjustmentReviewController::class, 'export'])->name('adjustments.export');
        Route::get('/adjustments/{adjustmentUpload}/status', [AdjustmentReviewController::class, 'status'])->name('adjustments.status');
    });
});
