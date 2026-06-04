@extends('layouts.app')

@section('title', 'Review Upload')

@push('styles')
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="{{ asset('assets/css/review.css') }}">
@endpush

@section('content')
<h1>Review: {{ $bulkUpload->original_filename }}</h1>

<div class="stats-grid" style="margin:1rem 0;" id="upload-stats">
    <div class="stat-box">
        <div class="value"><span class="badge badge-{{ $bulkUpload->status->value }}" id="stat-status">{{ ucfirst($bulkUpload->status->value) }}</span></div>
        <div class="label">Status</div>
    </div>
    <div class="stat-box">
        <div class="value" id="stat-valid">{{ $bulkUpload->valid_rows }}</div>
        <div class="label">Valid</div>
    </div>
    <div class="stat-box">
        <div class="value" id="stat-invalid">{{ $bulkUpload->invalid_rows }}</div>
        <div class="label">Invalid</div>
    </div>
    <div class="stat-box">
        <div class="value" id="stat-domestic-intl">{{ $bulkUpload->domestic_count }} / {{ $bulkUpload->international_count }}</div>
        <div class="label">Domestic / Intl</div>
    </div>
    <div class="stat-box">
        <div class="value">${{ number_format($walletBalanceCents / 100, 2) }}</div>
        <div class="label">Wallet Balance</div>
    </div>
</div>

<div id="processing-banner" class="alert alert-success" style="display:none;">
    <span class="spinner"></span> <span id="processing-text">Processing upload…</span>
</div>

<div class="card toolbar">
    <div class="toolbar-row">
        <div class="filter-group">
            <label>Filter</label>
            <select id="row-filter" class="form-control">
                <option value="all">All</option>
                <option value="valid">Valid</option>
                <option value="invalid">Invalid</option>
                <option value="warnings">Warnings</option>
                <option value="international">International</option>
            </select>
        </div>
        <div class="filter-group">
            <label>Carrier</label>
            <select id="carrier-select" class="form-control">
                @foreach ($carriers as $carrier)
                <option value="{{ $carrier }}" @selected($bulkUpload->carrier === $carrier)>{{ strtoupper(str_replace('_', ' ', $carrier)) }}</option>
                @endforeach
            </select>
        </div>
        <div class="toolbar-actions">
            <button type="button" class="btn btn-secondary" id="btn-bulk-delete" data-action="bulk-delete">Delete Invalid Rows</button>
            <button type="button" class="btn btn-secondary" id="btn-export" data-action="export">Export Excel</button>
            <button type="button" class="btn btn-primary" id="btn-fetch-rates" data-action="fetch-rates">Fetch Rates</button>
            <button type="button" class="btn btn-primary" id="btn-purchase" data-action="purchase">Purchase Labels</button>
        </div>
    </div>
</div>

<div class="card">
    <table id="review-table" class="display data-table" style="width:100%;">
        <thead>
            <tr>
                <th>#</th>
                <th>Status</th>
                <th>Recipient</th>
                <th>Destination</th>
                <th>Package</th>
                <th>Intl</th>
                <th>Rate</th>
                <th>Issues</th>
                <th>Actions</th>
            </tr>
        </thead>
    </table>
</div>

<div id="edit-modal" class="modal" style="display:none;" aria-hidden="true">
    <div class="modal-backdrop"></div>
    <div class="modal-dialog card">
        <h2>Edit Row <span id="edit-row-number"></span></h2>
        <form id="edit-row-form">
            <input type="hidden" id="edit-row-id">
            <div class="mapping-grid">
                @foreach (\App\Support\ShipmentFieldDefinitions::systemFields() as $field => $meta)
                <div class="form-group">
                    <label for="edit_{{ $field }}">{{ $meta['label'] }} @if($meta['required'])<span class="required-mark">*</span>@endif</label>
                    @if ($field === 'service_level')
                    <select name="{{ $field }}" id="edit_{{ $field }}" class="form-control" @if($meta['required']) required @endif>
                        <option value="">—</option>
                        @foreach (\App\Support\ShipmentFieldDefinitions::SERVICE_LEVELS as $level)
                        <option value="{{ $level }}">{{ ucfirst($level) }}</option>
                        @endforeach
                    </select>
                    @else
                    <input type="text" name="{{ $field }}" id="edit_{{ $field }}" class="form-control" @if($meta['required']) required @endif>
                    @endif
                </div>
                @endforeach
            </div>
            <div style="margin-top:1rem;display:flex;gap:0.5rem;">
                <button type="submit" class="btn btn-primary" id="btn-save-row">Save &amp; Re-validate</button>
                <button type="button" class="btn btn-secondary" id="btn-cancel-edit">Cancel</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    window.bulkUploadReview = {
        bulkUploadId: {{ $bulkUpload->id }},
        initialStatus: @json($bulkUpload->status->value),
        urls: {
            rows: @json(route('bulk-uploads.rows.index', $bulkUpload)),
            status: @json(route('bulk-uploads.status', $bulkUpload)),
            export: @json(route('bulk-uploads.export', $bulkUpload)),
            fetchRates: @json(route('bulk-uploads.fetch-rates', $bulkUpload)),
            purchase: @json(route('bulk-uploads.purchase', $bulkUpload)),
            bulkDelete: @json(route('bulk-uploads.rows.bulk-delete', $bulkUpload)),
            rowUpdate: @json(url('/bulk-uploads/'.$bulkUpload->id.'/rows/__ROW__')),
            rowDelete: @json(url('/bulk-uploads/'.$bulkUpload->id.'/rows/__ROW__')),
        },
        csrfToken: @json(csrf_token()),
        purchaseIdempotencyKey: @json('purchase-' . $bulkUpload->id . '-' . auth()->id()),
    };
</script>
<script src="{{ asset('assets/js/bulk-upload-review.js') }}"></script>
@endpush
