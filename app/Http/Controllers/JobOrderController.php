<?php
namespace App\Http\Controllers;
use App\Models\{JobOrder,InventoryItem};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
class JobOrderController extends Controller {
 public function index(): View { $jobs=JobOrder::with(['customer','stages','reservations.item'])->latest()->paginate(10); return view('job-orders.index',compact('jobs')); }
 public function updateStage(Request $request,JobOrder $jobOrder): RedirectResponse {
  $data=$request->validate(['stage_order'=>'required|integer|min:1|max:13','notes'=>'nullable|string|max:1000']);
  $next=(int)$data['stage_order'];
  if($next!==$jobOrder->current_stage_order+1) return back()->with('error','Job Order stages must be completed in sequence. Select the next stage only.');
  if($next>=8 && !$jobOrder->materials_reserved_at) return back()->with('error','Reserve materials during Material Preparation before scheduling or installation.');
  $jobOrder->stages()->where('stage_order',$jobOrder->current_stage_order)->update(['status'=>'Completed','completed_at'=>now()]);
  $jobOrder->stages()->where('stage_order',$next)->update(['status'=>'In Progress','notes'=>$data['notes']??null]);
  $jobOrder->update(['current_stage_order'=>$next,'status'=>$next===13?'Completed':'In Progress','completed_at'=>$next===13?now():null]);
  return back()->with('success','Job Order stage updated.');
 }
 public function reserveMaterials(JobOrder $jobOrder): RedirectResponse {
  try {
   if($jobOrder->current_stage_order!==7) return back()->with('error','Materials can only be reserved during the Material Preparation stage.');
   DB::transaction(function() use($jobOrder){
    $job=JobOrder::whereKey($jobOrder->id)->lockForUpdate()->firstOrFail();
    if($job->materials_reserved_at) return;
    $panelQty=(int)ceil((float)$job->system_kw/0.55);
    $inverterQty=(int)ceil((float)$job->system_kw/5);
    $requirements=[['sku'=>'PANEL-550','qty'=>$panelQty],['sku'=>'INV-5KW','qty'=>$inverterQty]];
    foreach($requirements as $r){
     $item=InventoryItem::where('sku',$r['sku'])->lockForUpdate()->firstOrFail();
     if($item->quantity_on_hand<$r['qty']) throw new \RuntimeException("Insufficient stock for {$item->name}. Required {$r['qty']}, available {$item->quantity_on_hand}.");
    }
    foreach($requirements as $r){
     $item=InventoryItem::where('sku',$r['sku'])->lockForUpdate()->firstOrFail();
     $item->decrement('quantity_on_hand',$r['qty']);
     $job->reservations()->create(['inventory_item_id'=>$item->id,'quantity'=>$r['qty'],'status'=>'Reserved','reserved_at'=>now()]);
    }
    $job->update(['materials_reserved_at'=>now()]);
   });
   return back()->with('success','Materials reserved successfully.');
  } catch(\RuntimeException $e){ return back()->with('error',$e->getMessage()); }
 }
}
