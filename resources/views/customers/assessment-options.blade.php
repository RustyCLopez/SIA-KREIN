@extends('layouts.app')
@section('title', 'Choose Assessment')
@push('styles')<link rel="stylesheet" href="{{ asset('css/operations-directory.css') }}">@endpush
@section('content')
<div class="directory-page">
    <header class="directory-heading"><div><div class="page-eyebrow">SOLAR ASSESSMENT</div><h1 class="page-title">Choose an Assessment</h1><p>Choose how you want to assess this customer's solar requirements.</p></div></header>
    <section class="panel directory-customer-summary"><div class="directory-summary-icon" aria-hidden="true">☀</div><div><span class="directory-kicker">CUSTOMER INFORMATION</span><h2>{{ $customer->full_name }}</h2><p>{{ $customer->phone }} <span aria-hidden="true">·</span> {{ $customer->address }}</p></div></section>
    <div class="row g-3 directory-choice-row">
        <div class="col-md-6"><section class="panel directory-choice h-100"><div class="directory-choice-top"><span class="directory-choice-icon" aria-hidden="true">01</span><span class="directory-choice-badge">No AI API required</span></div><h2>Regular Assessment</h2><p>Best when the customer has complete electricity information. HR/Admin manually enters the bill consumption and system details.</p><ul><li>Actual monthly kWh</li><li>Monthly electricity bill</li><li>Panel and system information</li><li>Automatic solar calculations</li></ul><a href="{{ route('customers.assessment-create', [$customer->id, 'regular']) }}" class="btn btn-solar w-100">Start Regular Assessment</a></section></div>
        <div class="col-md-6"><section class="panel directory-choice h-100"><div class="directory-choice-top"><span class="directory-choice-icon directory-choice-icon-gold" aria-hidden="true">02</span><span class="directory-choice-badge">Optional AI assistance</span></div><h2>AI-Assisted Assessment</h2><p>Best when information is incomplete or appliance specifications need assistance.</p><ul><li>Appliance information assistance</li><li>Missing specifications support</li><li>HR/Admin reviews suggested values</li><li>Same automatic solar calculations</li></ul><a href="{{ route('customers.assessment-create', [$customer->id, 'ai']) }}" class="btn btn-outline-primary w-100">Start AI-Assisted Assessment</a></section></div>
    </div>
    <a href="{{ route('customers.index') }}" class="btn btn-light mt-3">Back to Customers</a>
</div>
@endsection
