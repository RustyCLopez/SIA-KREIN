@extends('layouts.app')
@section('title','Inventory')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="page-title">Inventory</h2><p class="text-muted">Monitor solar panels, inverters, batteries and installation materials.</p></div><a class="btn btn-solar" href="{{ route('inventory.create') }}">＋ Add Item</a></div>
<div class="panel table-responsive"><table class="table align-middle"><thead><tr><th>SKU</th><th>Material</th><th>Category</th><th>Available</th><th>Reorder Level</th><th>Unit Cost</th><th></th></tr></thead><tbody>@forelse($items as $item)<tr><td>{{ $item->sku }}</td><td class="fw-semibold">{{ $item->name }}</td><td>{{ $item->category }}</td><td><span class="{{ $item->is_low_stock?'text-danger fw-bold':'' }}">{{ $item->quantity_on_hand }} {{ $item->unit }}</span></td><td>{{ $item->reorder_level }}</td><td>₱{{ number_format($item->unit_cost,2) }}</td><td><a href="{{ route('inventory.edit',$item) }}" class="btn btn-sm btn-outline-primary">Edit</a></td></tr>@empty<tr><td colspan="7" class="text-center text-muted">No inventory items.</td></tr>@endforelse</tbody></table>{{ $items->links() }}</div>
@endsection
