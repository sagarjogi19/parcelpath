@extends('layouts.app')

@section('title', 'Adjustment Uploads')

@section('content')
<div style="display:flex;justify-content:space-between;align-items:center;">
    <h1>Carrier Adjustments</h1>
    <a href="{{ route('adjustments.create') }}" class="btn btn-primary">Upload Billing File</a>
</div>

<div class="card">
    <table class="data-table">
        <thead>
            <tr>
                <th>File</th>
                <th>Status</th>
                <th>Total</th>
                <th>Matched</th>
                <th>Unmatched</th>
                <th>Applied</th>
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
                <td>{{ $upload->matched_rows }}</td>
                <td>{{ $upload->unmatched_rows }}</td>
                <td>{{ $upload->applied_rows }}</td>
                <td>{{ $upload->created_at->format('M j, Y') }}</td>
                <td><a href="{{ route('adjustments.review', $upload) }}">Review</a></td>
            </tr>
            @empty
            <tr><td colspan="8" class="text-muted">No adjustment uploads yet.</td></tr>
            @endforelse
        </tbody>
    </table>
    {{ $uploads->links() }}
</div>
@endsection
