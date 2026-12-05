@extends('layouts.app')
@section('title', 'Job Orders')
@section('content')
<div class="job-page-heading">
    <div>
        <div class="page-eyebrow">INSTALLATION WORKFLOW</div>
        <h1 class="page-title">Installation Job Orders</h1>
        <p class="text-muted mb-0">Track approved projects and update each stage as work progresses.</p>
    </div>
    <div class="job-count"><span>JOB ORDERS</span><strong>{{ number_format($jobs->total()) }}</strong></div>
</div>

@forelse($jobs as $job)
    @php
        $currentStage = $job->stages->first(fn ($stage) => (int) $stage->stage_order === $job->current_stage_order);
        $nextStage = $job->stages->first(fn ($stage) => (int) $stage->stage_order === $job->current_stage_order + 1);
        $stageProgress = max(0, min(100, ($job->current_stage_order / 13) * 100));
    @endphp
    <article class="panel job-card mb-3">
        <div class="job-card-header">
            <div class="job-identity">
                <span class="job-icon"><x-solar-icon name="sun" /></span>
                <div>
                    <div class="job-number">{{ $job->job_number }}</div>
                    <h2 class="job-customer">{{ $job->customer->full_name }}</h2>
                    <p class="job-address">{{ $job->site_address }}</p>
                </div>
            </div>
            <div class="job-badges"><span class="job-system-size">{{ $job->system_kw }} kW</span><span class="job-status">{{ $job->status }}</span></div>
        </div>

        <div class="job-progress-section">
            <div class="job-progress-heading">
                <div><span class="job-section-label">CURRENT STAGE</span><div class="job-stage-name">{{ $currentStage?->stage_name ?? 'Stage '.$job->current_stage_order }}</div></div>
                <span class="job-stage-count">Stage <strong>{{ $job->current_stage_order }}</strong> of 13</span>
            </div>
            <div class="progress job-progress" role="progressbar" aria-label="Job order stage" aria-valuenow="{{ $job->current_stage_order }}" aria-valuemin="0" aria-valuemax="13" aria-valuetext="Stage {{ $job->current_stage_order }} of 13">
                <div class="progress-bar" style="width:{{ $stageProgress }}%"></div>
            </div>
            <div class="job-progress-caption"><span>Client approval</span><span>Maintenance &amp; monitoring</span></div>
        </div>

        <div class="job-actions-grid">
            <div class="job-action-block">
                <div class="job-action-heading"><span class="job-action-icon"><x-solar-icon name="arrow-up" /></span><div><h3>Update project stage</h3><p>Move to the next stage as work is completed.</p></div></div>
                <form method="POST" action="{{ route('job-orders.stage', $job) }}" class="job-stage-form">
                    @csrf @method('PATCH')
                    <label class="visually-hidden" for="stage-{{ $job->id }}">Stage for {{ $job->job_number }}</label>
                    <select id="stage-{{ $job->id }}" class="form-select" name="stage_order">
                        @foreach($job->stages as $stage)
                            <option value="{{ $stage->stage_order }}" @selected($job->current_stage_order == $stage->stage_order)>{{ $stage->stage_order }}. {{ $stage->stage_name }} — {{ $stage->status }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-solar job-update-button">Update Stage</button>
                </form>
                <p class="job-action-hint">@if($nextStage)Next: <strong>{{ $nextStage->stage_name }}</strong>. Select the next stage to continue.@else This job has reached the final stage. @endif</p>
            </div>

            <div class="job-materials-block">
                <div class="job-action-heading"><span class="job-action-icon job-material-icon"><x-solar-icon name="stock" /></span><div><h3>Materials</h3><p>Prepare materials for installation.</p></div></div>
                @if($job->materials_reserved_at)
                    <div class="job-material-message job-material-success"><span><x-solar-icon name="check" /></span><div><strong>Materials reserved</strong><small>{{ $job->materials_reserved_at->format('M d, Y') }}</small></div></div>
                @elseif($job->current_stage_order === 7)
                    <form method="POST" action="{{ route('job-orders.reserve', $job) }}">@csrf<button class="btn btn-outline-primary w-100">Reserve Materials</button></form>
                    <p class="job-action-hint">Reserve materials before continuing to installation scheduling.</p>
                @else
                    <div class="job-material-message"><span><x-solar-icon name="activity" /></span><div><strong>Not yet reserved</strong><small>Available at Material Preparation.</small></div></div>
                @endif
            </div>
        </div>
        <p class="job-card-footnote">Pre-job stages from Site Assessment through Client Approval are recorded before the job order is created. Continue through each stage in order.</p>
    </article>
@empty
    <div class="panel job-empty"><span class="job-icon"><x-solar-icon name="sun" /></span><h2>No job orders yet</h2><p>Approved customer quotations will appear here as installation projects.</p><a class="btn btn-outline-primary" href="{{ route('quotations.index') }}">View quotations</a></div>
@endforelse
<div class="directory-pagination">{{ $jobs->links() }}</div>
@endsection
