@extends('layouts.app')
@section('title','Maintenance')
@section('content')
<h2 class="page-title">Maintenance and Monitoring</h2><p class="text-muted">Create service records for installations that have reached Client Turnover.</p>
<div class="panel mb-4"><h5>Log maintenance service</h5><form method="POST" action="{{ route('maintenance.store') }}">@csrf<div class="row g-3">
<div class="col-md-6"><label class="form-label">Turned-over Job Order</label><select name="job_order_id" class="form-select" required><option value="">Choose job order</option>@foreach($jobs as $job)<option value="{{ $job->id }}">{{ $job->job_number }} — {{ $job->customer->full_name }}</option>@endforeach</select></div>
<div class="col-md-3"><label class="form-label">Service date</label><input type="date" name="service_date" class="form-control" required value="{{ date('Y-m-d') }}"></div>
<div class="col-md-3"><label class="form-label">Next service date</label><input type="date" name="next_service_date" class="form-control"></div>
<div class="col-md-6"><label class="form-label">Issue reported</label><textarea name="issue_reported" class="form-control"></textarea></div>
<div class="col-md-6"><label class="form-label">Action taken</label><textarea name="action_taken" class="form-control"></textarea></div>
<div class="col-md-6"><label class="form-label">Technician</label><input name="technician_name" class="form-control"></div><div class="col-md-6"><label class="form-label">Status</label><select name="status" class="form-select"><option>Scheduled</option><option>In Progress</option><option>Completed</option></select></div>
</div><button class="btn btn-solar mt-3">Save Maintenance Record</button></form></div>
<div class="panel table-responsive"><h5>Maintenance history</h5><table class="table"><thead><tr><th>Customer</th><th>Job Order</th><th>Service Date</th><th>Next Service</th><th>Status</th></tr></thead><tbody>@forelse($records as $r)<tr><td>{{ $r->customer->full_name }}</td><td>{{ $r->jobOrder->job_number }}</td><td>{{ $r->service_date->format('M d, Y') }}</td><td>{{ $r->next_service_date?->format('M d, Y') ?? '—' }}</td><td>{{ $r->status }}</td></tr>@empty<tr><td colspan="5" class="text-muted text-center">No maintenance records yet.</td></tr>@endforelse</tbody></table>{{ $records->links() }}</div>
@endsection
