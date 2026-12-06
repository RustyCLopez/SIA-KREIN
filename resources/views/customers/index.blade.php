@extends('layouts.app')
@section('title','Customers')
@push('styles')<link rel="stylesheet" href="{{ asset('css/operations-directory.css') }}">@endpush
@section('content')
<div class="directory-page">
    <header class="directory-heading">
        <div><div class="page-eyebrow">CUSTOMER RECORDS</div><h1 class="page-title">Customers</h1><p>Manage customer details and start a solar assessment.</p></div>
        <a href="{{ route('customers.create') }}" class="btn btn-solar directory-primary">+ Add Customer</a>
    </header>
    <section class="panel directory-panel" aria-labelledby="customer-directory-title">
        <div class="directory-panel-heading"><div><span class="directory-kicker">YOUR CUSTOMERS</span><h2 id="customer-directory-title">Customer directory</h2><p>Find a customer by name or phone number.</p></div><span class="directory-count">{{ $customers->total() }} {{ $customers->total() === 1 ? 'customer' : 'customers' }}</span></div>
        <form class="directory-search" role="search"><label class="visually-hidden" for="customer-search">Search name or phone</label><input id="customer-search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search name or phone"><button class="btn btn-outline-primary">Search</button>@if(request('search'))<a class="btn btn-light" href="{{ route('customers.index') }}">Clear</a>@endif</form>
        <div class="table-responsive directory-table"><table class="table align-middle"><thead><tr><th>Customer</th><th>Contact</th><th>Electric Provider</th><th>Monthly Bill</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        @forelse($customers as $customer)<tr><td class="directory-name">{{ $customer->full_name }}</td><td>{{ $customer->phone }}<br><small class="text-muted">{{ $customer->email }}</small></td><td>{{ $customer->electric_provider ?? '—' }}</td><td>₱{{ number_format($customer->monthly_bill,2) }}</td><td><div class="customer-status-list">@if($customer->has_unreviewed_inquiry)<a class="customer-review-status customer-review-pending" href="{{ route('inquiries.index') }}" aria-label="Review inquiries for {{ $customer->full_name }}">Not Reviewed</a>@elseif($customer->has_inquiries)<span class="customer-review-status customer-review-complete">Reviewed</span>@endif<span class="badge badge-status">{{ $customer->status }}</span></div></td><td><div class="directory-actions"><a class="btn btn-sm btn-solar" href="{{ route('customers.assessment-options',$customer) }}">Assess</a><a class="btn btn-sm btn-outline-primary" href="{{ route('customers.edit',$customer) }}">Edit</a></div></td></tr>@empty<tr><td colspan="6" class="directory-empty">{{ request('search') ? 'No customers match your search.' : 'No customers registered yet.' }}</td></tr>@endforelse
        </tbody></table></div>
        <div class="directory-pagination">{{ $customers->links() }}</div>
    </section>
</div>
@endsection
