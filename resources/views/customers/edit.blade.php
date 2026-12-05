@extends('layouts.app')
@section('title','Edit Customer')
@section('content')
<h2 class="page-title mb-3">Edit Customer</h2>
<div class="panel form-panel"><form method="POST" action="{{ route('customers.update',$customer) }}">@csrf @method('PUT') @include('customers.fields')<button class="btn btn-solar">Update Customer</button> <a class="btn btn-light" href="{{ route('customers.index') }}">Cancel</a></form></div>
@endsection
