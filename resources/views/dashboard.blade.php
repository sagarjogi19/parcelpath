@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<h1>Dashboard</h1>
<p class="text-muted">Welcome, {{ auth()->user()->name }} — {{ auth()->user()->merchant->name }}</p>

<div class="stats-grid" style="margin:1.5rem 0;">
    <div class="stat-box">
        <div class="value">{{ $stats['total_uploads'] }}</div>
        <div class="label">Total Uploads</div>
    </div>
    <div class="stat-box">
        <div class="value">{{ $stats['validated_uploads'] }}</div>
        <div class="label">Validated</div>
    </div>
    <div class="stat-box">
        <div class="value">{{ $stats['processing_uploads'] }}</div>
        <div class="label">Processing</div>
    </div>
</div>

<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;">
        <h2>Recent Bulk Uploads</h2>
        <a href="{{ route('bulk-uploads.create') }}" class="btn btn-primary">New Bulk Upload</a>
    </div>

    @if ($recentUploads->isEmpty())
        <p class="text-muted">No uploads yet. Start with a bulk shipment file.</p>
    @else
        <table class="data-table">
            <thead>
                <tr>
                    <th>File</th>
                    <th>Status</th>
                    <th>Rows</th>
                    <th>Valid / Invalid</th>
                    <th>Domestic / Intl</th>
                    <th>Uploaded</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($recentUploads as $upload)
                <tr>
                    <td>{{ $upload->original_filename }}</td>
                    <td><span class="badge badge-{{ $upload->status->value }}">{{ ucfirst($upload->status->value) }}</span></td>
                    <td>{{ $upload->total_rows }}</td>
                    <td>{{ $upload->valid_rows }} / {{ $upload->invalid_rows }}</td>
                    <td>{{ $upload->domestic_count }} / {{ $upload->international_count }}</td>
                    <td>{{ $upload->created_at->diffForHumans() }}</td>
                    <td>
                        @if (in_array($upload->status->value, ['validated', 'rating', 'rated', 'purchasing', 'completed']))
                            <a href="{{ route('bulk-uploads.review', $upload) }}">Review</a>
                        @else
                            <a href="{{ route('bulk-uploads.show', $upload) }}">View</a>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</div>
@endsection
