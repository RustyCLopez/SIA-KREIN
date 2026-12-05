<?php
namespace App\Http\Controllers;
use App\Models\{JobOrder,MaintenanceRecord};
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
class MaintenanceController extends Controller {
 public function index(): View { $jobs=JobOrder::with('customer')->where('current_stage_order','>=',12)->get(); $records=MaintenanceRecord::with('customer','jobOrder')->latest()->paginate(10); return view('maintenance.index',compact('jobs','records')); }
 public function store(Request $request): RedirectResponse {
  $data=$request->validate(['job_order_id'=>'required|exists:job_orders,id','service_date'=>'required|date','issue_reported'=>'nullable|string','action_taken'=>'nullable|string','technician_name'=>'nullable|string|max:150','next_service_date'=>'nullable|date|after_or_equal:service_date','status'=>'required|in:Scheduled,In Progress,Completed']);
  $job=JobOrder::findOrFail($data['job_order_id']); if($job->current_stage_order<12) return back()->with('error','Maintenance can be logged after client turnover.');
  $data['customer_id']=$job->customer_id; MaintenanceRecord::create($data); return back()->with('success','Maintenance record saved.');
 }
}
