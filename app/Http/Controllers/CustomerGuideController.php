<?php

namespace App\Http\Controllers;

use App\Services\SolarAssessmentService;
use App\Services\CustomerGuideEstimate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class CustomerGuideController extends Controller
{
    public function index(): View
    {
        return view('guide.index', ['catalog' => config('customer_guide.appliances')]);
    }

    public function estimate(Request $request, SolarAssessmentService $service, CustomerGuideEstimate $guide): View
    {
        $catalog = config('customer_guide.appliances');
        $validator = Validator::make($request->query(), $guide->rules());

        if ($validator->fails()) {
            return view('guide.index', ['catalog' => $catalog, 'errors' => $validator->errors()]);
        }

        $data = $validator->validated();
        return view('guide.result', ['data' => $data] + $guide->calculate($data, $service));
    }
}
