
@extends('layouts.app')

@section('title', 'Choose Assessment')

@section('content')
<div class="mb-4">
    <h2 class="page-title">Customer Registered Successfully!</h2>
    <p class="text-muted">
        Choose how you want to assess this customer's solar requirements.
    </p>
</div>

<div class="panel mb-4">
    <h5>Customer Information</h5>
    <h4>{{ $customer->full_name }}</h4>
    <p class="text-muted mb-0">{{ $customer->phone }}</p>
    <p class="text-muted">{{ $customer->address }}</p>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="panel h-100">
            <h4>Regular Assessment</h4>
            <span class="badge bg-success mb-3">No AI API required</span>
            <p>
                Best when the customer has complete electricity information.
                HR/Admin manually enters the bill consumption and system details.
            </p>
            <ul>
                <li>Actual monthly kWh</li>
                <li>Monthly electricity bill</li>
                <li>Panel and system information</li>
                <li>Automatic solar calculations</li>
            </ul>

            <a href="{{ route('customers.assessment-create', [$customer->id, 'regular']) }}"
               class="btn btn-solar w-100">
                Start Regular Assessment
            </a>
        </div>
    </div>

    <div class="col-md-6">
        <div class="panel h-100">
            <h4>AI-Assisted Assessment</h4>
            <span class="badge bg-info mb-3">Optional AI assistance</span>
            <p>
                Best when information is incomplete or appliance specifications
                need assistance.
            </p>
            <ul>
                <li>Appliance information assistance</li>
                <li>Missing specifications support</li>
                <li>HR/Admin reviews suggested values</li>
                <li>Same automatic solar calculations</li>
            </ul>

            <a href="{{ route('customers.assessment-create', [$customer->id, 'ai']) }}"
               class="btn btn-outline-primary w-100">
                Start AI-Assisted Assessment
            </a>
        </div>
    </div>
</div>

<a href="{{ route('customers.index') }}" class="btn btn-light mt-3">
    Back to Customers
</a>
@endsection
