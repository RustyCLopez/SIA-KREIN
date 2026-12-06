<?php

namespace Tests\Feature;

use App\Services\SolarAssessmentService;
use Tests\TestCase;

class CustomerGuideTest extends TestCase
{
    public function test_guide_and_result_are_available_without_login(): void
    {
        $this->get('/')->assertOk()->assertSee('No login needed');

        $this->get('/solar-estimate?'.http_build_query([
            'provider' => 'PANELCO', 'monthly_bill' => 3000,
            'appliances' => ['fan' => ['quantity' => 2, 'hours' => 10]],
        ]))->assertOk()->assertSee('240.00 kWh/mo')->assertSee('45.00 kWh/mo')
            ->assertSee('285.00 kWh/mo')->assertSee('₱181,500.00');
    }

    public function test_decorp_rate_is_calculated_on_the_server(): void
    {
        $this->get('/solar-estimate?'.http_build_query([
            'provider' => 'DECORP', 'monthly_bill' => 1210, 'provider_rate' => 1,
        ]))->assertOk()->assertSee('100.00 kWh/mo')->assertSee('₱12.10');
    }

    public function test_other_provider_needs_a_rate_and_invalid_inputs_are_rejected(): void
    {
        $this->get('/solar-estimate?provider=Other&monthly_bill=1000')
            ->assertOk()->assertSee('Please check your inputs');
        $this->get('/solar-estimate?'.http_build_query([
            'provider' => 'Other', 'monthly_bill' => 1000, 'provider_rate' => 10,
            'appliances' => ['fan' => ['quantity' => 1, 'hours' => 25]],
        ]))->assertOk()->assertSee('Please check your inputs');
        $this->get('/solar-estimate?provider=Other&monthly_bill=1000&provider_rate=10')
            ->assertOk()->assertSee('100.00 kWh/mo');
    }

    public function test_system_preference_is_carried_from_the_guide_to_the_inquiry(): void
    {
        $this->get('/')->assertOk()->assertSee('name="system_type"', false)
            ->assertSee('Grid Tie')->assertSee('Hybrid')->assertSee('Off Grid')->assertSee('Not sure yet');

        foreach (['Grid Tie', 'Hybrid', 'Off Grid', 'Not sure yet'] as $type) {
            $this->get('/solar-estimate?'.http_build_query([
                'provider' => 'DECORP', 'monthly_bill' => 1210, 'system_type' => $type,
            ]))->assertOk()->assertSee($type)
                ->assertSee('name="system_type" value="'.$type.'"', false)
                ->assertSee('Sample grid-tie cost')
                ->assertSee('not a hybrid or off-grid price');
        }

        $this->get('/?system_type=Hybrid')->assertOk()
            ->assertSee('value="Hybrid" checked', false);
        $this->get('/solar-estimate?provider=DECORP&monthly_bill=1210&system_type=Hybrid')
            ->assertOk()->assertSee('system_type=Hybrid');
        $this->get('/solar-estimate?provider=DECORP&monthly_bill=1210&system_type=invalid')
            ->assertOk()->assertSee('Please check your inputs');
    }

    public function test_bill_and_only_planned_appliances_are_added_together(): void
    {
        $estimate = app(SolarAssessmentService::class)->estimate([
            'monthly_bill' => 3000, 'provider_rate' => 12.5,
            'install_cost_per_kw' => 55000,
            'appliances' => [
                ['watts' => 100, 'quantity' => 1, 'hours_per_day' => 10, 'is_planned' => false],
                ['watts' => 100, 'quantity' => 1, 'hours_per_day' => 10, 'is_planned' => true],
            ],
        ]);

        $this->assertSame(240.0, $estimate['bill_monthly_kwh']);
        $this->assertSame(30.0, $estimate['appliance_monthly_kwh']);
        $this->assertSame(270.0, $estimate['total_monthly_kwh']);
        $this->assertNotNull($estimate['estimated_total_cost']);
    }
}
