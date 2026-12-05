<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\InventoryItem;
use App\Models\JobOrder;
use App\Models\Quotation;
use App\Models\SolarAssessment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_button_explains_when_api_configuration_is_missing(): void
    {
        config(['services.ai_assistance_provider' => 'groq', 'services.groq.key' => null]);
        $this->actingAs(User::factory()->create())
            ->postJson(route('assessments.ai-assistance'), [])
            ->assertStatus(503)
            ->assertJsonPath('success', false)
            ->assertJsonFragment(['message' => 'AI assistance is not configured yet. An administrator must configure the Groq API key and model.']);
    }

    public function test_admin_pages_and_both_assessment_entry_points_load(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = Customer::create([
            'full_name' => 'Test Customer', 'phone' => '09123456789',
            'address' => 'Test address', 'monthly_bill' => 2500, 'status' => 'Inquiry',
        ]);

        foreach (['dashboard', 'customers.index', 'customers.create', 'assessments.index',
            'assessments.create', 'quotations.index', 'job-orders.index', 'inventory.index',
            'inventory.create', 'maintenance.index', 'profile.edit'] as $route) {
            $this->get(route($route))->assertOk();
        }
        $this->get(route('assessments.create'))->assertSee('Choose customer')->assertSee('Test Customer');
        $this->get(route('customers.assessment-options', $customer))->assertOk();
        $this->get(route('customers.assessment-create', [$customer, 'regular']))
            ->assertOk()->assertSee('Regular Solar Assessment')->assertSee('Test Customer');
        $this->get(route('customers.assessment-create', [$customer, 'ai']))
            ->assertOk()->assertSee('AI-Assisted Solar Assessment');
        $this->get('/customers/'.$customer->id.'/assessments/unknown')->assertNotFound();
        $this->get('/customers/999999/assessments/ai')->assertNotFound();
    }

    public function test_customer_to_maintenance_workflow(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post(route('customers.store'), [
            'full_name' => 'Test Customer', 'phone' => '09123456789', 'address' => 'Test address',
            'monthly_bill' => 2500, 'status' => 'Inquiry',
        ])->assertRedirect();
        $customer = Customer::firstOrFail();

        $this->post(route('assessments.store'), [
            'customer_id' => $customer->id, 'bill_status' => 'Actual bill available',
            'monthly_bill' => 2500, 'bill_kwh' => 200, 'provider_rate' => 12.5,
            'request_type' => 'New solar installation', 'utility_connected' => 1,
            'backup_required' => 0, 'system_type' => 'AI Recommended',
            'install_cost_per_kw' => 55000, 'battery_cost_per_kwh' => 30000,
            'appliances' => [['name' => 'Unknown device', 'watts' => null, 'quantity' => 1,
                'hours_per_day' => 2, 'is_planned' => 0]],
        ])->assertSessionHasNoErrors()->assertRedirect(route('assessments.index'));
        $assessment = SolarAssessment::firstOrFail();
        $this->assertSame('200.00', $assessment->bill_kwh);
        $this->assertSame('Grid Tie', $assessment->system_type);
        $this->assertNotNull($assessment->estimated_total_cost);
        $this->assertNull($assessment->appliances()->firstOrFail()->watts);

        $this->post(route('quotations.store', $assessment), ['other_cost' => 500])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $quote = Quotation::firstOrFail();
        $this->post(route('quotations.store', $assessment), ['other_cost' => 500])->assertSessionHas('error');
        $this->assertDatabaseCount('quotations', 1);
        $this->assertDatabaseCount('job_orders', 0);
        $this->patch(route('quotations.decision', $quote), ['decision' => 'Approved'])
            ->assertSessionHasNoErrors()->assertSessionHas('success');
        $job = JobOrder::firstOrFail();
        $this->assertEquals(6, $job->current_stage_order);
        $this->assertCount(13, $job->stages);
        $this->get(route('job-orders.index'))->assertOk()
            ->assertSee('Permits and Requirements')->assertSee('Stage <strong>6</strong> of 13', false)
            ->assertSee('Update Stage')->assertSee('Available at Material Preparation.')
            ->assertSee(route('job-orders.stage', $job));

        $this->post(route('maintenance.store'), [
            'customer_id' => $customer->id, 'job_order_id' => $job->id,
            'service_date' => '2026-12-05', 'status' => 'Scheduled',
        ])->assertSessionHas('error');
        $this->assertDatabaseCount('maintenance_records', 0);

        $this->patch(route('job-orders.stage', $job), ['stage_order' => 7])->assertSessionHas('success');
        $this->get(route('job-orders.index'))->assertOk()
            ->assertSee('Reserve Materials')->assertSee(route('job-orders.reserve', $job));
        $this->patch(route('job-orders.stage', $job), ['stage_order' => 8])->assertSessionHas('error');
        foreach (['PANEL-550', 'INV-5KW'] as $sku) {
            InventoryItem::create(['sku' => $sku, 'name' => $sku, 'unit' => 'pcs',
                'quantity_on_hand' => 100, 'reorder_level' => 1, 'unit_cost' => 100]);
        }
        $this->post(route('job-orders.reserve', $job))->assertSessionHas('success');
        $this->get(route('job-orders.index'))->assertOk()->assertSee('Materials reserved');
        foreach (range(8, 12) as $stage) {
            $this->patch(route('job-orders.stage', $job), ['stage_order' => $stage])->assertSessionHas('success');
        }
        $other = Customer::create(['full_name' => 'Other Customer', 'phone' => '09123456780', 'address' => 'Other address', 'monthly_bill' => 0, 'status' => 'Inquiry']);
        $this->post(route('maintenance.store'), [
            'customer_id' => $other->id, 'job_order_id' => $job->id,
            'service_date' => '2026-12-05', 'status' => 'Scheduled',
        ])->assertSessionHasErrors('job_order_id');
        $this->assertDatabaseCount('maintenance_records', 0);
        $this->post(route('maintenance.store'), [
            'job_order_id' => $job->id, 'service_date' => '2026-12-05', 'status' => 'Scheduled',
        ])->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->get(route('maintenance.index'))->assertOk()->assertSee('Test Customer');
    }

    public function test_maintenance_request_goes_directly_to_customer_service_and_sms(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = Customer::create([
            'full_name' => 'Direct Customer', 'phone' => '09123456789',
            'address' => 'Test address', 'monthly_bill' => 0, 'status' => 'Inquiry',
        ]);

        $this->post(route('assessments.store'), [
            'customer_id' => $customer->id, 'request_type' => 'Maintenance / troubleshooting',
        ])->assertRedirect(route('maintenance.index', ['customer_id' => $customer->id]));
        $this->assertDatabaseCount('solar_assessments', 0);
        $this->get(route('maintenance.index', ['customer_id' => $customer->id]))
            ->assertOk()->assertSee('value="'.$customer->id.'" selected', false);

        $this->post(route('maintenance.store'), [
            'customer_id' => $customer->id, 'service_date' => '2026-12-06',
            'issue_reported' => 'Inverter check', 'status' => 'Scheduled',
        ])->assertSessionHasNoErrors()->assertRedirect(route('maintenance.index'));
        $record = \App\Models\MaintenanceRecord::firstOrFail();
        $this->assertNull($record->job_order_id);
        $this->assertEquals($customer->id, $record->customer_id);
        $this->get(route('maintenance.index'))->assertOk()->assertSee('Direct maintenance')->assertSee(route('maintenance.sms', $record));
        $this->get(route('maintenance.sms', $record))->assertOk()->assertSee('Direct maintenance')->assertSee('09123456789');
        $this->assertDatabaseCount('job_orders', 0);
    }

    public function test_maintenance_requires_a_customer_or_job_order(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('maintenance.store'), ['service_date' => '2026-12-06', 'status' => 'Scheduled'])
            ->assertSessionHasErrors('customer_id');
        $this->assertDatabaseCount('maintenance_records', 0);
    }

    public function test_existing_customer_has_assessment_action(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = Customer::create([
            'full_name' => 'Test Customer', 'phone' => '09123456789',
            'address' => 'Test address', 'monthly_bill' => 2500, 'status' => 'Inquiry',
        ]);

        $this->get(route('customers.index'))
            ->assertOk()
            ->assertSee(route('customers.assessment-options', $customer))
            ->assertSee(route('customers.edit', $customer));
        $this->get(route('customers.assessment-options', $customer))
            ->assertOk()->assertSee('Choose an Assessment');
    }

    public function test_invalid_assessment_restores_inputs_for_correction(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = Customer::create([
            'full_name' => 'Test Customer', 'phone' => '09123456789',
            'address' => 'Test address', 'monthly_bill' => 2500, 'status' => 'Inquiry',
        ]);
        $create = route('customers.assessment-create', [$customer, 'ai']);
        $this->from($create)->post(route('assessments.store'), [
            'customer_id' => $customer->id, 'bill_status' => 'Monthly amount only',
            'request_type' => 'New solar installation', 'utility_connected' => '0',
            'backup_required' => '1', 'system_type' => 'Hybrid', 'battery_dod' => '0.90',
            'install_cost_per_kw' => 55000, 'battery_cost_per_kwh' => 30000,
            'appliances' => [
                ['name' => 'Electric fan', 'watts' => '', 'quantity' => '3', 'hours_per_day' => '7', 'is_planned' => '1'],
                ['name' => 'Television', 'watts' => '', 'quantity' => '2', 'hours_per_day' => '4', 'is_planned' => '0'],
            ],
        ])->assertRedirect($create)->assertSessionHasErrors('bill_kwh');

        $this->get($create)->assertOk()
            ->assertSee('Electric fan')->assertSee('Television')
            ->assertSee('value="0" selected>No connection', false)
            ->assertSee('value="1" selected>Yes', false)
            ->assertSee('value="0.90" selected>90%', false)
            ->assertSee('previousAppliances', false);
    }

    public function test_job_stage_is_an_integer_when_database_returns_a_string(): void
    {
        $job = new JobOrder(['current_stage_order' => '7']);
        $this->assertSame(7, $job->current_stage_order);
    }

    public function test_incomplete_costs_cannot_be_quoted_as_zero(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = Customer::create([
            'full_name' => 'Test Customer', 'phone' => '09123456789',
            'address' => 'Test address', 'monthly_bill' => 2500, 'status' => 'Inquiry',
        ]);
        $this->post(route('assessments.store'), [
            'customer_id' => $customer->id, 'bill_status' => 'Monthly amount only',
            'monthly_bill' => 2500, 'provider_rate' => 12.5,
            'request_type' => 'New solar installation', 'utility_connected' => 1,
            'backup_required' => 1, 'system_type' => 'Hybrid',
            'install_cost_per_kw' => 55000, 'battery_cost_per_kwh' => 30000,
        ])->assertSessionHasNoErrors();
        $assessment = SolarAssessment::firstOrFail();
        $this->get(route('quotations.index'))->assertOk()->assertSee('cost estimate incomplete');
        $this->post(route('quotations.store', $assessment))->assertSessionHas('error');
        $this->assertDatabaseCount('quotations', 0);
    }
}
