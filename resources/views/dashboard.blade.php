@extends('layouts.app')
@section('title','Dashboard')
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div><div class="page-eyebrow">OVERVIEW</div><h1 class="page-title">Solar Operations Dashboard</h1><p class="text-muted mb-0">Welcome back, {{ auth()->user()->name }}. Here's your business at a glance.</p></div>
    <a href="{{ route('assessments.create') }}" class="btn btn-solar">＋ New AI Assessment</a>
</div>
<div class="row g-3 mb-4">
    <div class="col-6 col-xl"><div class="stat-card"><div class="stat-label">Total Customers</div><div class="stat-value">{{ number_format($customerCount) }}</div><div class="stat-foot">Registered customer records</div></div></div>
    <div class="col-6 col-xl"><div class="stat-card"><div class="stat-label">Job Orders</div><div class="stat-value">{{ number_format($jobCount) }}</div><div class="stat-foot">Approved installation projects</div></div></div>
    <div class="col-6 col-xl"><div class="stat-card"><div class="stat-label">Active Projects</div><div class="stat-value">{{ number_format($activeJobs) }}</div><div class="stat-foot">Work currently in progress</div></div></div>
    <div class="col-6 col-xl"><div class="stat-card"><div class="stat-label">Pending Quotations</div><div class="stat-value">{{ number_format($pendingQuotes) }}</div><div class="stat-foot">Awaiting customer decision</div></div></div>
    <div class="col-6 col-xl"><div class="stat-card stat-card-alert"><div class="stat-label">Low Stock Items</div><div class="stat-value">{{ number_format($lowStock) }}</div><div class="stat-foot">At or below reorder level</div></div></div>
</div>
<div class="row g-4">
    <div class="col-xl-8">
        <div class="panel h-100">
            <div class="panel-header"><div><h5>Recent Job Orders</h5><p>Latest approved installation projects</p></div><a href="{{ route('job-orders.index') }}" class="small auth-link">View all</a></div>
            <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Job Number</th><th>Customer</th><th>System Size</th><th>Progress</th><th>Status</th></tr></thead><tbody>
            @forelse($recentJobs as $job)
                <tr><td class="fw-semibold">{{ $job->job_number }}</td><td>{{ $job->customer->full_name }}</td><td>{{ number_format($job->system_kw,2) }} kW</td><td><div class="mini-progress"><span style="width:{{ min(100,($job->current_stage_order/13)*100) }}%"></span></div><small class="text-muted">{{ $job->current_stage_order }}/13 stages</small></td><td><span class="status-pill">{{ $job->status }}</span></td></tr>
            @empty
                <tr><td colspan="5" class="empty-state">No Job Orders yet. A Job Order is created only after a customer approves a quotation.</td></tr>
            @endforelse
            </tbody></table></div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="panel h-100">
            <div class="panel-header"><div><h5>Inventory Alerts</h5><p>Items that need attention</p></div><a href="{{ route('inventory.index') }}" class="small auth-link">Inventory</a></div>
            @forelse($lowItems as $item)
                <div class="inventory-alert"><div><strong>{{ $item->name }}</strong><small>{{ $item->sku }}</small></div><span>{{ $item->quantity_on_hand }} {{ $item->unit }}</span></div>
            @empty
                <div class="empty-state">No low-stock alerts. Inventory levels look good.</div>
            @endforelse
        </div>
    </div>
</div>
<div class="panel mt-4">
    <div class="panel-header"><div><h5>Customer-to-Installation Workflow</h5><p>Inquiry does not automatically create an installation Job Order.</p></div></div>
    <div class="workflow-strip">
        @foreach(['Customer Inquiry','AI Assessment','Quotation','Client Approval','Job Order','Installation'] as $i=>$step)
            <div class="workflow-step"><span class="workflow-number">{{ $i+1 }}</span><span>{{ $step }}</span></div>
            @if(!$loop->last)<span class="workflow-arrow">→</span>@endif
        @endforeach
    </div>
</div>
@endsection
