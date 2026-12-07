@extends('guide.layout')
@section('title', 'Your solar estimate')
@section('content')
<div class="hero"><div class="eyebrow">Your preliminary estimate</div><h1>Here's your solar starting point.</h1><p>Based on your {{ $data['provider'] }} bill of ₱{{ number_format($data['monthly_bill'], 2) }} using ₱{{ number_format($rate, 4) }}/kWh, plus the new appliances you selected. This rate is an estimate and should be checked against your bill.</p></div>
<section class="card"><h2>Your estimated energy use</h2><p>Bill consumption and planned appliances are shown separately.</p><div class="metrics">
    <div class="metric"><span>From bill</span><strong>{{ number_format($estimate['bill_monthly_kwh'], 2) }} kWh/mo</strong></div>
    <div class="metric"><span>Added appliances</span><strong>{{ number_format($estimate['appliance_monthly_kwh'], 2) }} kWh/mo</strong></div>
    <div class="metric total"><span>Estimated total</span><strong>{{ number_format($estimate['total_monthly_kwh'], 2) }} kWh/mo</strong></div>
</div><p class="hint">Assumes the bill covers about 30 days and uses 30 days per month for the estimate. New appliances add {{ number_format($estimate['appliance_daily_kwh'], 2) }} kWh per day.</p>
@if(!empty($data['custom_appliances']))
    <div class="custom-summary"><strong>Other appliances included</strong><ul>
        @foreach($data['custom_appliances'] as $appliance)
            <li>{{ $appliance['name'] }} &middot; {{ $appliance['watts'] }} W &middot; {{ $appliance['hours'] }} hours/day</li>
        @endforeach
    </ul></div>
@endif
</section>
<section class="card"><h2>Your estimated solar system</h2><p>Your preferred system: <strong>{{ $data['system_type'] ?? 'Not sure yet' }}</strong>. The figures below are an illustrative grid-tie starting point based on 550 W panels and sample installation pricing; your final design may differ.</p><div class="metrics">
    <div class="metric"><span>Grid-tie baseline capacity</span><strong>{{ number_format($estimate['recommended_kw'], 2) }} kW</strong></div>
    <div class="metric"><span>Approximate panels</span><strong>{{ $estimate['panel_count'] }} panels</strong></div>
    <div class="metric total"><span>Sample grid-tie cost</span><strong>₱{{ number_format($estimate['estimated_total_cost'], 2) }}</strong></div>
</div><p class="notice">This grid-tie baseline uses ₱{{ number_format(config('customer_guide.installation_cost_per_kw')) }}/kW, 4.2 peak sun hours per day and an 80% system factor. It excludes batteries and backup equipment, and is not a hybrid or off-grid price. The calculation is capped at 30 kW. A site assessment is needed to determine the suitable system, backup capability and final quotation.</p></section>
<div class="actions"><a class="button" href="#inquiry">Inquire about solar →</a><a href="{{ route('guide') }}?{{ http_build_query(request()->query()) }}">← Adjust inputs</a><a href="{{ route('guide') }}">Start again</a></div>
<section class="card inquiry-card" id="inquiry">
    <div class="eyebrow inquiry-eyebrow">INTERESTED IN SOLAR?</div>
    <h2>Send an inquiry to our team</h2>
    <p>Leave your contact details and we will receive your inquiry with this estimate. Our team can contact you to discuss the next steps.</p>
    @if($errors->any())<div class="errors" role="alert"><strong>Please check your inquiry details.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ route('guide.inquiry') }}">
        @csrf
        <input type="hidden" name="provider" value="{{ $data['provider'] }}">
        <input type="hidden" name="monthly_bill" value="{{ $data['monthly_bill'] }}">
        <input type="hidden" name="provider_rate" value="{{ $rate }}">
        <input type="hidden" name="system_type" value="{{ $data['system_type'] ?? 'Not sure yet' }}">
        @foreach($data['appliances'] ?? [] as $key => $appliance)
            <input type="hidden" name="appliances[{{ $key }}][quantity]" value="{{ $appliance['quantity'] ?? 0 }}">
            <input type="hidden" name="appliances[{{ $key }}][hours]" value="{{ $appliance['hours'] ?? 0 }}">
        @endforeach
        @foreach($data['custom_appliances'] ?? [] as $index => $appliance)
            <input type="hidden" name="custom_appliances[{{ $index }}][name]" value="{{ $appliance['name'] }}">
            <input type="hidden" name="custom_appliances[{{ $index }}][watts]" value="{{ $appliance['watts'] }}">
            <input type="hidden" name="custom_appliances[{{ $index }}][hours]" value="{{ $appliance['hours'] }}">
        @endforeach
        <div class="grid inquiry-grid">
            <div><label for="full_name">Full name *</label><input id="full_name" name="full_name" value="{{ old('full_name') }}" maxlength="150" autocomplete="name" required></div>
            <div><label for="phone">Phone number *</label><input id="phone" name="phone" value="{{ old('phone') }}" minlength="7" maxlength="30" autocomplete="tel" required></div>
            <div><label for="email">Email address (optional)</label><input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="150" autocomplete="email"></div>
            <div><label for="address">Installation address *</label><input id="address" name="address" value="{{ old('address') }}" maxlength="500" autocomplete="street-address" required></div>
        </div>
        <div class="inquiry-message"><label for="message">Message (optional)</label><textarea id="message" name="message" rows="3" maxlength="2000" placeholder="Tell us anything else about your solar needs.">{{ old('message') }}</textarea></div>
        <p class="hint">By sending this inquiry, you agree that our team may use these details to contact you about your solar inquiry.</p>
        <button class="button inquiry-submit" type="submit">Send solar inquiry →</button>
    </form>
</section>
@endsection
