<?php

namespace Tests\Feature;

use App\Enums\ReminderMilestone;
use App\Models\Bill;
use App\Models\BillReminderEvent;
use App\Models\Building;
use App\Models\Company;
use App\Models\CompanyFeatureOverride;
use App\Models\CompanyPlanAssignment;
use App\Models\Feature;
use App\Models\Floor;
use App\Models\Plan;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use App\Models\User;
use App\Services\BillingScheduleCalculator;
use App\Services\BillService;
use App\Services\TenantBillReminderService;
use Carbon\CarbonImmutable;
use Database\Seeders\SaasFeaturePlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class TenantBillingReminderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SaasFeaturePlanSeeder::class);
    }

    public function test_cycle_mapping_supports_monthly_quarterly_semiannual_annual_and_n_months(): void
    {
        $calculator = app(BillingScheduleCalculator::class);
        foreach (['monthly' => 1, 'quarterly' => 3, 'semiannual' => 6, 'annual' => 12] as $cycle => $months) {
            $contract = new RentalContract(['rental_cycle' => $cycle]);
            $this->assertSame($months, $calculator->intervalMonths($contract));
        }
        $this->assertSame(5, $calculator->intervalMonths(new RentalContract([
            'rental_cycle' => 'monthly', 'billing_interval_months' => 5,
        ])));
    }

    public function test_anchor_clamps_month_end_without_drift_and_supports_leap_year(): void
    {
        $calculator = app(BillingScheduleCalculator::class);
        $february = $calculator->advance('2026-01-31', '2026-01-31', 1);
        $march = $calculator->advance('2026-01-31', $february, 1);
        $leapFebruary = $calculator->advance('2024-01-31', '2024-01-31', 1);

        $this->assertSame('2026-02-28', $february->toDateString());
        $this->assertSame('2026-03-31', $march->toDateString());
        $this->assertSame('2024-02-29', $leapFebruary->toDateString());
    }

    public function test_generator_uses_each_contract_schedule_advances_atomically_and_is_idempotent(): void
    {
        $a = $this->billingData(['next_due_date' => '2026-09-05', 'billing_interval_months' => 1]);
        $b = $this->billingData(['billing_anchor_date' => '2026-01-17', 'next_due_date' => '2026-09-17', 'billing_interval_months' => 3]);
        $service = app(BillService::class);

        $firstA = $service->generateForCompany($a['company'], CarbonImmutable::parse('2026-08-29', 'Asia/Jakarta'));
        $firstB = $service->generateForCompany($b['company'], CarbonImmutable::parse('2026-09-10', 'Asia/Jakarta'));
        $secondA = $service->generateForCompany($a['company'], CarbonImmutable::parse('2026-08-29', 'Asia/Jakarta'));

        $this->assertCount(1, $firstA['generated']);
        $this->assertCount(1, $firstB['generated']);
        $this->assertCount(0, $secondA['generated']);
        $this->assertSame('2026-10-05', $a['contract']->fresh()->next_due_date->toDateString());
        $this->assertSame('2026-12-17', $b['contract']->fresh()->next_due_date->toDateString());
        $this->assertDatabaseCount('bills', 2);
    }

    public function test_annual_schedule_advances_one_year(): void
    {
        $data = $this->billingData([
            'rental_cycle' => 'annual', 'billing_interval_months' => 12,
            'billing_anchor_date' => '2026-01-12', 'next_due_date' => '2027-01-12',
        ]);

        app(BillService::class)->generateForCompany($data['company'], CarbonImmutable::parse('2027-01-05', 'Asia/Jakarta'));

        $this->assertSame('2028-01-12', $data['contract']->fresh()->next_due_date->toDateString());
        $this->assertDatabaseHas('bills', ['rental_contract_id' => $data['contract']->id, 'due_date' => '2027-01-12']);
    }

    public function test_incomplete_schedule_is_reported_and_skipped_without_guessing(): void
    {
        $data = $this->billingData(['billing_anchor_date' => null, 'billing_interval_months' => null, 'next_due_date' => null]);
        $result = app(BillService::class)->generateForCompany($data['company'], CarbonImmutable::parse('2026-09-01', 'Asia/Jakarta'));

        $this->assertSame([$data['contract']->id], $result['unresolved']);
        $this->assertDatabaseMissing('bills', ['rental_contract_id' => $data['contract']->id]);
        $this->assertNull($data['contract']->fresh()->next_due_date);

        $missingInterval = $this->billingData(['billing_interval_months' => null]);
        $second = app(BillService::class)->generateForCompany($missingInterval['company'], CarbonImmutable::parse('2026-10-01', 'Asia/Jakarta'));
        $this->assertSame([$missingInterval['contract']->id], $second['unresolved']);
    }

    public function test_next_due_date_does_not_advance_when_bill_creation_fails(): void
    {
        $data = $this->billingData(['next_due_date' => '2026-09-05']);
        Event::listen('eloquent.creating: '.Bill::class, fn () => throw new \RuntimeException('simulated failure'));

        try {
            app(BillService::class)->generateForCompany($data['company'], CarbonImmutable::parse('2026-08-29', 'Asia/Jakarta'));
            $this->fail('Expected bill creation failure.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('simulated failure', $exception->getMessage());
        }

        $this->assertSame('2026-09-05', $data['contract']->fresh()->next_due_date->toDateString());
    }

    public function test_all_five_reminder_milestones_use_remaining_amount_and_are_idempotent(): void
    {
        $data = $this->billingData();
        $businessDate = CarbonImmutable::parse('2026-09-01', 'Asia/Jakarta');
        foreach ([7, 3, 1, 0, -1] as $offset) {
            Bill::factory()->create([
                'tenant_id' => $data['tenant']->id, 'rental_contract_id' => $data['contract']->id,
                'property_id' => $data['property']->id, 'room_id' => $data['room']->id,
                'billing_period_start' => $businessDate->addDays($offset)->toDateString(),
                'billing_period_end' => $businessDate->addDays($offset + 1)->toDateString(),
                'bill_date' => '2026-08-01', 'due_date' => $businessDate->addDays($offset)->toDateString(),
                'subtotal' => 1500000, 'total_amount' => 1500000, 'paid_amount' => 300000,
                'remaining_amount' => 1200000, 'status' => $offset < 0 ? 'overdue' : 'partial',
            ]);
        }

        $service = app(TenantBillReminderService::class);
        $first = $service->generateForCompany($data['company'], $businessDate);
        $second = $service->generateForCompany($data['company'], $businessDate);

        $this->assertSame(5, $first['sent']);
        $this->assertSame(5, $second['duplicate']);
        $this->assertDatabaseCount('bill_reminder_events', 5);
        $this->assertDatabaseCount('notifications', 5);
        $this->assertEqualsCanonicalizing(
            array_column(ReminderMilestone::cases(), 'value'),
            BillReminderEvent::query()->pluck('milestone')->map(fn ($value) => $value->value)->all()
        );
        $payload = $data['user']->notifications()->first()->data;
        $this->assertSame('1200000.00', $payload['remaining_amount']);
        $this->assertStringContainsString('Rp1.200.000', $payload['message']);
        $this->assertStringStartsWith('/saya/tagihan/', $payload['portal_url']);
    }

    public function test_ineligible_bills_and_access_states_do_not_create_reminders(): void
    {
        foreach (['paid', 'cancelled'] as $status) {
            $data = $this->billingData();
            $this->makeDueBill($data, $status);
            app(TenantBillReminderService::class)->generateForCompany($data['company'], CarbonImmutable::parse('2026-09-01', 'Asia/Jakarta'));
        }

        $inactive = $this->billingData();
        $inactive['user']->update(['is_active' => false]);
        $this->makeDueBill($inactive);
        app(TenantBillReminderService::class)->generateForCompany($inactive['company'], CarbonImmutable::parse('2026-09-01', 'Asia/Jakarta'));

        $deactivated = $this->billingData();
        $deactivated['tenant']->update(['portal_access_status' => 'deactivated']);
        $this->makeDueBill($deactivated);
        app(TenantBillReminderService::class)->generateForCompany($deactivated['company'], CarbonImmutable::parse('2026-09-01', 'Asia/Jakarta'));

        $this->assertDatabaseCount('bill_reminder_events', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_company_suspension_and_feature_override_off_skip_reminders(): void
    {
        $suspended = $this->billingData();
        $this->makeDueBill($suspended);
        $suspended['company']->update(['status' => 'suspended']);
        app(TenantBillReminderService::class)->generateForCompany($suspended['company']->fresh(), CarbonImmutable::parse('2026-09-01', 'Asia/Jakarta'));

        $off = $this->billingData();
        $this->makeDueBill($off);
        CompanyFeatureOverride::create([
            'company_id' => $off['company']->id,
            'feature_id' => Feature::where('key', 'tenant_portal')->value('id'),
            'enabled' => false,
        ]);
        app(TenantBillReminderService::class)->generateForCompany($off['company'], CarbonImmutable::parse('2026-09-01', 'Asia/Jakarta'));

        $this->assertDatabaseCount('bill_reminder_events', 0);
    }

    public function test_due_date_change_cancels_only_unsent_old_events(): void
    {
        $data = $this->billingData();
        $bill = $this->makeDueBill($data);
        BillReminderEvent::create([
            'company_id' => $data['company']->id, 'tenant_id' => $data['tenant']->id,
            'user_id' => $data['user']->id, 'bill_id' => $bill->id, 'due_date' => '2026-09-01',
            'milestone' => 'due_today', 'channel' => 'database', 'status' => 'pending',
            'idempotency_key' => 'pending-old-date',
        ]);

        $this->actingAs($data['user']);
        $context = app(\App\Services\CompanyContext::class);
        $data['user']->companies()->attach($data['company']->id, [
            'membership_type' => 'operator', 'status' => 'active', 'is_default' => true,
        ]);
        $context->set($data['user'], $data['company']);
        app(BillService::class)->update($bill->id, array_merge($bill->only([
            'tenant_id', 'rental_contract_id', 'property_id', 'room_id', 'billing_period_start',
            'billing_period_end', 'bill_date', 'subtotal', 'discount', 'late_fee', 'paid_amount', 'status',
        ]), ['due_date' => '2026-09-02']));

        $this->assertDatabaseHas('bill_reminder_events', [
            'idempotency_key' => 'pending-old-date', 'status' => 'cancelled',
        ]);
        $this->assertSame('2026-09-02', $bill->fresh()->due_date->toDateString());
    }

    private function billingData(array $contractOverrides = []): array
    {
        $company = Company::factory()->create(['timezone' => 'Asia/Jakarta', 'status' => 'active']);
        CompanyPlanAssignment::create([
            'company_id' => $company->id,
            'plan_id' => Plan::where('key', 'premium')->value('id'),
            'status' => 'active', 'starts_at' => now()->subDay(),
        ]);
        $property = Property::factory()->create(['company_id' => $company->id]);
        $building = Building::factory()->create(['property_id' => $property->id]);
        $floor = Floor::factory()->create(['building_id' => $building->id]);
        $roomType = RoomType::factory()->create(['company_id' => $company->id]);
        $room = Room::factory()->create([
            'property_id' => $property->id, 'building_id' => $building->id,
            'floor_id' => $floor->id, 'room_type_id' => $roomType->id,
        ]);
        $user = User::factory()->create(['is_active' => true]);
        $tenant = Tenant::factory()->create([
            'company_id' => $company->id, 'user_id' => $user->id,
            'status' => 'active', 'portal_access_status' => 'active', 'portal_activated_at' => now(),
        ]);
        $contract = RentalContract::factory()->create(array_merge([
            'tenant_id' => $tenant->id, 'property_id' => $property->id, 'room_id' => $room->id,
            'status' => 'active', 'rental_cycle' => 'monthly', 'rental_price' => 1200000,
            'billing_anchor_date' => '2026-01-05', 'billing_interval_months' => 1,
            'next_due_date' => '2026-10-05',
        ], $contractOverrides));

        return compact('company', 'property', 'room', 'user', 'tenant', 'contract');
    }

    private function makeDueBill(array $data, string $status = 'unpaid'): Bill
    {
        return Bill::factory()->create([
            'tenant_id' => $data['tenant']->id, 'rental_contract_id' => $data['contract']->id,
            'property_id' => $data['property']->id, 'room_id' => $data['room']->id,
            'billing_period_start' => '2026-09-01', 'billing_period_end' => '2026-09-30',
            'bill_date' => '2026-08-25', 'due_date' => '2026-09-01',
            'subtotal' => 1200000, 'total_amount' => 1200000, 'remaining_amount' => 1200000,
            'status' => $status,
        ]);
    }
}
