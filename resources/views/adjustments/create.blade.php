@extends('layouts.app')

@section('title', 'Upload Carrier Adjustments')

@section('content')
<h1>Carrier Adjustment Import</h1>
<p class="text-muted">Upload carrier billing file (.csv / .xlsx). Required columns: tracking_number, billed_weight_oz, billed_amount, original_amount, adjustment_reason, invoice_date.</p>

<div class="card">
    <form method="POST" action="{{ route('adjustments.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="form-group">
            <label for="file">Billing File</label>
            <input type="file" name="file" id="file" class="form-control" accept=".csv,.xlsx" required>
        </div>
        <button type="submit" class="btn btn-primary">Upload &amp; Process</button>
    </form>
</div>
@endsection
