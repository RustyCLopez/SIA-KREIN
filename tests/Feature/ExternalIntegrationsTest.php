<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\JobOrder;
use App\Models\MaintenanceRecord;
use App\Models\Quotation;
use App\Models\SolarAssessment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExternalIntegrationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_ai_assistance_uses_groq_and_returns_the_recommendation(): void
    {
        config(['services.ai_assistance_provider' => 'groq', 'services.groq.key' => 'test-groq-key', 'services.groq.model' => 'openai/gpt-oss-20b']);
        Http::fake(['api.groq.com/*' => Http::response(['choices' => [['message' => ['content' => 'Verify the appliance wattage.']]]], 200)]);
        $this->actingAs(User::factory()->create())->postJson(route('assessments.ai-assistance'), [
            'monthly_bill' => 2500, 'appliances' => [['name' => 'Fan', 'quantity' => 1, 'hours_per_day' => 8]],
        ])->assertOk()->assertJsonPath('recommendation', 'Verify the appliance wattage.');
        Http::assertSent(fn ($request) => $request->url() === 'https://api.groq.com/openai/v1/chat/completions'
            && $request->hasHeader('Authorization', 'Bearer test-groq-key')
            && $request['model'] === 'openai/gpt-oss-20b'
            && str_contains($request['messages'][1]['content'], 'Fan'));
    }

    public function test_groq_failure_does_not_expose_provider_details(): void
    {
        config(['services.ai_assistance_provider' => 'groq', 'services.groq.key' => 'test-groq-key', 'services.groq.model' => 'openai/gpt-oss-20b']);
        Http::fake(['api.groq.com/*' => Http::response(['error' => ['message' => 'sensitive provider error']], 401)]);
        $this->actingAs(User::factory()->create())->postJson(route('assessments.ai-assistance'), [])
            ->assertStatus(503)->assertDontSee('sensitive provider error')
            ->assertJsonPath('message', 'Groq rejected the API key. Check GROQ_API_KEY in the server configuration.');
    }

    public function test_ai_assistance_can_use_gemini_without_exposing_its_key_in_the_url(): void
    {
        config(['services.ai_assistance_provider' => 'gemini', 'services.gemini.key' => 'test-gemini-key', 'services.gemini.model' => 'gemini-3.8-flash']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'Verify the appliance wattage.']]]]]], 200)]);
        $this->actingAs(User::factory()->create())->postJson(route('assessments.ai-assistance'), ['monthly_bill' => 2500])
            ->assertOk()->assertJsonPath('recommendation', 'Verify the appliance wattage.');
        Http::assertSent(fn ($request) => $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.8-flash:generateContent'
            && $request->hasHeader('x-goog-api-key', 'test-gemini-key'));
    }

    public function test_ai_assistance_reports_connection_failure_without_exposing_details(): void
    {
        config(['services.ai_assistance_provider' => 'gemini', 'services.gemini.key' => 'test-gemini-key', 'services.gemini.model' => 'test-model']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::failedConnection('private network details')]);

        $this->actingAs(User::factory()->create())->postJson(route('assessments.ai-assistance'), [])
            ->assertStatus(503)
            ->assertJsonPath('message', 'Could not connect to the AI provider. Check the server internet connection and try again.')
            ->assertDontSee('private network details');
    }

    public function test_maintenance_sms_requires_admin_and_is_sent_only_after_explicit_submit(): void
    {
        config(['services.philsms.token' => 'test-sms-token', 'services.philsms.sender_id' => 'SolarManage']);
        Http::fake(['app.philsms.com/*' => Http::response(['status' => 'success'], 200)]);
        $record = $this->maintenanceRecord('09171234567');
        $record->update(['next_service_date' => '2027-01-05']);
        $this->post(route('maintenance.sms.send', $record), ['message' => 'Service update'])->assertRedirect(route('login'));
        Http::assertNothingSent();
        $this->actingAs(User::factory()->create())->get(route('maintenance.sms', $record))
            ->assertOk()->assertSee('09171234567')->assertSee('solar maintenance service')->assertSee('Next service: Jan 05, 2027')->assertSee('Send SMS');
        $this->get(route('maintenance.index'))
            ->assertOk()->assertSee('Maintenance history and SMS')->assertSee(route('maintenance.sms', $record));
        Http::assertNothingSent();
        $this->post(route('maintenance.sms.send', $record), ['message' => 'Service update'])
            ->assertRedirect(route('maintenance.index'))->assertSessionHas('success');
        Http::assertSent(fn ($request) => $request->url() === 'https://app.philsms.com/api/v3/sms/send'
            && $request->hasHeader('Authorization', 'Bearer test-sms-token')
            && $request['recipient'] === '639171234567' && $request['message'] === 'Service update'
            && $request['sender_id'] === 'SolarManage');
    }

    public function test_sms_rejects_invalid_phone_and_provider_errors(): void
    {
        config(['services.philsms.token' => 'test-sms-token', 'services.philsms.sender_id' => 'SolarManage']);
        Http::fake(['app.philsms.com/*' => Http::response(['status' => 'error'], 200)]);
        $this->actingAs(User::factory()->create());
        $invalid = $this->maintenanceRecord('12345');
        $this->from(route('maintenance.sms', $invalid))->post(route('maintenance.sms.send', $invalid), ['message' => 'Service update'])->assertSessionHas('error');
        Http::assertNothingSent();
        $invalid->customer->update(['phone' => '+639171234567']);
        $this->from(route('maintenance.sms', $invalid))->post(route('maintenance.sms.send', $invalid), ['message' => 'Service update'])->assertSessionHas('error');
        Http::assertSentCount(1);
    }

    public function test_sms_connection_failure_does_not_report_delivery(): void
    {
        config(['services.philsms.token' => 'test-sms-token', 'services.philsms.sender_id' => 'SolarManage']);
        Http::fake(['app.philsms.com/*' => Http::failedConnection()]);
        $record = $this->maintenanceRecord('09171234567');
        $this->actingAs(User::factory()->create())->from(route('maintenance.sms', $record))
            ->post(route('maintenance.sms.send', $record), ['message' => 'Service update'])
            ->assertSessionHas('error', 'Could not confirm whether PhilSMS received the message. Check your PhilSMS dashboard before retrying.');
    }

    private function maintenanceRecord(string $phone): MaintenanceRecord
    {
        $customer = Customer::create(['full_name' => 'Test Customer', 'phone' => $phone, 'address' => 'Test address', 'monthly_bill' => 2000, 'status' => 'Inquiry']);
        $assessment = SolarAssessment::create(['customer_id' => $customer->id, 'bill_status' => 'Monthly amount only', 'monthly_bill' => 2000, 'provider_rate' => 12.5, 'request_type' => 'New solar installation', 'utility_connected' => true, 'backup_required' => false, 'system_type' => 'Grid Tie', 'daily_kwh' => 5, 'recommended_kw' => 1.5, 'battery_kwh' => 0, 'estimated_monthly_savings' => 1000, 'estimated_system_cost' => 100000, 'estimated_battery_cost' => 0, 'estimated_total_cost' => 100000, 'status' => 'Completed']);
        $quote = Quotation::create(['customer_id' => $customer->id, 'solar_assessment_id' => $assessment->id, 'quotation_number' => 'QT-TEST', 'system_cost' => 100000, 'battery_cost' => 0, 'other_cost' => 0, 'total_amount' => 100000, 'status' => 'Approved']);
        $job = JobOrder::create(['quotation_id' => $quote->id, 'customer_id' => $customer->id, 'job_number' => 'JO-TEST', 'site_address' => 'Test address', 'system_kw' => 1.5, 'status' => 'Completed', 'current_stage_order' => 12]);
        return MaintenanceRecord::create(['job_order_id' => $job->id, 'customer_id' => $customer->id, 'service_date' => '2026-12-05', 'status' => 'Scheduled']);
    }
}
