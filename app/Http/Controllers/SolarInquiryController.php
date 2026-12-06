<?php

namespace App\Http\Controllers;

use App\Models\SolarInquiry;
use App\Services\CustomerGuideEstimate;
use App\Services\SolarAssessmentService;
use App\Services\InquiryCustomerLinker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\UniqueConstraintViolationException;

class SolarInquiryController extends Controller
{
    public function store(Request $request, CustomerGuideEstimate $guide, SolarAssessmentService $service, InquiryCustomerLinker $linker): RedirectResponse
    {
        $data = $request->validate($guide->rules() + [
            'full_name' => 'required|string|max:150',
            'phone' => 'required|string|min:7|max:30',
            'email' => 'nullable|email|max:150',
            'address' => 'required|string|max:500',
            'message' => 'nullable|string|max:2000',
        ]);
        $result = $guide->calculate($data, $service);
        $save = function () use ($data, $result, $linker) {
            $inquiry = SolarInquiry::create([
                'full_name' => $data['full_name'], 'phone' => $data['phone'],
                'email' => $data['email'] ?? null, 'address' => $data['address'],
                'message' => $data['message'] ?? null, 'provider' => $data['provider'],
                'system_type' => $data['system_type'] ?? 'Not sure yet',
                'monthly_bill' => $data['monthly_bill'], 'provider_rate' => $result['rate'],
                'estimate' => $result['estimate'], 'appliances' => $result['appliances'],
                'status' => 'New',
            ]);
            $linker->link($inquiry);
        };
        try {
            DB::transaction($save);
        } catch (UniqueConstraintViolationException $e) {
            // A second inquiry may have created the same email concurrently.
            DB::transaction($save);
        }

        return redirect()->route('guide.inquiry-sent');
    }

    public function index(): View
    {
        return view('inquiries.index', ['inquiries' => SolarInquiry::latest()->paginate(10)]);
    }

    public function markReviewed(SolarInquiry $inquiry): RedirectResponse
    {
        $inquiry->update(['status' => 'Reviewed']);
        return back()->with('success', 'Inquiry marked as reviewed.');
    }
}
