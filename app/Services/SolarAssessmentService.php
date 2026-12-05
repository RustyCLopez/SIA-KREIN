<?php

namespace App\Services;

class SolarAssessmentService
{
    /**
     * Preliminary solar computation.
     * Final system sizing must be verified by qualified solar personnel.
     */
    public function estimate(array $data): array
    {
        // 1. Basic inputs
        $monthlyBill = (float) ($data['monthly_bill'] ?? 0);
        $monthlyKwh = (float) ($data['bill_kwh'] ?? 0);
        $providerRate = (float) ($data['provider_rate'] ?? 0);

        $panelWattage = max(1, (float) ($data['panel_wattage'] ?? 550));

        $systemType = strtolower(trim($data['system_type'] ?? 'grid tie'));

        // AI Recommended is treated as a selection requiring review.
        if ($systemType === 'ai recommended') {
            $systemType = 'hybrid';
        }

        if (! in_array($systemType, ['grid tie', 'hybrid', 'off grid'], true)) {
            $systemType = 'grid tie';
        }

        // Existing appliances are already reflected in a bill. Only planned
        // additions are added to bill consumption to avoid counting them twice.
        $hasBill = $monthlyKwh > 0 || ($monthlyBill > 0 && $providerRate > 0);
        $applianceDailyKwh = collect($data['appliances'] ?? [])->filter(
            fn ($appliance) => ! $hasBill || ! empty($appliance['is_planned'])
        )->sum(
            function ($appliance) {
                $watts = (float) ($appliance['watts'] ?? 0);
                $quantity = (int) ($appliance['quantity'] ?? 0);
                $hours = (float) ($appliance['hours_per_day'] ?? 0);

                return ($watts * $quantity * $hours) / 1000;
            }
        );

        // 3. Determine daily consumption.
        // Actual bill kWh takes priority.
        if ($monthlyKwh > 0) {
            $billDailyKwh = $monthlyKwh / 30;
            $consumptionSource = 'Electricity bill kWh';
        } elseif ($monthlyBill > 0 && $providerRate > 0) {
            $monthlyKwh = $monthlyBill / $providerRate;
            $billDailyKwh = $monthlyKwh / 30;
            $consumptionSource = 'Bill amount and provider rate';
        } elseif ($applianceDailyKwh > 0) {
            $billDailyKwh = 0;
            $consumptionSource = 'Appliance estimate';
        } else {
            $billDailyKwh = 0;
            $consumptionSource = 'Insufficient information';
        }

        $dailyKwh = $billDailyKwh + $applianceDailyKwh;

        // 4. Preliminary solar capacity.
        $peakSunHours = 4.2;
        $systemDerateFactor = 0.80;

        $recommendedKw = $dailyKwh > 0
            ? $dailyKwh / ($peakSunHours * $systemDerateFactor)
            : 0;

        $recommendedKw = min(30, $recommendedKw);

        // 5. Calculate panel quantity.
        $panelCount = $recommendedKw > 0
            ? (int) ceil(($recommendedKw * 1000) / $panelWattage)
            : 0;

        $actualPanelCapacityKw = ($panelCount * $panelWattage) / 1000;

        // 6. Preliminary inverter sizing.
        $peakLoadKw = (float) ($data['peak_load_kw'] ?? 0);

        if ($systemType === 'grid tie') {
            // Preliminary DC-to-AC ratio of 1.2.
            $inverterKw = $actualPanelCapacityKw > 0
                ? $actualPanelCapacityKw / 1.2
                : 0;
        } else {
            // Hybrid and Off Grid need peak-load information.
            $inverterKw = $peakLoadKw > 0 ? $peakLoadKw : null;
        }

        // 7. Battery sizing.
        $batteryKwh = 0;
        $batteryStatus = 'Not required for Grid Tie';

        if ($systemType === 'hybrid' || $systemType === 'off grid') {
            $backupHours = (float) ($data['backup_hours'] ?? 0);
            $criticalLoadKw = (float) ($data['critical_load_kw'] ?? 0);

            $depthOfDischarge = (float) ($data['battery_dod'] ?? 0.80);
            $batteryEfficiency = 0.90;

            if (
                $criticalLoadKw > 0 &&
                $backupHours > 0 &&
                $depthOfDischarge > 0 &&
                $depthOfDischarge <= 1
            ) {
                $batteryKwh = (
                    $criticalLoadKw * $backupHours
                ) / ($depthOfDischarge * $batteryEfficiency);

                $batteryStatus = 'Preliminary estimate';
            } else {
                $batteryKwh = null;
                $batteryStatus = 'Requires critical load and backup hours';
            }
        }

        // 8. Preliminary costs.
        $installCostPerKw = (float) ($data['install_cost_per_kw'] ?? 0);
        $batteryCostPerKwh = (float) ($data['battery_cost_per_kwh'] ?? 0);
        $otherCost = (float) ($data['other_cost'] ?? 0);

        $systemCost = $installCostPerKw > 0
            ? $actualPanelCapacityKw * $installCostPerKw
            : null;

        $batteryCost = $batteryKwh === 0 ? 0 : (($batteryKwh !== null && $batteryCostPerKwh > 0)
            ? $batteryKwh * $batteryCostPerKwh
            : null);

        $totalCost = ($systemCost !== null && $batteryCost !== null)
            ? $systemCost + $batteryCost + $otherCost
            : null;

        // 9. Preliminary savings and payback.
        $estimatedMonthlySavings = $monthlyBill > 0
            ? $monthlyBill * 0.65
            : null;

        $payback = (
            $totalCost !== null &&
            $estimatedMonthlySavings !== null &&
            $estimatedMonthlySavings > 0
        )
            ? $totalCost / ($estimatedMonthlySavings * 12)
            : null;

        return [
            'system_type' => ucwords($systemType),
            'daily_kwh' => round($dailyKwh, 2),
            'consumption_source' => $consumptionSource,
            'bill_monthly_kwh' => round($monthlyKwh, 2),
            'bill_daily_kwh' => round($billDailyKwh, 2),
            'appliance_daily_kwh' => round($applianceDailyKwh, 2),
            'appliance_monthly_kwh' => round($applianceDailyKwh * 30, 2),
            'total_monthly_kwh' => round($dailyKwh * 30, 2),

            'recommended_kw' => round($recommendedKw, 2),
            'panel_wattage' => $panelWattage,
            'panel_count' => $panelCount,
            'actual_panel_capacity_kw' => round($actualPanelCapacityKw, 2),

            'inverter_kw' => $inverterKw !== null
                ? round($inverterKw, 2)
                : null,

            'battery_kwh' => $batteryKwh !== null
                ? round($batteryKwh, 2)
                : null,

            'battery_status' => $batteryStatus,

            'system_cost' => $systemCost !== null
                ? round($systemCost, 2)
                : null,

            'battery_cost' => $batteryCost !== null
                ? round($batteryCost, 2)
                : null,

            'estimated_total_cost' => $totalCost !== null
                ? round($totalCost, 2)
                : null,

            'estimated_monthly_savings' => $estimatedMonthlySavings !== null
                ? round($estimatedMonthlySavings, 2)
                : null,

            'payback_years' => $payback !== null
                ? round($payback, 2)
                : null,

            'assumptions' => [
                'peak_sun_hours' => $peakSunHours,
                'system_derate_factor' => $systemDerateFactor,
                'battery_depth_of_discharge' => 0.80,
                'battery_efficiency' => 0.90,
                'estimated_savings_percent' => 65,
                'notice' => 'Preliminary estimate only. Verify consumption, peak load, backup requirements, roof conditions, equipment compatibility, and utility requirements before final system design.',
            ],
        ];
    }
}
