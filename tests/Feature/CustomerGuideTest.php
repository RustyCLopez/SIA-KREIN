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

    public function test_entered_rates_are_used_for_all_providers_and_preserved(): void
    {
        foreach (['PANELCO', 'DECORP', 'Other'] as $provider) {
            $query = http_build_query([
                'provider' => $provider, 'monthly_bill' => 1210, 'provider_rate' => 5,
            ]);
            $this->get('/solar-estimate?'.$query)->assertOk()
                ->assertSee('242.00 kWh/mo')->assertSee('151,250.00')
                ->assertSee('name="provider_rate" value="5"', false)
                ->assertSee('provider_rate=5', false);
        }
    }

    public function test_missing_known_provider_rates_use_legacy_sample_rates(): void
    {
        $this->get('/solar-estimate?provider=DECORP&monthly_bill=1210')
            ->assertOk()->assertSee('100.00 kWh/mo');
        $this->get('/solar-estimate?provider=PANELCO&monthly_bill=1250')
            ->assertOk()->assertSee('100.00 kWh/mo');
    }

    public function test_precise_rate_is_used_and_preserved(): void
    {
        $query = http_build_query([
            'provider' => 'DECORP', 'monthly_bill' => 1234.56, 'provider_rate' => 12.3456,
        ]);
        $this->get('/solar-estimate?'.$query)->assertOk()
            ->assertSee('100.00 kWh/mo')->assertSee('12.3456')
            ->assertSee('name="provider_rate" value="12.3456"', false);
        $this->get('/?'.$query)->assertOk()->assertSee('12.3456');
    }

    public function test_invalid_rates_are_rejected_for_every_provider(): void
    {
        foreach (['PANELCO', 'DECORP', 'Other'] as $provider) {
            foreach ([0, -1, 1001, 'invalid', 12.34567] as $rate) {
                $this->get('/solar-estimate?'.http_build_query([
                    'provider' => $provider, 'monthly_bill' => 1210, 'provider_rate' => $rate,
                ]))->assertOk()->assertSee('Please check your inputs');
            }
        }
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

    public function test_custom_appliances_are_added_to_the_estimate_and_preserved(): void
    {
        $data = [
            'provider' => 'DECORP', 'monthly_bill' => 1210,
            'appliances' => ['fan' => ['quantity' => 2, 'hours' => 10]],
            'custom_appliances' => [['name' => 'Water pump', 'watts' => 200, 'hours' => 5]],
        ];
        $query = http_build_query($data);
        $this->get('/solar-estimate?'.$query)->assertOk()
            ->assertSee('100.00 kWh/mo')->assertSee('75.00 kWh/mo')->assertSee('175.00 kWh/mo')
            ->assertSee('custom_appliances[0][name]', false)->assertSee('Water pump')
            ->assertSee('custom_appliances[0][watts]', false)->assertSee('custom_appliances[0][hours]', false)
            ->assertSee('custom_appliances%5B0%5D%5Bname%5D=Water+pump', false);
        $this->get('/?'.$query)->assertOk()->assertSee('Water pump')
            ->assertSee('custom_appliances[0][name]', false);
    }

    public function test_invalid_custom_appliances_are_rejected(): void
    {
        $base = ['provider' => 'DECORP', 'monthly_bill' => 1210];
        $invalid = [
            ['name' => '', 'watts' => 200, 'hours' => 5],
            ['name' => str_repeat('a', 101), 'watts' => 200, 'hours' => 5],
            ['name' => 'Pump', 'watts' => 0, 'hours' => 5],
            ['name' => 'Pump', 'watts' => 100001, 'hours' => 5],
            ['name' => 'Pump', 'watts' => 'invalid', 'hours' => 5],
            ['name' => 'Pump', 'watts' => 200, 'hours' => 0],
            ['name' => 'Pump', 'watts' => 200, 'hours' => 25],
        ];
        foreach ($invalid as $appliance) {
            $this->get('/solar-estimate?'.http_build_query($base + ['custom_appliances' => [$appliance]]))
                ->assertOk()->assertSee('Please check your inputs');
        }
        $this->get('/solar-estimate?'.http_build_query($base + [
            'custom_appliances' => array_fill(0, 21, ['name' => 'Pump', 'watts' => 200, 'hours' => 5]),
        ]))->assertOk()->assertSee('Please check your inputs');
    }

    public function test_multiple_custom_appliances_are_escaped_and_counted(): void
    {
        $this->get('/solar-estimate?'.http_build_query([
            'provider' => 'DECORP', 'monthly_bill' => 1210,
            'custom_appliances' => [
                ['name' => 'Pump <special>', 'watts' => 200, 'hours' => 5],
                ['name' => 'Extra fan', 'watts' => 100, 'hours' => 10],
            ],
        ]))->assertOk()->assertSee('60.00 kWh/mo')->assertSee('160.00 kWh/mo')
            ->assertSee('Pump &lt;special&gt;', false)->assertDontSee('Pump <special>', false)
            ->assertSee('Extra fan');
    }
}
