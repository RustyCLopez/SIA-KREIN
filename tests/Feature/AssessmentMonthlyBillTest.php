<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\SolarAssessment;
use App\Models\SolarInquiry;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessmentMonthlyBillTest extends TestCase
{
    use RefreshDatabase;

    private function customer(float $bill): Customer
    {
        return Customer::create([
            'full_name' => 'Test Customer', 'phone' => '09123456789',
            'address' => 'Test address', 'monthly_bill' => $bill, 'status' => 'Inquiry',
        ]);
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return new DOMXPath($document);
    }

    private function inquiry(Customer $customer, float $bill, string $createdAt): SolarInquiry
    {
        $inquiry = SolarInquiry::create([
            'customer_id' => $customer->id,
            'full_name' => $customer->full_name,
            'phone' => $customer->phone,
            'address' => $customer->address,
            'provider' => 'DECORP',
            'monthly_bill' => $bill,
            'provider_rate' => 12.10,
            'estimate' => [],
            'appliances' => [],
        ]);
        $inquiry->forceFill(['created_at' => $createdAt])->save();

        return $inquiry;
    }

    public function test_latest_inquiry_bill_is_prefilled_in_both_assessment_modes(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = $this->customer(2500);
        $this->inquiry($customer, 3100, '2026-01-02 10:00:00');
        $this->inquiry($customer, 3200, '2026-01-02 10:00:00');
        $this->inquiry($customer, 2900, '2026-01-01 10:00:00');

        foreach (['regular', 'ai'] as $mode) {
            $response = $this->get(route('customers.assessment-create', [$customer, $mode]))->assertOk();
            $inputs = $this->xpath($response->getContent())->query('//input[@name="monthly_bill"]');
            $this->assertSame('3200.00', $inputs->item(0)->getAttribute('value'));
        }
    }

    public function test_general_customer_options_use_their_latest_inquiry_bill_or_customer_bill(): void
    {
        $this->actingAs(User::factory()->create());
        $withInquiry = $this->customer(2500);
        $withoutInquiry = $this->customer(4300);
        $this->inquiry($withInquiry, 3100, '2026-01-01 10:00:00');
        $this->inquiry($withInquiry, 4200.75, '2026-01-02 10:00:00');

        $response = $this->get(route('assessments.create'))->assertOk();
        $xpath = $this->xpath($response->getContent());
        foreach ([[$withInquiry, '4200.75'], [$withoutInquiry, '4300.00']] as [$customer, $bill]) {
            $options = $xpath->query('//select[@name="customer_id"]/option[@value="'.$customer->id.'"]');
            $this->assertCount(1, $options);
            $this->assertSame($bill, $options->item(0)->getAttribute('data-monthly-bill'));
        }
    }

    public function test_general_assessment_validation_preserves_the_selected_customer_and_edited_bill(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = $this->customer(2500);
        $this->inquiry($customer, 4200, '2026-01-02 10:00:00');

        foreach (['3400.50', ''] as $editedBill) {
            $url = route('assessments.create');
            $this->from($url)->post(route('assessments.store'), [
                'customer_id' => $customer->id,
                'monthly_bill' => $editedBill,
            ])->assertSessionHasErrors(['bill_status'])->assertRedirect($url);

            $xpath = $this->xpath($this->get($url)->assertOk()->getContent());
            $option = $xpath->query('//select[@name="customer_id"]/option[@value="'.$customer->id.'"]')->item(0);
            $this->assertTrue($option->hasAttribute('selected'));
            $this->assertSame($editedBill, $xpath->query('//input[@name="monthly_bill"]')->item(0)->getAttribute('value'));
        }
    }

    public function test_customer_bill_is_prefilled_and_editable_in_both_assessment_modes(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = $this->customer(2500.75);

        foreach (['regular', 'ai'] as $mode) {
            $response = $this->get(route('customers.assessment-create', [$customer, $mode]))->assertOk();
            $inputs = $this->xpath($response->getContent())->query('//input[@name="monthly_bill"]');
            $this->assertCount(1, $inputs);
            $this->assertSame('2500.75', $inputs->item(0)->getAttribute('value'));
            $this->assertFalse($inputs->item(0)->hasAttribute('readonly'));
            $this->assertFalse($inputs->item(0)->hasAttribute('disabled'));
        }
    }

    public function test_zero_bill_does_not_prefill_an_invalid_amount(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = $this->customer(0);

        foreach (['regular', 'ai'] as $mode) {
            $response = $this->get(route('customers.assessment-create', [$customer, $mode]))->assertOk();
            $inputs = $this->xpath($response->getContent())->query('//input[@name="monthly_bill"]');
            $this->assertSame('', $inputs->item(0)->getAttribute('value'));
        }
    }

    public function test_validation_error_preserves_edited_or_cleared_monthly_bill(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = $this->customer(2500);
        $this->inquiry($customer, 4200, '2026-01-02 10:00:00');

        foreach (['regular', 'ai'] as $mode) {
            foreach (['3400.50', ''] as $editedBill) {
                $url = route('customers.assessment-create', [$customer, $mode]);
                $this->from($url)->post(route('assessments.store'), [
                    'customer_id' => $customer->id,
                    'monthly_bill' => $editedBill,
                    // Missing required fields intentionally trigger validation.
                ])->assertSessionHasErrors(['bill_status'])->assertRedirect($url);

                $response = $this->get($url)->assertOk();
                $inputs = $this->xpath($response->getContent())->query('//input[@name="monthly_bill"]');
                $this->assertSame($editedBill, $inputs->item(0)->getAttribute('value'));
            }
        }
    }

    public function test_an_edited_bill_is_saved_as_the_assessment_amount(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = $this->customer(2500);

        foreach (['regular', 'ai'] as $mode) {
            $this->post(route('assessments.store'), [
                'customer_id' => $customer->id, 'assessment_mode' => $mode,
                'bill_status' => 'Actual bill available', 'monthly_bill' => 3400.50,
                'bill_kwh' => 200, 'provider_rate' => 12.5,
                'request_type' => 'New solar installation', 'utility_connected' => 1,
                'backup_required' => 0, 'system_type' => 'AI Recommended',
                'install_cost_per_kw' => 55000, 'battery_cost_per_kwh' => 30000,
            ])->assertSessionHasNoErrors()->assertRedirect(route('assessments.index'));
        }

        $this->assertSame(['3400.50', '3400.50'], SolarAssessment::orderBy('id')->pluck('monthly_bill')->all());
        $this->assertSame('2500.00', $customer->fresh()->monthly_bill);
    }

    public function test_general_assessment_customer_options_contain_their_own_bills(): void
    {
        $this->actingAs(User::factory()->create());
        $first = $this->customer(2500.75);
        $second = $this->customer(4300);
        $withoutBill = $this->customer(0);

        $response = $this->get(route('assessments.create'))->assertOk();
        $xpath = $this->xpath($response->getContent());

        foreach ([[$first, '2500.75'], [$second, '4300.00'], [$withoutBill, '']] as [$customer, $bill]) {
            $options = $xpath->query('//select[@name="customer_id"]/option[@value="'.$customer->id.'"]');
            $this->assertCount(1, $options);
            $this->assertSame($bill, $options->item(0)->getAttribute('data-monthly-bill'));
        }
        $inputs = $xpath->query('//input[@name="monthly_bill"]');
        $this->assertSame('', $inputs->item(0)->getAttribute('value'));
    }
}
