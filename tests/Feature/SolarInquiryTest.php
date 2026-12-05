<?php

namespace Tests\Feature;

use App\Models\SolarInquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SolarInquiryTest extends TestCase
{
    use RefreshDatabase;

    private function inquiryData(): array
    {
        return [
            'full_name' => 'Juan Customer', 'phone' => '09123456789',
            'email' => 'juan@example.com', 'address' => 'Test address',
            'message' => 'I am interested in solar.',
            'provider' => 'DECORP', 'monthly_bill' => 1210, 'provider_rate' => 1,
            'appliances' => ['fan' => ['quantity' => 2, 'hours' => 10]],
            'estimated_total_cost' => 1,
        ];
    }

    public function test_guest_can_submit_inquiry_and_admin_can_review_it(): void
    {
        $this->get('/solar-estimate?provider=DECORP&monthly_bill=1210')
            ->assertOk()->assertSee('Inquire about solar')->assertSee('Send solar inquiry');
        $this->post(route('guide.inquiry'), $this->inquiryData())
            ->assertSessionHasNoErrors()->assertRedirect(route('guide.inquiry-sent'));
        $this->get(route('guide.inquiry-sent'))->assertOk()->assertSee('Inquiry received');

        $inquiry = SolarInquiry::firstOrFail();
        $this->assertSame('New', $inquiry->status);
        $this->assertEquals(12.10, $inquiry->provider_rate);
        $this->assertEquals(100, $inquiry->estimate['bill_monthly_kwh']);
        $this->assertEquals(45, $inquiry->estimate['appliance_monthly_kwh']);
        $this->assertNotEquals(1, $inquiry->estimate['estimated_total_cost']);
        $this->assertSame('Electric fan', $inquiry->appliances[0]['name']);

        $this->get(route('inquiries.index'))->assertRedirect(route('login'));
        $this->patch(route('inquiries.review', $inquiry))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create());
        $this->get(route('dashboard'))->assertOk()->assertSee('1 new solar inquiry');
        $this->get(route('inquiries.index'))->assertOk()->assertSee('Juan Customer')
            ->assertSee('09123456789')->assertSee('145.00 kWh/mo')->assertSee('Electric fan');
        $this->patch(route('inquiries.review', $inquiry))->assertSessionHas('success');
        $this->assertSame('Reviewed', $inquiry->fresh()->status);
        $this->get(route('inquiries.index'))->assertOk()->assertSee('0 new');
    }

    public function test_inquiry_requires_contact_details_and_valid_estimate(): void
    {
        $data = $this->inquiryData();
        $data['full_name'] = '';
        $data['monthly_bill'] = -1;
        $this->from('/solar-estimate?provider=DECORP&monthly_bill=1210')
            ->post(route('guide.inquiry'), $data)
            ->assertSessionHasErrors(['full_name', 'monthly_bill']);
        $this->assertDatabaseCount('solar_inquiries', 0);
    }
}
