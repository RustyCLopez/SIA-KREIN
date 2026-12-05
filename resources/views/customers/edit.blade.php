@extends('layouts.app')
@section('title','Edit Customer')
@push('styles')<link rel="stylesheet" href="{{ asset('css/operations-directory.css') }}">@endpush
@section('content')
<div class="directory-page"><header class="directory-heading"><div><div class="page-eyebrow">CUSTOMER RECORDS</div><h1 class="page-title">Edit Customer</h1><p>Keep this customer's contact and account information up to date.</p></div></header>
<section class="panel directory-form-panel"><div class="directory-form-heading"><span class="directory-kicker">CUSTOMER DETAILS</span><h2>Customer information</h2><p>Fields marked with * are required.</p></div><form method="POST" action="{{ route('customers.update',$customer) }}">@csrf @method('PUT') @include('customers.fields')<div class="directory-form-actions"><button class="btn btn-solar">Update Customer</button><a class="btn btn-light" href="{{ route('customers.index') }}">Cancel</a></div></form></section></div>
@endsection
