@extends('layouts.app')

@section('title', 'Column Mapping')

@section('content')
<h1>Map Columns</h1>
<p class="text-muted">
    File: <strong>{{ $bulkUpload->original_filename }}</strong> —
    {{ $bulkUpload->total_rows }} data row(s) detected
</p>

<div class="card">
    @if ($profiles->isNotEmpty())
    <div class="form-group">
        <label for="profile-select">Load Saved Mapping Profile</label>
        <select id="profile-select" class="form-control">
            <option value="">— Select a profile —</option>
            @foreach ($profiles as $profile)
            <option value="{{ $profile->id }}" data-mapping='@json($profile->mapping_json)'>
                {{ $profile->name }}{{ $profile->is_default ? ' (default)' : '' }}
            </option>
            @endforeach
        </select>
    </div>
    <hr>
    @endif

    <form method="POST" action="{{ route('bulk-uploads.mapping.submit', $bulkUpload) }}" id="mapping-form">
        @csrf
        <div class="mapping-grid">
            @foreach ($systemFields as $field => $meta)
            <div class="form-group">
                <label for="mapping_{{ $field }}">
                    {{ $meta['label'] }}
                    @if ($meta['required'])<span class="required-mark">*</span>@endif
                </label>
                <select name="mapping[{{ $field }}]" id="mapping_{{ $field }}" class="form-control mapping-select" data-field="{{ $field }}">
                    <option value="">— Not mapped —</option>
                    @foreach ($bulkUpload->file_headers as $header)
                    <option value="{{ $header }}" @selected(old("mapping.{$field}", $bulkUpload->mapping_json[$field] ?? '') === $header)>
                        {{ $header }}
                    </option>
                    @endforeach
                </select>
            </div>
            @endforeach
        </div>

        <div class="card" style="background:#f9fafb;margin-top:1.5rem;">
            <h3 style="margin-top:0;">Save Mapping Profile</h3>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="save_profile" value="1" id="save_profile">
                    Save this mapping for future uploads
                </label>
            </div>
            <div class="form-group" id="profile-name-group" style="display:none;">
                <label for="profile_name">Profile Name</label>
                <input type="text" name="profile_name" id="profile_name" class="form-control" placeholder="e.g. Standard Export">
            </div>
            <div class="form-group" id="profile-default-group" style="display:none;">
                <label>
                    <input type="checkbox" name="save_as_default" value="1">
                    Set as default profile
                </label>
            </div>
        </div>

        <div style="margin-top:1rem;display:flex;gap:0.75rem;">
            <button type="button" class="btn btn-secondary" id="preview-mapping-btn">Preview First 5 Rows</button>
            <button type="submit" class="btn btn-primary">Validate &amp; Process Upload</button>
        </div>
    </form>
</div>

<div class="card" id="preview-section" style="display:none;">
    <h2>Preview (first 5 rows)</h2>
    <div id="preview-loading" class="text-muted" style="display:none;">Loading preview…</div>
    <div id="preview-content" class="preview-table-wrapper"></div>
</div>
@endsection

@push('scripts')
<script>
    window.bulkUploadMapping = {
        previewUrl: @json(route('bulk-uploads.mapping.preview', $bulkUpload)),
        csrfToken: @json(csrf_token()),
    };
</script>
<script src="{{ asset('assets/js/column-mapping.js') }}"></script>
@endpush
