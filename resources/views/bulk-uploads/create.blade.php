@extends('layouts.app')

@section('title', 'Bulk Upload')

@section('content')
<h1>Bulk Shipment Upload</h1>
<p class="text-muted">Upload a .csv or .xlsx file (max 5 MB). You will map columns on the next step.</p>

<div class="card">
    <form method="POST" action="{{ route('bulk-uploads.store') }}" enctype="multipart/form-data" id="bulk-upload-form">
        @csrf
        <div class="form-group">
            <label for="file">Spreadsheet File</label>
            <input type="file" name="file" id="file" class="form-control" accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
            <p class="text-muted" style="margin-top:0.5rem;">Supported: .csv, .xlsx — maximum 5 MB</p>
        </div>
        <button type="submit" class="btn btn-primary" id="upload-submit">Upload &amp; Map Columns</button>
    </form>
</div>
@endsection

@push('scripts')
<script src="{{ asset('assets/js/bulk-upload.js') }}"></script>
@endpush
