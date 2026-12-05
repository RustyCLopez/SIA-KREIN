@extends('layouts.app')
@section('title','Add Customer')
@push('styles')<link rel="stylesheet" href="{{ asset('css/operations-directory.css') }}">@endpush
@section('content')
<div class="directory-page"><header class="directory-heading"><div><div class="page-eyebrow">CUSTOMER RECORDS</div><h1 class="page-title">Register Customer</h1><p>Add customer details to begin their solar journey.</p></div></header>
<section class="panel directory-form-panel"><div class="directory-form-heading"><span class="directory-kicker">CUSTOMER DETAILS</span><h2>Customer information</h2><p>Fields marked with * are required.</p></div><form method="POST" action="{{ route('customers.store') }}">@csrf @include('customers.fields')<div class="directory-form-actions"><button class="btn btn-solar">Save Customer</button><a class="btn btn-light" href="{{ route('customers.index') }}">Cancel</a></div></form></section></div>
@endsection
