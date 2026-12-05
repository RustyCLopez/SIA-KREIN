@extends('layouts.app')
@section('title','AI Assessments')
@push('styles')<link href="{{ asset('css/operations-assessment.css') }}" rel="stylesheet">@endpush
@section('content')
<div class="assessment-page">
    <header class="assessment-page-heading">
        <div>
            <div class="assessment-eyebrow">SOLAR PLANNING</div>
            <h1 class="page-title">AI Solar Assessments</h1>
            <p class="assessment-page-description">Preliminary sizing and savings estimates, all in one place.</p>
        </div>
        <a href="{{ route('assessments.create') }}" class="btn btn-solar assessment-primary-action"><span aria-hidden="true">+</span> New Assessment</a>
    </header>

    <section class="panel assessment-list-panel" aria-labelledby="assessment-list-title">
        <div class="assessment-list-heading">
            <div><span class="assessment-section-kicker">ASSESSMENT RECORDS</span><h2 id="assessment-list-title">Saved assessments</h2><p>Review customer requirements and preliminary recommendations.</p></div>
            <span class="assessment-record-count">{{ $assessments->total() }} {{ $assessments->total() === 1 ? 'record' : 'records' }}</span>
        </div>
        <div class="table-responsive"><table class="table align-middle assessment-table">
            <thead><tr><th>Customer</th><th>Request</th><th>Daily kWh</th><th>Suggested kW</th><th>Battery</th><th>Payback</th><th>Bill</th><th>Date</th></tr></thead>
            <tbody>@forelse($assessments as $a)
                <tr><td><strong class="assessment-customer-name">{{ $a->customer->full_name }}</strong></td><td>{{ $a->request_type }}</td><td>{{ $a->daily_kwh }}</td><td><span class="assessment-value-pill">{{ $a->recommended_kw }} kW</span></td><td>{{ $a->battery_kwh }} kWh</td><td>{{ $a->payback_years ?? '—' }} yrs</td><td>@if($a->bill_file_path)<a href="{{ route('assessments.bill',$a) }}" class="assessment-table-link">Download bill</a>@else<span class="text-muted">Not uploaded</span>@endif</td><td>{{ $a->created_at->format('M d, Y') }}</td></tr>
            @empty<tr><td colspan="8" class="assessment-empty"><span class="assessment-empty-icon" aria-hidden="true">✦</span><strong>No assessments saved yet</strong><span>Start an assessment to see customer estimates here.</span></td></tr>@endforelse</tbody>
        </table></div>
        <div class="assessment-pagination">{{ $assessments->links() }}</div>
    </section>
</div>
@endsection
