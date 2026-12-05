@extends('layouts.app')
@section('title','Inventory Item')
@push('styles')<link rel="stylesheet" href="{{ asset('css/operations-directory.css') }}">@endpush
@section('content')
<div class="directory-page"><header class="directory-heading"><div><div class="page-eyebrow">MATERIALS AND STOCK</div><h1 class="page-title">{{ $item->exists?'Edit':'Add' }} Inventory Item</h1><p>Keep material details and available stock accurate.</p></div></header>
<section class="panel directory-form-panel"><div class="directory-form-heading"><span class="directory-kicker">ITEM DETAILS</span><h2>Material information</h2><p>Enter the item details and its current stock levels.</p></div><form method="POST" action="{{ $item->exists?route('inventory.update',$item):route('inventory.store') }}">@csrf @if($item->exists)@method('PUT')@endif
<div class="row g-3">@foreach(['sku'=>'SKU','name'=>'Material name','category'=>'Category','unit'=>'Unit'] as $field=>$label)<div class="col-md-6"><label class="form-label" for="inventory-{{ $field }}">{{ $label }} *</label><input id="inventory-{{ $field }}" name="{{ $field }}" class="form-control" required value="{{ old($field,$item->$field) }}"></div>@endforeach
<div class="col-md-4"><label class="form-label" for="quantity_on_hand">Quantity on hand</label><input id="quantity_on_hand" type="number" min="0" name="quantity_on_hand" class="form-control" value="{{ old('quantity_on_hand',$item->quantity_on_hand??0) }}" required></div>
<div class="col-md-4"><label class="form-label" for="reorder_level">Reorder level</label><input id="reorder_level" type="number" min="0" name="reorder_level" class="form-control" value="{{ old('reorder_level',$item->reorder_level??0) }}" required></div>
<div class="col-md-4"><label class="form-label" for="unit_cost">Unit cost</label><input id="unit_cost" type="number" min="0" step=".01" name="unit_cost" class="form-control" value="{{ old('unit_cost',$item->unit_cost??0) }}" required></div></div><hr><div class="directory-form-actions"><button class="btn btn-solar">Save Item</button><a href="{{ route('inventory.index') }}" class="btn btn-light">Cancel</a></div></form></section></div>
@endsection
