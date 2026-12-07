<?php

namespace App\Services;

use Illuminate\Validation\Rule;

class CustomerGuideEstimate
{
    public function rules(): array
    {
        return [
            'system_type' => ['nullable', Rule::in(['Grid Tie', 'Hybrid', 'Off Grid', 'Not sure yet'])],
            'provider' => ['required', Rule::in(['PANELCO', 'DECORP', 'Other'])],
            'monthly_bill' => 'required|numeric|gt:0|max:10000000',
            'provider_rate' => 'required_if:provider,Other|nullable|numeric|decimal:0,4|gt:0|max:1000',
            'appliances' => 'nullable|array|max:9',
            'appliances.*.quantity' => 'nullable|integer|min:0|max:100',
            'appliances.*.hours' => 'required_with:appliances.*.quantity|numeric|min:0|max:24',
            'custom_appliances' => 'nullable|array|max:20',
            'custom_appliances.*' => 'required|array:name,watts,hours',
            'custom_appliances.*.name' => 'required|string|max:100',
            'custom_appliances.*.watts' => 'required|numeric|min:0.01|max:100000',
            'custom_appliances.*.hours' => 'required|numeric|min:0.01|max:24',
        ];
    }

    public function calculate(array $data, SolarAssessmentService $service): array
    {
        // Use the rate supplied from the customer's bill for every provider.
        // Older links may omit it for PANELCO or DECORP, so retain the sample
        // rates as a fallback for those requests only.
        $rate = isset($data['provider_rate']) && $data['provider_rate'] !== ''
            ? (float) $data['provider_rate']
            : match ($data['provider']) {
                'PANELCO' => (float) config('customer_guide.panelco_rate'),
                'DECORP' => (float) config('customer_guide.decorp_rate'),
                default => 0.0,
            };
        $appliances = [];
        foreach (config('customer_guide.appliances') as $key => $item) {
            $quantity = (int) ($data['appliances'][$key]['quantity'] ?? 0);
            if ($quantity > 0) {
                $appliances[] = $item + [
                    'quantity' => $quantity,
                    'hours_per_day' => (float) $data['appliances'][$key]['hours'],
                    'is_planned' => true,
                ];
            }
        }
        foreach ($data['custom_appliances'] ?? [] as $item) {
            // Each custom row represents one planned appliance. The user's
            // estimate is recalculated on the server along with catalog items.
            $appliances[] = [
                'name' => $item['name'],
                'watts' => (float) $item['watts'],
                'quantity' => 1,
                'hours_per_day' => (float) $item['hours'],
                'is_planned' => true,
            ];
        }
        $estimate = $service->estimate([
            'monthly_bill' => $data['monthly_bill'], 'provider_rate' => $rate,
            'system_type' => 'Grid Tie',
            'install_cost_per_kw' => config('customer_guide.installation_cost_per_kw'),
            'appliances' => $appliances,
        ]);

        return compact('estimate', 'rate', 'appliances');
    }
}
