@extends('layouts.app')
@section('title','Dashboard')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/operations-overview.css') }}">
@endpush
@section('content')
<div class="overview-page">
    <header class="overview-heading">
        <div>
            <div class="page-eyebrow">OVERVIEW</div>
            <h1 class="page-title">Solar Operations Dashboard</h1>
            <p>Welcome back, {{ auth()->user()->name }}. Here's your business at a glance.</p>
        </div>
        <a href="{{ route('assessments.create') }}" class="btn btn-solar overview-primary-action"><span aria-hidden="true">+</span> New AI Assessment</a>
    </header>

    @if($newInquiryCount > 0)
    <div class="overview-inquiry-notice" role="status">
        <div class="overview-notice-icon"><x-solar-icon name="message" /></div>
        <div class="overview-notice-copy"><strong>{{ $newInquiryCount }} new solar {{ \Illuminate\Support\Str::plural('inquiry', $newInquiryCount) }}</strong><span>Waiting for your review</span></div>
        <a class="btn btn-sm btn-solar" href="{{ route('inquiries.index') }}">View inquiries <span aria-hidden="true">→</span></a>
    </div>
    @endif

    <div class="overview-section-heading"><div><h2>At a glance</h2><p>Your latest operations summary</p></div></div>
    <div class="overview-stats">
        <div class="overview-stat"><span class="overview-stat-icon"><x-solar-icon name="users" /></span><div class="stat-label">Total Customers</div><div class="stat-value">{{ number_format($customerCount) }}</div><div class="stat-foot">Registered customer records</div></div>
        <div class="overview-stat"><span class="overview-stat-icon"><x-solar-icon name="jobs" /></span><div class="stat-label">Job Orders</div><div class="stat-value">{{ number_format($jobCount) }}</div><div class="stat-foot">Approved installation projects</div></div>
        <div class="overview-stat"><span class="overview-stat-icon"><x-solar-icon name="activity" /></span><div class="stat-label">Active Projects</div><div class="stat-value">{{ number_format($activeJobs) }}</div><div class="stat-foot">Work currently in progress</div></div>
        <div class="overview-stat"><span class="overview-stat-icon"><x-solar-icon name="quotation" /></span><div class="stat-label">Pending Quotations</div><div class="stat-value">{{ number_format($pendingQuotes) }}</div><div class="stat-foot">Awaiting customer decision</div></div>
        <div class="overview-stat overview-stat-attention"><span class="overview-stat-icon"><x-solar-icon name="stock" /></span><div class="stat-label">Low Stock Items</div><div class="stat-value">{{ number_format($lowStock) }}</div><div class="stat-foot">At or below reorder level</div></div>
    </div>

    <div class="overview-grid">
        <section class="panel overview-panel">
            <div class="panel-header"><div><h2>Recent Job Orders</h2><p>Latest approved installation projects</p></div><a href="{{ route('job-orders.index') }}" class="overview-panel-link">View all <span aria-hidden="true">→</span></a></div>
            <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Job Number</th><th>Customer</th><th>System Size</th><th>Progress</th><th>Status</th></tr></thead><tbody>
            @forelse($recentJobs as $job)
                <tr><td class="fw-semibold">{{ $job->job_number }}</td><td>{{ $job->customer->full_name }}</td><td>{{ number_format($job->system_kw,2) }} kW</td><td><div class="mini-progress"><span style="width:{{ min(100,($job->current_stage_order/13)*100) }}%"></span></div><small class="text-muted">{{ $job->current_stage_order }}/13 stages</small></td><td><span class="status-pill">{{ $job->status }}</span></td></tr>
            @empty
                <tr><td colspan="5" class="empty-state overview-empty">No Job Orders yet. A Job Order is created only after a customer approves a quotation.</td></tr>
            @endforelse
            </tbody></table></div>
        </section>
        <section class="panel overview-panel">
            <div class="panel-header"><div><h2>Inventory Alerts</h2><p>Items that need attention</p></div><a href="{{ route('inventory.index') }}" class="overview-panel-link">Inventory <span aria-hidden="true">→</span></a></div>
            @forelse($lowItems as $item)
                <div class="inventory-alert"><div><strong>{{ $item->name }}</strong><small>{{ $item->sku }}</small></div><span>{{ $item->quantity_on_hand }} {{ $item->unit }}</span></div>
            @empty
                <div class="empty-state overview-empty">No low-stock alerts. Inventory levels look good.</div>
            @endforelse
        </section>
    </div>
    <section class="panel overview-workflow">
        <div class="panel-header"><div><h2>Customer-to-Installation Workflow</h2><p>Inquiry does not automatically create an installation Job Order.</p></div></div>
        <div class="workflow-strip">
            @foreach([
                ['Customer Inquiry', 'Record customer details'],
                ['AI Assessment', 'Review energy needs'],
                ['Quotation', 'Prepare the proposal'],
                ['Client Approval', 'Confirm acceptance'],
                ['Job Order', 'Plan the project'],
                ['Installation', 'Install and test'],
            ] as $i => [$step, $description])
                <div class="workflow-step"><span class="workflow-number">{{ $i+1 }}</span><span class="workflow-copy"><strong>{{ $step }}</strong><small>{{ $description }}</small></span></div>
                @if(!$loop->last)<span class="workflow-arrow" aria-hidden="true">→</span>@endif
            @endforeach
        </div>
    </section>
</div>
@endsection
