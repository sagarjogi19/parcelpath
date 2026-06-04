@extends('layouts.app')

@section('title', 'Adjustment Review')

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/fixedcolumns/4.3.0/css/fixedColumns.dataTables.min.css">
<link rel="stylesheet" href="{{ asset('assets/css/review.css') }}">
<link rel="stylesheet" href="{{ asset('assets/css/adjustments-review.css') }}">
@endpush

@section('content')
<h1>Adjustment Review</h1>
<p class="text-muted">{{ $upload->original_filename }} — <span class="badge badge-{{ $upload->status->value }}" id="upload-status">{{ ucfirst($upload->status->value) }}</span></p>

<div class="stats-grid" style="margin:1rem 0;" id="upload-stats">
    <div class="stat-box"><div class="value" id="stat-total">{{ $upload->total_rows }}</div><div class="label">Total</div></div>
    <div class="stat-box"><div class="value" id="stat-matched">{{ $upload->matched_rows }}</div><div class="label">Matched</div></div>
    <div class="stat-box"><div class="value" id="stat-unmatched">{{ $upload->unmatched_rows }}</div><div class="label">Unmatched</div></div>
    <div class="stat-box"><div class="value" id="stat-applied">{{ $upload->applied_rows }}</div><div class="label">Applied</div></div>
</div>

<div id="processing-banner" class="alert alert-success" style="display:none;">
    <span class="spinner"></span> <span id="processing-text">Processing…</span>
</div>

<div class="card toolbar">
    <div class="toolbar-row">
        <div class="filter-group">
            <label>Filter</label>
            <select id="row-filter" class="form-control">
                <option value="all">All</option>
                <option value="unmatched">Unmatched</option>
                <option value="overcharge">Overcharge</option>
                <option value="undercharge">Undercharge</option>
            </select>
        </div>
        <div class="toolbar-actions">
            <button type="button" class="btn btn-secondary" id="btn-export-excel">Export Excel</button>
            <button type="button" class="btn btn-secondary" id="btn-export-pdf">Export PDF (TODO)</button>
            <button type="button" class="btn btn-primary" id="btn-apply" @if($upload->status->value !== 'staged') disabled @endif>Apply to Wallets</button>
        </div>
    </div>
</div>

<div class="card">
    <table id="adjustments-table" class="display data-table" style="width:100%;">
        <thead>
            <tr>
                <th>Tracking #</th>
                <th>Merchant</th>
                <th>Original</th>
                <th>Billed</th>
                <th>Delta</th>
                <th>Markup</th>
                <th>Final Charge</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
    </table>
</div>

<div id="edit-modal" class="modal" style="display:none;">
    <div class="modal-backdrop"></div>
    <div class="modal-dialog card">
        <h2>Edit Amounts</h2>
        <form id="edit-form">
            <input type="hidden" id="edit-id">
            <div class="form-group">
                <label for="edit-billed">Billed Amount</label>
                <input type="number" step="0.01" id="edit-billed" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="edit-original">Original Amount</label>
                <input type="number" step="0.01" id="edit-original" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary" id="btn-save-edit">Save</button>
            <button type="button" class="btn btn-secondary" id="btn-cancel-edit">Cancel</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/fixedcolumns/4.3.0/js/dataTables.fixedColumns.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    window.adjustmentReview = {
        uploadId: {{ $upload->id }},
        initialStatus: @json($upload->status->value),
        urls: {
            rows: @json(route('adjustments.rows', $upload)),
            status: @json(route('adjustments.status', $upload)),
            export: @json(route('adjustments.export', $upload)),
            apply: @json(route('adjustments.apply', $upload)),
            rowUpdate: @json(url('/adjustments/'.$upload->id.'/rows/__ID__')),
        },
        csrfToken: @json(csrf_token()),
        idempotencyKey: @json('apply-adjustments-'.$upload->id.'-'.auth()->id()),
    };
</script>
<script src="{{ asset('assets/js/adjustments-review.js') }}"></script>
@endpush
