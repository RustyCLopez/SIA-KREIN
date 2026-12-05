@extends('layouts.app')
@section('title', 'Maintenance SMS')
@section('content')
<div class="maintenance-heading"><div><div class="page-eyebrow">MAINTENANCE / CUSTOMER UPDATE</div><h1 class="page-title">Compose maintenance SMS</h1><p class="text-muted mb-0">Review the recipient and message before sending.</p></div></div>
<div class="panel maintenance-sms-panel">
    <div class="maintenance-panel-heading"><span class="maintenance-icon maintenance-icon-gold"><x-solar-icon name="message" /></span><div><h2>Message details</h2><p>Send an update about this maintenance visit.</p></div></div>
    <div class="maintenance-recipient-grid">
        <div><span>Customer</span><strong>{{ $record->customer->full_name }}</strong></div>
        <div><span>Phone</span><strong>{{ $record->customer->phone }}</strong></div>
        <div><span>Job order</span><strong>{{ $record->jobOrder?->job_number ?? 'Direct maintenance' }}</strong></div>
        <div><span>Service date</span><strong>{{ $record->service_date->format('M d, Y') }}</strong></div>
    </div>
    <form method="POST" action="{{ route('maintenance.sms.send', $record) }}" id="maintenanceSmsForm">
        @csrf
        <label class="form-label" for="message">Message</label>
        <textarea class="form-control" id="message" name="message" rows="5" maxlength="480" required>{{ old('message', 'Hello '.$record->customer->full_name.', your solar maintenance service is dated '.$record->service_date->format('M d, Y').'. Status: '.$record->status.'.'.($record->next_service_date ? ' Next service: '.$record->next_service_date->format('M d, Y').'.' : '').' - SolarManage') }}</textarea>
        <div class="form-text">The message will be sent to the customer's saved Philippine mobile number. Longer messages may use multiple SMS credits.</div>
        <div class="maintenance-sms-actions"><button class="btn btn-solar" type="submit">Send SMS</button><a class="btn btn-light" href="{{ route('maintenance.index') }}">Cancel</a></div>
    </form>
</div>
@endsection
@push('scripts')
<script>document.getElementById('maintenanceSmsForm').addEventListener('submit', function () { const button = this.querySelector('button[type="submit"]'); button.disabled = true; button.textContent = 'Sending...'; });</script>
@endpush
