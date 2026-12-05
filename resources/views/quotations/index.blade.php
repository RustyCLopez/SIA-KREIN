@extends('layouts.app')
@section('title','Quotations')
@push('styles')<link href="{{ asset('css/operations-assessment.css') }}" rel="stylesheet">@endpush
@section('content')
<div class="assessment-page quotation-page">
    <header class="assessment-page-heading">
        <div><div class="assessment-eyebrow">PROPOSALS &amp; APPROVALS</div><h1 class="page-title">Quotations and Proposals</h1><p class="assessment-page-description">Create a quotation from an assessment. Only an approved quotation generates a Job Order.</p></div>
    </header>

    <section class="panel quotation-ready-panel" aria-labelledby="ready-title">
        <div class="assessment-list-heading"><div><span class="assessment-section-kicker">NEXT STEP</span><h2 id="ready-title">Assessments ready for quotation</h2><p>Review the estimate and add any other costs before creating a proposal.</p></div></div>
        <div class="quotation-ready-list">
            @forelse($assessments as $a)
                <div class="quotation-ready-row">
                    <div class="quotation-customer"><span class="quotation-person-icon" aria-hidden="true">✦</span><div><strong>{{ $a->customer->full_name }}</strong><div class="quotation-meta">{{ $a->recommended_kw }} kW <span>·</span> {{ $a->system_type }} <span>·</span> @if($a->estimated_total_cost === null) cost estimate incomplete @else estimated ₱{{ number_format($a->estimated_total_cost,2) }} @endif</div></div></div>
                    <form method="POST" action="{{ route('quotations.store',$a) }}" class="quotation-create-form">@csrf
                        <div><label class="form-label" for="other-cost-{{ $a->id }}">Other cost (₱)</label><input id="other-cost-{{ $a->id }}" type="number" name="other_cost" class="form-control" value="0" min="0"></div><button class="btn btn-solar">Create Quotation</button>
                    </form>
                </div>
            @empty<div class="quotation-empty"><span class="assessment-empty-icon" aria-hidden="true">✓</span><strong>No assessments waiting for quotations</strong><span>Ready assessments will appear here when available.</span></div>@endforelse
        </div>
    </section>

    <section class="panel assessment-list-panel" aria-labelledby="quotations-title">
        <div class="assessment-list-heading"><div><span class="assessment-section-kicker">PROPOSAL HISTORY</span><h2 id="quotations-title">Quotation records</h2><p>Track decisions and their associated job orders.</p></div><span class="assessment-record-count">{{ $quotations->total() }} {{ $quotations->total() === 1 ? 'record' : 'records' }}</span></div>
        <div class="table-responsive"><table class="table align-middle assessment-table quotation-table"><thead><tr><th>Quotation</th><th>Customer</th><th>Total</th><th>Status</th><th>Decision</th></tr></thead><tbody>
        @forelse($quotations as $q)
            <tr><td><strong class="assessment-customer-name">{{ $q->quotation_number }}</strong></td><td>{{ $q->customer->full_name }}</td><td class="quotation-amount">₱{{ number_format($q->total_amount,2) }}</td><td><span @class(['quotation-status', 'quotation-status-approved' => $q->status === 'Approved', 'quotation-status-declined' => $q->status === 'Declined'])>{{ $q->status }}</span></td><td>
            @if($q->status==='Pending')<div class="quotation-decisions"><form method="POST" action="{{ route('quotations.decision',$q) }}">@csrf @method('PATCH')<input type="hidden" name="decision" value="Approved"><button class="btn btn-sm btn-success">Approve</button></form><form method="POST" action="{{ route('quotations.decision',$q) }}">@csrf @method('PATCH')<input type="hidden" name="decision" value="Declined"><button class="btn btn-sm btn-outline-danger">Decline</button></form></div>@elseif($q->jobOrder)<small>Job: {{ $q->jobOrder->job_number }}</small>@else—@endif
            </td></tr>
        @empty<tr><td colspan="5" class="assessment-empty"><span class="assessment-empty-icon" aria-hidden="true">✦</span><strong>No quotations yet</strong><span>Created quotations and client decisions will appear here.</span></td></tr>@endforelse
        </tbody></table></div><div class="assessment-pagination">{{ $quotations->links() }}</div>
    </section>
</div>
@endsection
