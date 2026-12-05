<?php
namespace App\Http\Controllers;
use App\Models\{Customer,JobOrder,MaintenanceRecord};
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use App\Services\PhilSmsService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Log;
class MaintenanceController extends Controller {
 public function index(): View { $jobs=JobOrder::with('customer')->where('current_stage_order','>=',12)->get(); $customers=Customer::orderBy('full_name')->get(); $records=MaintenanceRecord::with('customer','jobOrder')->latest()->paginate(10); return view('maintenance.index',compact('jobs','customers','records')); }
 public function store(Request $request): RedirectResponse {
  $data=$request->validate(['customer_id'=>'nullable|required_without:job_order_id|exists:customers,id','job_order_id'=>'nullable|exists:job_orders,id','service_date'=>'required|date','issue_reported'=>'nullable|string','action_taken'=>'nullable|string','technician_name'=>'nullable|string|max:150','next_service_date'=>'nullable|date|after_or_equal:service_date','status'=>'required|in:Scheduled,In Progress,Completed']);
  if (!empty($data['job_order_id'])) {
   $job=JobOrder::findOrFail($data['job_order_id']);
   if($job->current_stage_order<12) return back()->withInput()->with('error','Maintenance can be linked to a job order after client turnover.');
   if (!empty($data['customer_id']) && (int)$data['customer_id'] !== (int)$job->customer_id) return back()->withInput()->withErrors(['job_order_id' => 'The selected job order belongs to a different customer.']);
   $data['customer_id']=$job->customer_id;
  }
  MaintenanceRecord::create($data); return redirect()->route('maintenance.index')->with('success','Maintenance record saved.');
 }
 public function composeSms(MaintenanceRecord $maintenanceRecord): View {
  $maintenanceRecord->load(['customer', 'jobOrder']);
  return view('maintenance.sms', ['record' => $maintenanceRecord]);
 }
 public function sendSms(Request $request, MaintenanceRecord $maintenanceRecord, PhilSmsService $sms): RedirectResponse {
  $data = $request->validate(['message' => 'required|string|max:480']);
  try {
   $sms->send($maintenanceRecord->customer->phone, $data['message']);
   return redirect()->route('maintenance.index')->with('success', 'PhilSMS accepted the maintenance SMS for sending. Delivery is not yet confirmed.');
  } catch (\InvalidArgumentException $e) {
   return back()->withInput()->with('error', $e->getMessage());
  } catch (ConnectionException $e) {
   Log::warning('PhilSMS connection could not be confirmed.');
   return back()->withInput()->with('error', 'Could not confirm whether PhilSMS received the message. Check your PhilSMS dashboard before retrying.');
  } catch (\Throwable $e) {
   Log::warning('PhilSMS maintenance request failed.', ['exception' => get_class($e)]);
   return back()->withInput()->with('error', 'PhilSMS did not accept the message. Check the API settings, sender ID and account credits.');
  }
 }
}
