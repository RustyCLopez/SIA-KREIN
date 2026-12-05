@extends('layouts.app')
@section('title','Customers')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="page-title">Customers</h2><p class="text-muted">Manage inquiries, customer details and electricity information.</p></div><a href="{{ route('customers.create') }}" class="btn btn-solar">＋ Add Customer</a></div>
<form class="row g-2 mb-3"><div class="col-md-4"><input name="search" value="{{ request('search') }}" class="form-control" placeholder="Search name or phone"></div><div class="col-auto"><button class="btn btn-outline-secondary">Search</button></div></form>
<div class="panel table-responsive"><table class="table align-middle"><thead><tr><th>Customer</th><th>Contact</th><th>Electric Provider</th><th>Monthly Bill</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($customers as $customer)<tr><td class="fw-semibold">{{ $customer->full_name }}</td><td>{{ $customer->phone }}<br><small class="text-muted">{{ $customer->email }}</small></td><td>{{ $customer->electric_provider ?? '—' }}</td><td>₱{{ number_format($customer->monthly_bill,2) }}</td><td><span class="badge badge-status">{{ $customer->status }}</span></td><td><a class="btn btn-sm btn-outline-primary" href="{{ route('customers.edit',$customer) }}">Edit</a></td></tr>@empty<tr><td colspan="6" class="text-center text-muted py-4">No customers registered.</td></tr>@endforelse
</tbody></table>{{ $customers->links() }}</div>
@endsection
