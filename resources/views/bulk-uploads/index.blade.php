@extends('layouts.app')

@section('title', 'Bulk Uploads')

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;">
    <h1>Bulk Uploads</h1>
    <a href="{{ route('bulk-uploads.create') }}" class="btn btn-primary">New Upload</a>
</div>

<div class="card">
    <table class="data-table">
        <thead>
            <tr>
                <th>File</th>
                <th>Status</th>
                <th>Rows</th>
                <th>Valid / Invalid</th>
                <th>Domestic / Intl</th>
                <th>Created</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($uploads as $upload)
            <tr>
                <td>{{ $upload->original_filename }}</td>
                <td><span class="badge badge-{{ $upload->status->value }}">{{ ucfirst($upload->status->value) }}</span></td>
                <td>{{ $upload->total_rows }}</td>
                <td>{{ $upload->valid_rows }} / {{ $upload->invalid_rows }}</td>
                <td>{{ $upload->domestic_count }} / {{ $upload->international_count }}</td>
                <td>{{ $upload->created_at->format('M j, Y g:i A') }}</td>
                <td>
                    @if ($upload->status->value === 'pending' && empty($upload->mapping_json))
                        <a href="{{ route('bulk-uploads.mapping', $upload) }}">Map</a>
                    @elseif (in_array($upload->status->value, ['validated', 'rating', 'rated', 'purchasing', 'completed']))
                        <a href="{{ route('bulk-uploads.review', $upload) }}">Review</a>
                    @else
                        <a href="{{ route('bulk-uploads.show', $upload) }}">View</a>
                    @endif
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="text-muted">No uploads found.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    {{ $uploads->links() }}
</div>
@endsection
