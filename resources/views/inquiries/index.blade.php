@extends('layouts.app')
@section('title', 'Solar Inquiries')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/operations-overview.css') }}">
@endpush
@section('content')
<div class="inquiries-page">
    <header class="overview-heading">
        <div>
            <div class="page-eyebrow">CUSTOMER REQUESTS</div>
            <h1 class="page-title">Solar Inquiries</h1>
            <p>Review requests sent from the customer solar guide.</p>
        </div>
        <div class="inquiry-summary"><span class="inquiry-summary-dot" aria-hidden="true"></span><strong>{{ $newInquiryCount }} new</strong><span>awaiting review</span></div>
    </header>

    @forelse($inquiries as $inquiry)
    <article class="panel inquiry-card">
        <div class="inquiry-card-header">
            <div class="inquiry-person">
                <span class="inquiry-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($inquiry->full_name, 0, 1)) }}</span>
                <div><h2>{{ $inquiry->full_name }}</h2><p>Received {{ $inquiry->created_at->format('M d, Y · h:i A') }}</p></div>
            </div>
            <span class="{{ $inquiry->status === 'New' ? 'inquiry-status inquiry-status-new' : 'inquiry-status' }}">{{ $inquiry->status }}</span>
        </div>
        <div class="inquiry-contact">
            <div><span>Phone</span><strong>{{ $inquiry->phone }}</strong></div>
            <div><span>Email</span><strong>{{ $inquiry->email ?: 'Not provided' }}</strong></div>
            <div><span>Installation address</span><strong>{{ $inquiry->address }}</strong></div>
        </div>
        @if($inquiry->message)
        <div class="inquiry-message"><span>Customer message</span><p>{{ $inquiry->message }}</p></div>
        @endif
        <div class="inquiry-estimate-box">
            <div class="inquiry-estimate-heading"><div><span class="inquiry-kicker">SOLAR GUIDE RESULTS</span><h3>Customer's preliminary estimate</h3></div><span class="inquiry-estimate-tag">Estimate</span></div>
            <div class="inquiry-estimate-grid">
                <div><span>Preferred solar type</span><strong>{{ $inquiry->system_type ?: 'Not specified' }}</strong></div>
                <div><span>Provider</span><strong>{{ $inquiry->provider }}</strong></div>
                <div><span>Monthly bill</span><strong>₱{{ number_format($inquiry->monthly_bill, 2) }}/mo</strong></div>
                <div><span>Rate used</span><strong>₱{{ number_format($inquiry->provider_rate, 4) }}/kWh</strong></div>
                <div><span>Total use</span><strong>{{ number_format($inquiry->estimate['total_monthly_kwh'], 2) }} kWh/mo</strong></div>
                <div><span>Bill use</span><strong>{{ number_format($inquiry->estimate['bill_monthly_kwh'], 2) }} kWh/mo</strong></div>
                <div><span>Added appliances</span><strong>{{ number_format($inquiry->estimate['appliance_monthly_kwh'], 2) }} kWh/mo</strong></div>
                <div><span>Suggested system</span><strong>{{ number_format($inquiry->estimate['recommended_kw'], 2) }} kW</strong></div>
                <div><span>Grid-tie baseline cost (excludes battery)</span><strong>₱{{ number_format($inquiry->estimate['estimated_total_cost'], 2) }}</strong></div>
            </div>
            @if(count($inquiry->appliances))<div class="inquiry-appliances"><strong>Planned appliances:</strong> @foreach($inquiry->appliances as $appliance){{ $appliance['name'] }} ({{ $appliance['quantity'] }} × @if(isset($appliance['watts'])){{ $appliance['watts'] }} W × @endif{{ $appliance['hours_per_day'] }} h/day){{ $loop->last ? '' : ', ' }}@endforeach</div>@endif
            <p class="inquiry-disclaimer">Preliminary estimate only; a site assessment and quotation are still needed.</p>
        </div>
        @if($inquiry->status === 'New')
        <div class="inquiry-card-actions"><form method="POST" action="{{ route('inquiries.review', $inquiry) }}">@csrf @method('PATCH')<button class="btn btn-solar" type="submit">Mark as reviewed</button></form></div>
        @endif
    </article>
    @empty
    <div class="panel inquiry-empty"><span><x-solar-icon name="message" /></span><h2>No solar inquiries yet</h2><p>New inquiries from the customer guide will appear here.</p></div>
    @endforelse
    <div class="inquiry-pagination">{{ $inquiries->links() }}</div>
</div>
@endsection
