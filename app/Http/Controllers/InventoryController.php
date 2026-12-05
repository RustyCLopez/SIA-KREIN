<?php
namespace App\Http\Controllers;
use App\Models\InventoryItem;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
class InventoryController extends Controller {
 public function index(): View { $items=InventoryItem::orderBy('name')->paginate(15); return view('inventory.index',compact('items')); }
 public function create(): View { return view('inventory.form',['item'=>new InventoryItem]); }
 public function store(Request $request): RedirectResponse { $data=$request->validate(['sku'=>'required|string|max:50|unique:inventory_items,sku','name'=>'required|string|max:150','category'=>'nullable|string|max:100','unit'=>'required|string|max:30','quantity_on_hand'=>'required|integer|min:0','reorder_level'=>'required|integer|min:0','unit_cost'=>'required|numeric|min:0']); InventoryItem::create($data); return redirect()->route('inventory.index')->with('success','Inventory item added.'); }
 public function edit(InventoryItem $inventory): View { return view('inventory.form',['item'=>$inventory]); }
 public function update(Request $request,InventoryItem $inventory): RedirectResponse { $data=$request->validate(['sku'=>'required|string|max:50|unique:inventory_items,sku,'.$inventory->id,'name'=>'required|string|max:150','category'=>'nullable|string|max:100','unit'=>'required|string|max:30','quantity_on_hand'=>'required|integer|min:0','reorder_level'=>'required|integer|min:0','unit_cost'=>'required|numeric|min:0']); $inventory->update($data); return redirect()->route('inventory.index')->with('success','Inventory updated.'); }
 public function destroy(InventoryItem $inventory): RedirectResponse { if($inventory->reservations()->exists()) return back()->with('error','This item has reservation history and cannot be deleted.'); $inventory->delete(); return back()->with('success','Inventory item deleted.'); }
}
