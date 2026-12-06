<?php
namespace App\Http\Controllers;
use App\Models\{Customer,SolarAssessment};
use App\Services\SolarAssessmentService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use App\Services\GroqService;
use App\Services\GroqApiException;
use App\Services\GeminiService;
use Illuminate\Http\JsonResponse;
class AssessmentController extends Controller {
 public function index(): View { $assessments=SolarAssessment::with('customer')->latest()->paginate(10); return view('assessments.index',compact('assessments')); }
 public function createGeneral(): View
 {
    return view('assessments.create', [
        'customers' => Customer::with('latestSolarInquiry')->orderBy('full_name')->get(),
        'assessmentMode' => 'ai',
    ]);
 }
public function create(Customer $customer, string $mode): View
{
    abort_unless(in_array($mode, ['regular', 'ai'], true), 404);

    $customers = Customer::with('latestSolarInquiry')->orderBy('full_name')->get();
    $customer->load('latestSolarInquiry');

    return view('assessments.create', [
        'customers' => $customers,
        'selectedCustomer' => $customer,
        'assessmentMode' => $mode,
    ]);
}
 public function downloadBill(SolarAssessment $assessment): \Symfony\Component\HttpFoundation\StreamedResponse {
  abort_unless($assessment->bill_file_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($assessment->bill_file_path),404);
  return \Illuminate\Support\Facades\Storage::disk('local')->download($assessment->bill_file_path);
 }



public function store(Request $request, SolarAssessmentService $service): RedirectResponse
{
    if ($request->input('request_type') === 'Maintenance / troubleshooting') {
        $data = $request->validate(['customer_id' => 'nullable|exists:customers,id']);
        return redirect()->route('maintenance.index', isset($data['customer_id']) ? ['customer_id' => $data['customer_id']] : []);
    }

    $data = $request->validate([
        'customer_id' => 'required|exists:customers,id',

        'bill_status' => 'required|in:Actual bill available,Bill lost / unavailable,Monthly amount only',
        'monthly_bill' => 'nullable|numeric|gt:0',
        'bill_kwh' => 'nullable|numeric|gt:0',
        'provider_rate' => 'nullable|numeric|gt:0',

        'request_type' => 'required|in:New solar installation,Add an appliance,Expand existing system,High electricity bill,Bill copy request,Maintenance / troubleshooting,General inquiry',

        'utility_connected' => 'required|boolean',
        'backup_required' => 'required|boolean',
        'system_type' => 'required|in:AI Recommended,Grid Tie,Off Grid,Hybrid',

        'panel_wattage' => 'nullable|numeric|gt:0',
        'peak_load_kw' => 'nullable|numeric|gt:0',
        'critical_load_kw' => 'nullable|numeric|gt:0',
        'backup_hours' => 'nullable|numeric|gt:0|lte:24',
        'battery_dod' => 'nullable|numeric|gt:0|lte:1',

        'install_cost_per_kw' => 'required|numeric|gt:0',
        'battery_cost_per_kwh' => 'required|numeric|min:0',
        'other_cost' => 'nullable|numeric|min:0',

        'bill_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',

        'appliances' => 'nullable|array',
        'appliances.*.name' => 'required|string|max:100',
        'appliances.*.watts' => 'nullable|numeric|gt:0',
        'appliances.*.quantity' => 'required|integer|min:1|max:100',
        'appliances.*.hours_per_day' => 'required|numeric|gt:0|lte:24',
        'appliances.*.is_planned' => 'required|boolean',
    ]);

    // Make sure there is at least one usable consumption source.
    $hasBillKwh = (float) ($data['bill_kwh'] ?? 0) > 0;

    $hasBillEstimate =
        (float) ($data['monthly_bill'] ?? 0) > 0 &&
        (float) ($data['provider_rate'] ?? 0) > 0;

    $hasAppliances = collect($data['appliances'] ?? [])
        ->contains(fn ($appliance) => (float) ($appliance['watts'] ?? 0) > 0);

    if (! $hasBillKwh && ! $hasBillEstimate && ! $hasAppliances) {
        return back()
            ->withInput()
            ->withErrors([
                'bill_kwh' => 'Provide actual bill kWh, monthly bill with provider rate, or at least one appliance with known wattage.',
            ]);
    }

    $type = $data['system_type'] === 'AI Recommended'
        ? ($data['backup_required'] ? 'Hybrid' : 'Grid Tie')
        : $data['system_type'];

    // Calculate using the same system type that will be saved.
    $estimate = $service->estimate(array_merge($data, ['system_type' => $type]));

    // Store additional computed details in the existing assumptions field.
    $assumptions = array_merge($estimate['assumptions'], [
        'consumption_source' => $estimate['consumption_source'],
        'appliance_daily_kwh' => $estimate['appliance_daily_kwh'],
        'panel_wattage' => $estimate['panel_wattage'],
        'panel_count' => $estimate['panel_count'],
        'actual_panel_capacity_kw' => $estimate['actual_panel_capacity_kw'],
        'inverter_kw' => $estimate['inverter_kw'],
        'battery_status' => $estimate['battery_status'],
    ]);

    $assessment = SolarAssessment::create([
        'customer_id' => $data['customer_id'],
        'bill_status' => $data['bill_status'],
        'monthly_bill' => $data['monthly_bill'] ?? null,
        'bill_kwh' => $data['bill_kwh'] ?? null,
        'provider_rate' => $data['provider_rate'] ?? null,

        'request_type' => $data['request_type'],
        'utility_connected' => $data['utility_connected'],
        'backup_required' => $data['backup_required'],
        'system_type' => $type,

        'daily_kwh' => $estimate['daily_kwh'],
        'recommended_kw' => $estimate['recommended_kw'],
        'battery_kwh' => $estimate['battery_kwh'],

        'estimated_monthly_savings' => $estimate['estimated_monthly_savings'],
        'estimated_system_cost' => $estimate['system_cost'],
        'estimated_battery_cost' => $estimate['battery_cost'],
        'estimated_total_cost' => $estimate['estimated_total_cost'],

        'payback_years' => $estimate['payback_years'],
        'assumptions' => $assumptions,

        'bill_file_path' => isset($data['bill_file'])
            ? $request->file('bill_file')->store('customer-bills', 'local')
            : null,

        'status' => 'Completed',
    ]);

    foreach (($data['appliances'] ?? []) as $appliance) {
        $assessment->appliances()->create($appliance);
    }

    $customer = Customer::findOrFail($data['customer_id']);

    if ($customer->status === 'Inquiry') {
        $customer->update(['status' => 'For Assessment']);
    }

    return redirect()
        ->route('assessments.index')
        ->with('success', 'Assessment generated and saved. Prepare a quotation if the customer wants installation.');


        }
        public function aiAssistance(
    Request $request,
    GroqService $groq,
    GeminiService $gemini
): JsonResponse {

    $data = $request->validate([
        'request_type' => 'nullable|string|max:100',
        'system_type' => 'nullable|string|max:50',
        'monthly_bill' => 'nullable|numeric|min:0',
        'bill_kwh' => 'nullable|numeric|min:0',

        'appliances' => 'nullable|array',
        'appliances.*.name' => 'nullable|string|max:100',
        'appliances.*.watts' => 'nullable|numeric|min:0',
        'appliances.*.quantity' => 'nullable|integer|min:1|max:100',
        'appliances.*.hours_per_day' => 'nullable|numeric|min:0|max:24',
    ]);

    $provider = config('services.ai_assistance_provider', 'groq');
    if (! in_array($provider, ['groq', 'gemini'], true)) {
        return response()->json(['success' => false, 'message' => 'The AI provider configuration is invalid.'], 503);
    }
    if (! config("services.{$provider}.key") || ! config("services.{$provider}.model")) {
        return response()->json([
            'success' => false,
            'message' => 'AI assistance is not configured yet. An administrator must configure the '.ucfirst($provider).' API key and model.',
        ], 503);
    }

    try {
        $result = $provider === 'gemini' ? $gemini->assistAssessment($data) : $groq->assistAssessment($data);

        return response()->json([
            'success' => true,
            'recommendation' => $result,
        ]);

    } catch (\Illuminate\Http\Client\ConnectionException $e) {
        \Illuminate\Support\Facades\Log::warning('AI assessment connection failed.', ['provider' => $provider]);
        return response()->json([
            'success' => false,
            'message' => 'Could not connect to the AI provider. Check the server internet connection and try again.',
        ], 503);
    } catch (GroqApiException $e) {
        $message = match ($e->getCode()) {
            401 => 'Groq rejected the API key. Check GROQ_API_KEY in the server configuration.',
            403 => 'Groq denied access. Check the API key and model access in your Groq account.',
            429 => 'Groq rate limit reached. Please try again later.',
            default => 'Groq assistance is temporarily unavailable. Please try again.',
        };
        \Illuminate\Support\Facades\Log::warning('Groq assessment request failed.', ['status' => $e->getCode()]);
        return response()->json(['success' => false, 'message' => $message], 503);
    } catch (\Throwable $e) {

        \Illuminate\Support\Facades\Log::error(
            'AI assessment assistance failed.',
            ['provider' => $provider, 'exception' => get_class($e)]
        );

        return response()->json([
            'success' => false,
            'message' => 'AI assistance is temporarily unavailable. Please try again.',
        ], 503);
    }
}

//  public function store(Request $request,SolarAssessmentService $service): RedirectResponse {
//   $data=$request->validate([
//    'customer_id'=>'required|exists:customers,id','bill_status'=>'required|in:Actual bill available,Bill lost / unavailable,Monthly amount only',
//    'monthly_bill'=>'required|numeric|gt:0','provider_rate'=>'required|numeric|gt:0','request_type'=>'required|in:New solar installation,Add an appliance,Expand existing system,High electricity bill,Bill copy request,Maintenance / troubleshooting,General inquiry',
//    'utility_connected'=>'required|boolean','backup_required'=>'required|boolean','system_type'=>'required|in:AI Recommended,Grid Tie,Off Grid,Hybrid',
//    'install_cost_per_kw'=>'required|numeric|gt:0','battery_cost_per_kwh'=>'required|numeric|min:0','other_cost'=>'nullable|numeric|min:0','bill_file'=>'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
//    'appliances'=>'nullable|array','appliances.*.name'=>'required|string|max:100','appliances.*.watts'=>'required|numeric|gt:0','appliances.*.quantity'=>'required|integer|min:1|max:100','appliances.*.hours_per_day'=>'required|numeric|gt:0|lte:24','appliances.*.is_planned'=>'required|boolean',
//   ]);
//   $estimate=$service->estimate($data);
//   $type=$data['system_type']==='AI Recommended' ? ($data['backup_required']?'Hybrid':'Grid Tie') : $data['system_type'];
//   $assessment=SolarAssessment::create([
//    'customer_id'=>$data['customer_id'],'bill_status'=>$data['bill_status'],'monthly_bill'=>$data['monthly_bill'],'provider_rate'=>$data['provider_rate'],
//    'request_type'=>$data['request_type'],'utility_connected'=>$data['utility_connected'],'backup_required'=>$data['backup_required'],
//    'system_type'=>$type,'daily_kwh'=>$estimate['daily_kwh'],'recommended_kw'=>$estimate['recommended_kw'],'battery_kwh'=>$estimate['battery_kwh'],
//    'estimated_monthly_savings'=>$estimate['estimated_monthly_savings'],'estimated_system_cost'=>$estimate['system_cost'],'estimated_battery_cost'=>$estimate['battery_cost'],'estimated_total_cost'=>$estimate['estimated_total_cost'],
//    'payback_years'=>$estimate['payback_years'],'assumptions'=>$estimate['assumptions'],'bill_file_path'=>isset($data['bill_file'])?$request->file('bill_file')->store('customer-bills','local'):null,'status'=>'Completed',
//   ]);
//   foreach(($data['appliances']??[]) as $appliance) $assessment->appliances()->create($appliance);
//   $customer=Customer::findOrFail($data['customer_id']); if($customer->status==='Inquiry') $customer->update(['status'=>'For Assessment']);
//   return redirect()->route('assessments.index')->with('success','Assessment generated and saved. Prepare a quotation if the customer wants installation.');
//  }
}
