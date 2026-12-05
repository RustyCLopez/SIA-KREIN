@extends('layouts.app')
@section('title','Add Customer')
@section('content')
<h2 class="page-title mb-3">Register Customer</h2>
<div class="panel form-panel"><form method="POST" action="{{ route('customers.store') }}">@csrf @include('customers.fields')<button class="btn btn-solar">Save Customer</button> <a class="btn btn-light" href="{{ route('customers.index') }}">Cancel</a></form></div>
@endsection
