<?php
namespace App\Http\Controllers;
use App\Models\{SolarAssessment,Quotation,JobOrder,Customer};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
class QuotationController extends Controller {
 public function index(): View { $quotations=Quotation::with(['customer','assessment','jobOrder'])->latest()->paginate(10); $assessments=SolarAssessment::with('customer')->doesntHave('quotation')->latest()->get(); return view('quotations.index',compact('quotations','assessments')); }
 public function store(Request $request,SolarAssessment $assessment): RedirectResponse {
  $data=$request->validate(['other_cost'=>'nullable|numeric|min:0','valid_until'=>'nullable|date|after_or_equal:today']);
  if ($assessment->quotation()->exists()) return back()->with('error', 'A quotation already exists for this assessment.');
  if ($assessment->estimated_system_cost === null || $assessment->estimated_battery_cost === null) {
   return back()->with('error', 'Create another assessment with complete system and battery sizing and costs before preparing a quotation.');
  }
  $system=(float)$assessment->estimated_system_cost;
  $battery=(float)$assessment->estimated_battery_cost;
  $other=(float)($data['other_cost']??0);
  Quotation::create(['customer_id'=>$assessment->customer_id,'solar_assessment_id'=>$assessment->id,'quotation_number'=>'QT-'.now()->format('Ymd').'-'.Str::upper(Str::random(5)),'system_cost'=>$system,'battery_cost'=>$battery,'other_cost'=>$other,'total_amount'=>$system+$battery+$other,'valid_until'=>$data['valid_until']??null,'status'=>'Pending']);
  Customer::whereKey($assessment->customer_id)->update(['status'=>'Quoted']);
  return back()->with('success','Quotation created. No Job Order has been created yet.');
 }
 public function decision(Request $request,Quotation $quotation): RedirectResponse {
  $data=$request->validate(['decision'=>'required|in:Approved,Declined','decision_notes'=>'nullable|string|max:1000']);
  DB::transaction(function() use($quotation,$data){
   $quotation=Quotation::whereKey($quotation->id)->lockForUpdate()->firstOrFail();
   if($quotation->status!=='Pending') return;
   $quotation->update(['status'=>$data['decision'],'decision_notes'=>$data['decision_notes']??null,'approved_at'=>$data['decision']==='Approved'?now():null]);
   $quotation->customer()->update(['status'=>$data['decision']]);
   if($data['decision']==='Approved' && !$quotation->jobOrder()->exists()){
    $job=JobOrder::create(['quotation_id'=>$quotation->id,'customer_id'=>$quotation->customer_id,'job_number'=>'JO-'.now()->format('Ymd').'-'.Str::upper(Str::random(5)),'site_address'=>$quotation->customer->address,'system_kw'=>$quotation->assessment->recommended_kw,'status'=>'Open','current_stage_order'=>6]);
    $stages=['Site Assessment','Site Inspection','System Design','Quotation and Proposal','Client Approval','Permits and Requirements','Material Preparation','Installation Scheduling','Solar Panel Installation','System Testing and Commissioning','Final Inspection','Client Turnover','Maintenance and Monitoring'];
    foreach($stages as $i=>$name) $job->stages()->create([
     'stage_name'=>$name,'stage_order'=>$i+1,
     'status'=>$i<5?'Completed':($i===5?'In Progress':'Pending'),
     'completed_at'=>$i<5?now():null
    ]);
   }
  });
  return back()->with('success',$data['decision']==='Approved'?'Quotation approved. Job Order generated.':'Quotation declined. No Job Order was generated.');
 }
}
