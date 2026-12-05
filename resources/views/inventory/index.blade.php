@extends('layouts.app')
@section('title','Inventory')
@push('styles')<link rel="stylesheet" href="{{ asset('css/operations-directory.css') }}">@endpush
@section('content')
<div class="directory-page">
    <header class="directory-heading"><div><div class="page-eyebrow">MATERIALS AND STOCK</div><h1 class="page-title">Inventory</h1><p>Monitor solar panels, inverters, batteries and installation materials.</p></div><a class="btn btn-solar directory-primary" href="{{ route('inventory.create') }}">+ Add Item</a></header>
    <section class="panel directory-panel" aria-labelledby="inventory-title">
        <div class="directory-panel-heading"><div><span class="directory-kicker">STOCK OVERVIEW</span><h2 id="inventory-title">Inventory items</h2><p>Review available quantities, reorder levels and unit costs.</p></div><span class="directory-count">{{ $items->total() }} {{ $items->total() === 1 ? 'item' : 'items' }}</span></div>
        <div class="table-responsive directory-table"><table class="table align-middle"><thead><tr><th>SKU</th><th>Material</th><th>Category</th><th>Available</th><th>Reorder Level</th><th>Unit Cost</th><th>Actions</th></tr></thead><tbody>@forelse($items as $item)<tr><td><span class="directory-code">{{ $item->sku }}</span></td><td class="directory-name">{{ $item->name }}</td><td>{{ $item->category }}</td><td><span class="{{ $item->is_low_stock ? 'directory-low-stock' : 'directory-stock' }}">{{ $item->quantity_on_hand }} {{ $item->unit }}</span>@if($item->is_low_stock)<small class="directory-stock-note">Low stock</small>@endif</td><td>{{ $item->reorder_level }}</td><td>₱{{ number_format($item->unit_cost,2) }}</td><td><a href="{{ route('inventory.edit',$item) }}" class="btn btn-sm btn-outline-primary">Edit</a></td></tr>@empty<tr><td colspan="7" class="directory-empty">No inventory items.</td></tr>@endforelse</tbody></table></div>
        <div class="directory-pagination">{{ $items->links() }}</div>
    </section>
</div>
@endsection
