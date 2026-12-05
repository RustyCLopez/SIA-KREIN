@extends('layouts.app')
@section('title','Inventory Item')
@section('content')
<h2 class="page-title mb-3">{{ $item->exists?'Edit':'Add' }} Inventory Item</h2><div class="panel form-panel"><form method="POST" action="{{ $item->exists?route('inventory.update',$item):route('inventory.store') }}">@csrf @if($item->exists)@method('PUT')@endif
<div class="row g-3">@foreach(['sku'=>'SKU','name'=>'Material name','category'=>'Category','unit'=>'Unit'] as $field=>$label)<div class="col-md-6"><label class="form-label">{{ $label }} *</label><input name="{{ $field }}" class="form-control" required value="{{ old($field,$item->$field) }}"></div>@endforeach
<div class="col-md-4"><label class="form-label">Quantity on hand</label><input type="number" min="0" name="quantity_on_hand" class="form-control" value="{{ old('quantity_on_hand',$item->quantity_on_hand??0) }}" required></div>
<div class="col-md-4"><label class="form-label">Reorder level</label><input type="number" min="0" name="reorder_level" class="form-control" value="{{ old('reorder_level',$item->reorder_level??0) }}" required></div>
<div class="col-md-4"><label class="form-label">Unit cost</label><input type="number" min="0" step=".01" name="unit_cost" class="form-control" value="{{ old('unit_cost',$item->unit_cost??0) }}" required></div></div><hr><button class="btn btn-solar">Save Item</button> <a href="{{ route('inventory.index') }}" class="btn btn-light">Cancel</a></form></div>
@endsection
