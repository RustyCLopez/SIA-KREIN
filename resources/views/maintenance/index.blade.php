@extends('layouts.app')
@section('title','Maintenance')
@section('content')
<div class="maintenance-heading">
    <div><div class="page-eyebrow">SERVICE AND SUPPORT</div>
    <h1 class="page-title">Maintenance and Monitoring</h1>
    <p class="text-muted mb-0">Keep track of service visits and send updates to customers.</p></div>
    <div class="maintenance-count"><span>SERVICE RECORDS</span><strong>{{ number_format($records->total()) }}</strong></div>
</div>

<div class="panel maintenance-form-panel mb-4">
    <div class="maintenance-panel-heading"><span class="maintenance-icon"><x-solar-icon name="tool" /></span><div><h2>Log maintenance service</h2><p>Record a new service visit for a customer.</p></div></div>
    <form method="POST" action="{{ route('maintenance.store') }}">
        @csrf
        <div class="row g-3">
            <div class="col-12"><div class="maintenance-section-label">CUSTOMER &amp; SCHEDULE</div></div>
            <div class="col-md-6"><label class="form-label" for="customer_id">Customer</label><select id="customer_id" name="customer_id" class="form-select"><option value="">Choose customer</option>@foreach($customers as $customer)<option value="{{ $customer->id }}" @selected(old('customer_id', request('customer_id')) == $customer->id)>{{ $customer->full_name }}</option>@endforeach</select><div class="form-text">Choose a customer or a turned-over job order.</div></div>
            <div class="col-md-6"><label class="form-label" for="job_order_id">Turned-over Job Order (optional)</label><select id="job_order_id" name="job_order_id" class="form-select"><option value="">No job order / choose job order</option>@foreach($jobs as $job)<option value="{{ $job->id }}" data-customer-id="{{ $job->customer_id }}" @selected(old('job_order_id') == $job->id)>{{ $job->job_number }} — {{ $job->customer->full_name }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label" for="service_date">Service date</label><input id="service_date" type="date" name="service_date" class="form-control" required value="{{ old('service_date', date('Y-m-d')) }}"></div>
            <div class="col-md-6"><label class="form-label" for="next_service_date">Next service date</label><input id="next_service_date" type="date" name="next_service_date" class="form-control" value="{{ old('next_service_date') }}"></div>
            <div class="col-12"><div class="maintenance-section-label maintenance-section-divider">SERVICE DETAILS</div></div>
            <div class="col-md-6"><label class="form-label" for="issue_reported">Issue reported</label><textarea id="issue_reported" name="issue_reported" class="form-control">{{ old('issue_reported') }}</textarea></div>
            <div class="col-md-6"><label class="form-label" for="action_taken">Action taken</label><textarea id="action_taken" name="action_taken" class="form-control">{{ old('action_taken') }}</textarea></div>
            <div class="col-md-6"><label class="form-label" for="technician_name">Technician</label><input id="technician_name" name="technician_name" class="form-control" value="{{ old('technician_name') }}"></div>
            <div class="col-md-6"><label class="form-label" for="status">Status</label><select id="status" name="status" class="form-select">@foreach(['Scheduled', 'In Progress', 'Completed'] as $status)<option value="{{ $status }}" @selected(old('status', 'Scheduled') === $status)>{{ $status }}</option>@endforeach</select></div>
        </div>
        <div class="maintenance-form-footer"><p>Save the record first, then review and send an SMS from the history below.</p><button class="btn btn-solar">Save Maintenance Record</button></div>
    </form>
</div>

<div class="panel maintenance-history">
    <div class="maintenance-panel-heading"><span class="maintenance-icon maintenance-icon-gold"><x-solar-icon name="message" /></span><div><h2>Maintenance history and SMS</h2><p>Review saved service visits and prepare customer updates.</p></div></div>
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Customer</th><th>Job Order</th><th>Service Date</th><th>Next Service</th><th>Status</th><th>Maintenance SMS</th></tr></thead><tbody>
        @forelse($records as $r)
        <tr><td>{{ $r->customer->full_name }}</td><td>{{ $r->jobOrder?->job_number ?? 'Direct maintenance' }}</td><td>{{ $r->service_date->format('M d, Y') }}</td><td>{{ $r->next_service_date?->format('M d, Y') ?? '—' }}</td><td><span class="status-pill">{{ $r->status }}</span></td><td><a class="btn btn-sm btn-outline-primary text-nowrap" href="{{ route('maintenance.sms', $r) }}" aria-label="Compose maintenance SMS for {{ $r->customer->full_name }}">Compose SMS</a></td></tr>
        @empty
        <tr><td colspan="6" class="empty-state">No maintenance records yet. Save a record to prepare an SMS update.</td></tr>
        @endforelse
    </tbody></table></div>
    <div class="directory-pagination">{{ $records->links() }}</div>
</div>
@endsection
@push('scripts')
<script>
const maintenanceCustomer = document.getElementById('customer_id');
const maintenanceJob = document.getElementById('job_order_id');
maintenanceJob.addEventListener('change', () => {
    const selected = maintenanceJob.selectedOptions[0];
    if (selected && selected.dataset.customerId) maintenanceCustomer.value = selected.dataset.customerId;
});
maintenanceCustomer.addEventListener('change', () => {
    const selected = maintenanceJob.selectedOptions[0];
    if (selected && selected.dataset.customerId && selected.dataset.customerId !== maintenanceCustomer.value) maintenanceJob.value = '';
});
</script>
@endpush
