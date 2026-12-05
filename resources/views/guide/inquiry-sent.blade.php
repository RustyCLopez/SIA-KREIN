@extends('guide.layout')
@section('title', 'Inquiry sent')
@section('content')
<div class="hero"><div class="eyebrow">Inquiry received</div><h1>Thank you for your interest in solar.</h1><p>Your inquiry has been sent to our team. They can review your estimate and contact you using the details you provided.</p></div>
<div class="actions"><a class="button" href="{{ route('guide') }}">Back to solar guide →</a></div>
@endsection
