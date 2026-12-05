@extends('layouts.app')
@section('title','Job Orders')
@section('content')
<h2 class="page-title">Installation Job Orders</h2><p class="text-muted">Job Orders are created only after client approval. Update each stage as work progresses.</p>
@forelse($jobs as $job)<div class="panel mb-3"><div class="d-flex flex-wrap justify-content-between"><div><h5>{{ $job->job_number }} · {{ $job->customer->full_name }}</h5><p class="text-muted mb-2">{{ $job->site_address }} · {{ $job->system_kw }} kW</p></div><span class="badge bg-primary-subtle text-primary align-self-start">{{ $job->status }}</span></div>
<div class="progress mb-3" style="height:9px"><div class="progress-bar bg-warning" style="width:{{ ($job->current_stage_order/13)*100 }}%"></div></div>
<div class="row g-2"><div class="col-md-8"><form method="POST" action="{{ route('job-orders.stage',$job) }}" class="d-flex gap-2">@csrf @method('PATCH')<select class="form-select" name="stage_order">@foreach($job->stages as $stage)<option value="{{ $stage->stage_order }}" @selected($job->current_stage_order==$stage->stage_order)>{{ $stage->stage_order }}. {{ $stage->stage_name }} — {{ $stage->status }}</option>@endforeach</select><button class="btn btn-outline-primary">Update Stage</button></form></div><div class="col-md-4">@if($job->materials_reserved_at)
<span class="text-success small">✓ Materials reserved {{ $job->materials_reserved_at->format('M d, Y') }}</span>
@elseif($job->current_stage_order===7)
<form method="POST" action="{{ route('job-orders.reserve',$job) }}">@csrf<button class="btn btn-solar w-100">Reserve Materials</button></form>
@else
<span class="text-muted small">Material reservation becomes available at Material Preparation.</span>
@endif</div></div>
<div class="small text-muted mt-3">Pre-job stages (Site Assessment through Client Approval) are recorded as completed before this Job Order is generated. Continue with Permits and Requirements, Material Preparation, Scheduling, Installation, Testing, Inspection, Turnover and Maintenance.</div>
</div>@empty<div class="panel text-center text-muted">No Job Orders yet. Approve a customer quotation to create one.</div>@endforelse
{{ $jobs->links() }}
@endsection
