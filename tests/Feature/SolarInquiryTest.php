<?php

namespace Tests\Feature;

use App\Models\SolarInquiry;
use App\Models\Customer;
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
            'provider' => 'DECORP', 'monthly_bill' => 1210, 'provider_rate' => 12.10,
            'appliances' => ['fan' => ['quantity' => 2, 'hours' => 10]],
            'estimated_total_cost' => 1,
        ];
    }

    public function test_customer_rate_is_recalculated_saved_and_visible_to_admin(): void
    {
        $data = $this->inquiryData();
        $data['provider_rate'] = 12.3456;
        $data['monthly_bill'] = 1234.56;
        $data['estimated_total_cost'] = 1;
        $this->post(route('guide.inquiry'), $data)->assertSessionHasNoErrors();

        $inquiry = SolarInquiry::firstOrFail();
        $this->assertEquals(12.3456, $inquiry->provider_rate);
        $this->assertEquals(100, $inquiry->estimate['bill_monthly_kwh']);
        $this->assertEquals(145, $inquiry->estimate['total_monthly_kwh']);
        $this->assertNotEquals(1, $inquiry->estimate['estimated_total_cost']);
        $this->actingAs(User::factory()->create())->get(route('inquiries.index'))
            ->assertOk()->assertSee('12.3456')->assertSee('145.00 kWh/mo');
    }

    public function test_missing_known_provider_rate_uses_legacy_default_for_inquiry(): void
    {
        $data = $this->inquiryData();
        unset($data['provider_rate']);
        $this->post(route('guide.inquiry'), $data)->assertSessionHasNoErrors();
        $inquiry = SolarInquiry::firstOrFail();
        $this->assertEquals(12.10, $inquiry->provider_rate);
        $this->assertEquals(100, $inquiry->estimate['bill_monthly_kwh']);
    }

    public function test_inquiry_rejects_invalid_rates_and_other_without_rate(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        foreach (['PANELCO', 'DECORP', 'Other'] as $provider) {
            foreach ([0, -1, 1001, 'invalid', 12.34567] as $rate) {
                $data = $this->inquiryData();
                $data['provider'] = $provider;
                $data['provider_rate'] = $rate;
                $this->post(route('guide.inquiry'), $data)->assertSessionHasErrors('provider_rate');
            }
        }
        $data = $this->inquiryData();
        $data['provider'] = 'Other';
        unset($data['provider_rate']);
        $this->post(route('guide.inquiry'), $data)->assertSessionHasErrors('provider_rate');
        $this->assertDatabaseCount('solar_inquiries', 0);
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
        $customer = Customer::firstOrFail();
        $this->assertSame($customer->id, $inquiry->customer_id);
        $this->assertSame('Juan Customer', $customer->full_name);
        $this->assertSame('Inquiry', $customer->status);
        $this->assertSame('DECORP', $customer->electric_provider);

        $this->get(route('inquiries.index'))->assertRedirect(route('login'));
        $this->patch(route('inquiries.review', $inquiry))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create());
        $this->get(route('dashboard'))->assertOk()->assertSee('1 new solar inquiry');
        $this->get(route('inquiries.index'))->assertOk()->assertSee('Juan Customer')
            ->assertSee('09123456789')->assertSee('145.00 kWh/mo')->assertSee('Electric fan');
        $this->get(route('customers.index'))->assertOk()->assertSee('Juan Customer')->assertSee('Not Reviewed');
        $this->patch(route('inquiries.review', $inquiry))->assertSessionHas('success');
        $this->assertSame('Reviewed', $inquiry->fresh()->status);
        $this->get(route('inquiries.index'))->assertOk()->assertSee('0 new');
        $this->get(route('customers.index'))->assertOk()->assertSee('Reviewed')->assertDontSee('Not Reviewed');
        $this->assertSame('Inquiry', $customer->fresh()->status);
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
        $this->assertDatabaseCount('customers', 0);
    }

    public function test_custom_appliances_are_saved_with_the_inquiry_for_admin_review(): void
    {
        $data = $this->inquiryData();
        $data['custom_appliances'] = [['name' => 'Water pump', 'watts' => 200, 'hours' => 5]];
        $this->post(route('guide.inquiry'), $data)->assertSessionHasNoErrors();
        $inquiry = SolarInquiry::firstOrFail();
        $this->assertEquals(75, $inquiry->estimate['appliance_monthly_kwh']);
        $this->assertEquals(175, $inquiry->estimate['total_monthly_kwh']);
        $custom = collect($inquiry->appliances)->firstWhere('name', 'Water pump');
        $this->assertNotNull($custom);
        $this->assertEquals(200, $custom['watts']);
        $this->assertEquals(5, $custom['hours_per_day']);
        $this->assertEquals(1, $custom['quantity']);
        $this->actingAs(User::factory()->create())->get(route('inquiries.index'))->assertOk()
            ->assertSee('Water pump')->assertSee('200 W')->assertSee('5 h/day')->assertSee('175.00 kWh/mo');
    }

    public function test_tampered_custom_appliances_are_rejected_by_inquiry_submission(): void
    {
        $data = $this->inquiryData();
        $data['custom_appliances'] = [['name' => 'Pump', 'watts' => -10, 'hours' => 25]];
        $this->post(route('guide.inquiry'), $data)
            ->assertSessionHasErrors(['custom_appliances.0.watts', 'custom_appliances.0.hours']);
        $this->assertDatabaseCount('solar_inquiries', 0);
    }

    public function test_custom_appliance_is_preserved_when_contact_validation_fails(): void
    {
        $data = $this->inquiryData();
        $data['custom_appliances'] = [['name' => 'Water pump', 'watts' => 200, 'hours' => 5]];
        $query = http_build_query([
            'provider' => $data['provider'], 'monthly_bill' => $data['monthly_bill'],
            'appliances' => $data['appliances'], 'custom_appliances' => $data['custom_appliances'],
        ]);
        $data['full_name'] = '';
        $this->from('/solar-estimate?'.$query)->post(route('guide.inquiry'), $data)
            ->assertSessionHasErrors('full_name')->assertRedirect('/solar-estimate?'.$query);
        $this->get('/solar-estimate?'.$query)->assertOk()->assertSee('Please check your inquiry details')
            ->assertSee('custom_appliances[0][name]', false)->assertSee('Water pump')
            ->assertSee('75.00 kWh/mo');
        $this->assertDatabaseCount('solar_inquiries', 0);
    }

    public function test_system_preferences_are_saved_and_visible_to_admin(): void
    {
        foreach (['Grid Tie', 'Hybrid', 'Off Grid', 'Not sure yet'] as $type) {
            $data = $this->inquiryData();
            $data['system_type'] = $type;
            $this->post(route('guide.inquiry'), $data)->assertSessionHasNoErrors();
            $this->assertSame($type, SolarInquiry::latest('id')->firstOrFail()->system_type);
        }

        $this->actingAs(User::factory()->create());
        $response = $this->get(route('inquiries.index'))->assertOk()
            ->assertSee('Grid-tie baseline cost (excludes battery)');
        foreach (['Grid Tie', 'Hybrid', 'Off Grid', 'Not sure yet'] as $type) {
            $response->assertSee($type);
        }
        $this->get(route('customers.index'))->assertOk()->assertSee('Not Reviewed');
    }

    public function test_missing_and_invalid_system_preferences_are_handled(): void
    {
        $this->post(route('guide.inquiry'), $this->inquiryData())->assertSessionHasNoErrors();
        $this->assertSame('Not sure yet', SolarInquiry::firstOrFail()->system_type);

        $data = $this->inquiryData();
        $data['system_type'] = 'invalid';
        $this->post(route('guide.inquiry'), $data)->assertSessionHasErrors('system_type');
        $this->assertDatabaseCount('solar_inquiries', 1);

        SolarInquiry::firstOrFail()->update(['system_type' => null]);
        $this->actingAs(User::factory()->create())->get(route('inquiries.index'))
            ->assertOk()->assertSee('Not specified');
    }

    public function test_repeated_inquiries_keep_review_and_customer_progress_separate(): void
    {
        $existing = Customer::create(['full_name' => 'Juan Customer', 'phone' => '+639123456789',
            'email' => 'juan@example.com', 'address' => 'Existing address', 'monthly_bill' => 4000, 'status' => 'Approved']);

        $this->post(route('guide.inquiry'), $this->inquiryData())->assertSessionHasNoErrors();
        $this->post(route('guide.inquiry'), $this->inquiryData())->assertSessionHasNoErrors();
        $this->assertDatabaseCount('customers', 1);
        $this->assertCount(2, $existing->solarInquiries);
        $this->assertSame('Existing address', $existing->fresh()->address);
        $this->assertSame('Approved', $existing->fresh()->status);

        $this->actingAs(User::factory()->create());
        $inquiries = $existing->solarInquiries()->orderBy('id')->get();
        $this->patch(route('inquiries.review', $inquiries[0]))->assertSessionHas('success');
        $this->get(route('customers.index'))->assertOk()->assertSee('Not Reviewed')->assertSee('Approved');
        $this->patch(route('inquiries.review', $inquiries[1]))->assertSessionHas('success');
        $this->get(route('customers.index'))->assertOk()->assertSee('Reviewed')->assertDontSee('Not Reviewed')->assertSee('Approved');
        $this->assertSame('Approved', $existing->fresh()->status);
    }

    public function test_conflicting_email_does_not_merge_unrelated_customers_or_lose_the_inquiry(): void
    {
        $existing = Customer::create(['full_name' => 'Another Person', 'phone' => '09999999999',
            'email' => 'juan@example.com', 'address' => 'Existing address', 'monthly_bill' => 0, 'status' => 'Inquiry']);

        $this->post(route('guide.inquiry'), $this->inquiryData())->assertSessionHasNoErrors();
        $inquiry = SolarInquiry::firstOrFail();
        $this->assertNotEquals($existing->id, $inquiry->customer_id);
        $this->assertSame('juan@example.com', $inquiry->email);
        $this->assertNull($inquiry->customer->email);
        $this->assertSame('juan@example.com', $existing->fresh()->email);
        $this->assertDatabaseCount('customers', 2);
    }

    public function test_inquiries_without_email_link_by_unambiguous_name_and_phone(): void
    {
        $data = $this->inquiryData();
        $data['email'] = '';
        $this->post(route('guide.inquiry'), $data)->assertSessionHasNoErrors();
        $data['phone'] = '+63 912 345 6789';
        $this->post(route('guide.inquiry'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseCount('solar_inquiries', 2);
        $this->assertCount(2, Customer::firstOrFail()->solarInquiries);
    }

    public function test_inquiry_phone_lengths_remain_editable_in_customers(): void
    {
        $data = $this->inquiryData();
        $data['phone'] = '+63 (912) 345-6789 ext 1234567';
        $this->post(route('guide.inquiry'), $data)->assertSessionHasNoErrors();
        $customer = Customer::firstOrFail();
        $this->assertSame($data['phone'], $customer->phone);
        $this->actingAs(User::factory()->create())->put(route('customers.update', $customer), [
            'full_name' => $customer->full_name, 'email' => $customer->email, 'phone' => $customer->phone,
            'address' => $customer->address, 'monthly_bill' => $customer->monthly_bill, 'status' => $customer->status,
        ])->assertSessionHasNoErrors();
    }

    public function test_existing_inquiries_are_linked_when_migration_runs(): void
    {
        $migration = require database_path('migrations/2026_12_06_000001_link_solar_inquiries_to_customers.php');
        $migration->down();

        $existing = Customer::create(['full_name' => 'Juan Customer', 'phone' => '09123456789',
            'email' => 'juan@example.com', 'address' => 'Existing address', 'monthly_bill' => 4000, 'status' => 'Approved']);
        $legacy = SolarInquiry::create([
            'full_name' => 'Juan Customer', 'phone' => '09123456789', 'email' => 'juan@example.com',
            'address' => 'Inquiry address', 'provider' => 'DECORP', 'monthly_bill' => 1210,
            'provider_rate' => 12.1, 'estimate' => [], 'appliances' => [], 'status' => 'New',
        ]);
        $unmatched = SolarInquiry::create([
            'full_name' => 'New Customer', 'phone' => '09123456780', 'email' => null,
            'address' => 'Test address', 'provider' => 'PANELCO', 'monthly_bill' => 1250,
            'provider_rate' => 12.5, 'estimate' => [], 'appliances' => [], 'status' => 'Reviewed',
        ]);

        $migration->up();

        $this->assertEquals($existing->id, $legacy->fresh()->customer_id);
        $this->assertNotNull($unmatched->fresh()->customer_id);
        $this->assertSame('New Customer', $unmatched->fresh()->customer->full_name);
        $this->assertSame('Existing address', $existing->fresh()->address);
        $this->assertSame('Approved', $existing->fresh()->status);
        $this->assertDatabaseCount('customers', 2);
    }
}
