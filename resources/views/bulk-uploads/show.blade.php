@extends('layouts.app')

@section('title', 'Upload Review')

@section('content')
<h1>Upload Review</h1>
<p class="text-muted">{{ $bulkUpload->original_filename }}</p>

<div class="stats-grid" style="margin:1.5rem 0;">
    <div class="stat-box">
        <div class="value"><span class="badge badge-{{ $bulkUpload->status->value }}">{{ ucfirst($bulkUpload->status->value) }}</span></div>
        <div class="label">Status</div>
    </div>
    <div class="stat-box">
        <div class="value">{{ $bulkUpload->total_rows }}</div>
        <div class="label">Total Rows</div>
    </div>
    <div class="stat-box">
        <div class="value">{{ $bulkUpload->valid_rows }}</div>
        <div class="label">Valid Rows</div>
    </div>
    <div class="stat-box">
        <div class="value">{{ $bulkUpload->invalid_rows }}</div>
        <div class="label">Invalid Rows</div>
    </div>
    <div class="stat-box">
        <div class="value">{{ $bulkUpload->domestic_count }} / {{ $bulkUpload->international_count }}</div>
        <div class="label">Domestic / International</div>
    </div>
</div>

@if ($bulkUpload->status->value === 'processing')
<div class="alert alert-success" id="processing-notice">
    Processing in progress… This page will refresh automatically.
</div>
@endif

@if ($bulkUpload->status->value === 'failed')
<div class="alert alert-error">
    Upload failed: {{ $bulkUpload->failure_reason }}
</div>
@endif

@if ($bulkUpload->status->value === 'validated')
<div class="card">
    <p>
        <strong>{{ $bulkUpload->valid_rows }}</strong> valid and
        <strong>{{ $bulkUpload->invalid_rows }}</strong> invalid row(s) of
        {{ $bulkUpload->total_rows }} total.
        Rows with warnings (e.g. duplicate references) remain valid — see row details.
        Ready for Phase 2 review.
    </p>
</div>
@endif

<div class="card">
    <h2>Row Details</h2>
    @if ($rows->isEmpty() && $bulkUpload->status->value !== 'validated')
        <p class="text-muted">Rows will appear here once processing completes.</p>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Status</th>
                    <th>Recipient</th>
                    <th>Destination</th>
                    <th>Package</th>
                    <th>Intl</th>
                    <th>Issues</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                @php $parsed = $row->parsed_data_json ?? []; @endphp
                <tr>
                    <td>{{ $row->row_number }}</td>
                    <td><span class="badge badge-{{ $row->status->value }}">{{ ucfirst($row->status->value) }}</span></td>
                    <td>{{ $parsed['recipient_name'] ?? '—' }}</td>
                    <td>
                        {{ $parsed['city'] ?? '' }}, {{ $parsed['state'] ?? '' }} {{ $parsed['zip'] ?? '' }}<br>
                        <span class="text-muted">{{ $parsed['country'] ?? '' }}</span>
                    </td>
                    <td>
                        {{ $parsed['weight_oz'] ?? '—' }} oz<br>
                        {{ $parsed['length_in'] ?? '—' }}×{{ $parsed['width_in'] ?? '—' }}×{{ $parsed['height_in'] ?? '—' }} in<br>
                        {{ $parsed['service_level'] ?? '' }}
                    </td>
                    <td>{{ $row->is_international ? 'Yes' : 'No' }}</td>
                    <td>
                        @if (!empty($row->validation_errors_json))
                        <ul class="error-list">
                            @foreach ($row->validation_errors_json as $issue)
                            <li class="severity-{{ $issue['severity'] }}">
                                <strong>{{ $issue['field'] }}:</strong> {{ $issue['message'] }}
                            </li>
                            @endforeach
                        </ul>
                        @else
                        <span class="text-muted">—</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        {{ $rows->links() }}
    @endif
</div>

<p><a href="{{ route('bulk-uploads.index') }}">&larr; All uploads</a></p>
@endsection

@push('scripts')
@if ($bulkUpload->status->value === 'processing')
<script src="{{ asset('assets/js/bulk-upload-status.js') }}"></script>
@endif
@endpush
