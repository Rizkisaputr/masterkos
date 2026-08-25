<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Building;
use App\Models\Company;
use App\Models\Floor;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\SetsCompanyContext;
use Tests\TestCase;

class PaymentAutoContractResolutionTest extends TestCase
{
    use RefreshDatabase, SetsCompanyContext;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->actingAsCompanySuperAdmin();
    }

    public function test_tenant_with_one_active_contract_resolves_contract_property_room_and_outstanding_bills(): void
    {
        $data = $this->paymentData();
        $otherStatus = $this->bill($data, ['status' => 'paid', 'remaining_amount' => 0]);

        $this->getJson(route('payments.tenant-context', $data['tenant']->id))
            ->assertOk()
            ->assertJsonPath('contract.id', $data['contract']->id)
            ->assertJsonPath('property.id', $data['property']->id)
            ->assertJsonPath('room.id', $data['room']->id)
            ->assertJsonCount(1, 'bills')
            ->assertJsonPath('bills.0.id', $data['bill']->id)
            ->assertJsonMissing(['id' => $otherStatus->id]);
    }

    public function test_tenant_without_active_contract_is_rejected(): void
    {
        $tenant = Tenant::factory()->create(['company_id' => $this->testCompany->id]);

        $this->getJson(route('payments.tenant-context', $tenant->id))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tenant_id')
            ->assertJsonPath('errors.tenant_id.0', 'Penghuni ini tidak memiliki kontrak sewa aktif.');
    }

    public function test_tenant_with_multiple_active_contracts_is_rejected_without_guessing(): void
    {
        $data = $this->paymentData();
        $secondRoom = $this->room($data['property']);
        RentalContract::factory()->create([
            'tenant_id' => $data['tenant']->id, 'property_id' => $data['property']->id,
            'room_id' => $secondRoom->id, 'status' => 'active',
        ]);

        $this->getJson(route('payments.tenant-context', $data['tenant']->id))
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.tenant_id.0',
                'Ditemukan lebih dari satu kontrak aktif untuk penghuni ini. Silakan periksa data kontrak.'
            );
    }

    public function test_lookup_never_returns_another_tenant_or_company_bill(): void
    {
        $data = $this->paymentData();
        $sameCompanyOther = $this->paymentData();
        $otherCompany = Company::factory()->create();
        $foreign = $this->paymentData($otherCompany);

        $response = $this->getJson(route('payments.tenant-context', $data['tenant']->id))->assertOk();
        $ids = collect($response->json('bills'))->pluck('id');

        $this->assertEquals([$data['bill']->id], $ids->all());
        $this->assertFalse($ids->contains($sameCompanyOther['bill']->id));
        $this->assertFalse($ids->contains($foreign['bill']->id));
        $this->getJson(route('payments.tenant-context', $foreign['tenant']->id))->assertNotFound();
    }

    public function test_store_re_resolves_context_and_rejects_foreign_or_unrelated_bill(): void
    {
        $data = $this->paymentData();
        $other = $this->paymentData();
        $method = PaymentMethod::factory()->create(['company_id' => $this->testCompany->id, 'is_active' => true]);

        $this->post(route('payments.store'), [
            'tenant_id' => $data['tenant']->id,
            'bill_id' => $other['bill']->id,
            'payment_method_id' => $method->id,
            'payment_date' => now()->toDateString(),
            'amount' => 100000,
        ])->assertSessionHasErrors('bill_id');
        $this->assertDatabaseCount('payments', 0);

        $foreign = $this->paymentData(Company::factory()->create());
        $this->post(route('payments.store'), [
            'tenant_id' => $data['tenant']->id,
            'bill_id' => $foreign['bill']->id,
            'payment_method_id' => $method->id,
            'payment_date' => now()->toDateString(),
            'amount' => 100000,
        ])->assertSessionHasErrors('bill_id');
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_payment_amount_and_company_payment_method_are_revalidated(): void
    {
        $data = $this->paymentData();
        $method = PaymentMethod::factory()->create(['company_id' => $this->testCompany->id, 'is_active' => true]);
        $foreignMethod = PaymentMethod::factory()->create(['company_id' => Company::factory()->create()->id]);

        $base = [
            'tenant_id' => $data['tenant']->id, 'bill_id' => $data['bill']->id,
            'payment_date' => now()->toDateString(),
        ];
        $this->post(route('payments.store'), $base + [
            'payment_method_id' => $method->id, 'amount' => 800001,
        ])->assertSessionHasErrors('amount');
        $this->post(route('payments.store'), $base + [
            'payment_method_id' => $foreignMethod->id, 'amount' => 100000,
        ])->assertSessionHasErrors('payment_method_id');
    }

    public function test_valid_payment_flow_works_and_edit_locks_relationship_fields(): void
    {
        $data = $this->paymentData();
        $method = PaymentMethod::factory()->create(['company_id' => $this->testCompany->id, 'is_active' => true]);

        $this->post(route('payments.store'), [
            'tenant_id' => $data['tenant']->id, 'bill_id' => $data['bill']->id,
            'payment_method_id' => $method->id, 'payment_date' => now()->toDateString(),
            'amount' => 300000,
        ])->assertRedirect(route('payments.index'));

        $payment = Payment::query()->firstOrFail();
        $other = $this->paymentData();
        $this->get(route('payments.edit', $payment->id))->assertInertia(fn (Assert $page) => $page
            ->component('Payments/Edit')
            ->where('paymentContext.tenant.id', $data['tenant']->id)
            ->where('paymentContext.contract.id', $data['contract']->id)
            ->where('paymentContext.property.id', $data['property']->id)
            ->where('paymentContext.room.id', $data['room']->id)
            ->missing('bills'));

        $this->put(route('payments.update', $payment->id), [
            'tenant_id' => $other['tenant']->id,
            'bill_id' => $other['bill']->id,
            'payment_method_id' => $method->id,
            'payment_date' => now()->toDateString(),
            'amount' => 250000,
        ])->assertRedirect(route('payments.index'));

        $payment->refresh();
        $this->assertSame($data['tenant']->id, $payment->tenant_id);
        $this->assertSame($data['bill']->id, $payment->bill_id);
        $this->assertSame('250000.00', $payment->amount);
    }

    private function paymentData(?Company $company = null): array
    {
        $company ??= $this->testCompany;
        $property = Property::factory()->create(['company_id' => $company->id]);
        $room = $this->room($property);
        $tenant = Tenant::factory()->create(['company_id' => $company->id, 'status' => 'active']);
        $contract = RentalContract::factory()->create([
            'tenant_id' => $tenant->id, 'property_id' => $property->id,
            'room_id' => $room->id, 'status' => 'active',
        ]);
        $bill = $this->bill(compact('tenant', 'contract', 'property', 'room'));

        return compact('company', 'property', 'room', 'tenant', 'contract', 'bill');
    }

    private function room(Property $property): Room
    {
        $building = Building::factory()->create(['property_id' => $property->id]);
        $floor = Floor::factory()->create(['building_id' => $building->id]);
        $roomType = RoomType::factory()->create(['company_id' => $property->company_id]);
        return Room::factory()->create([
            'property_id' => $property->id, 'building_id' => $building->id,
            'floor_id' => $floor->id, 'room_type_id' => $roomType->id,
        ]);
    }

    private function bill(array $data, array $overrides = []): Bill
    {
        return Bill::factory()->create(array_merge([
            'tenant_id' => $data['tenant']->id, 'rental_contract_id' => $data['contract']->id,
            'property_id' => $data['property']->id, 'room_id' => $data['room']->id,
            'status' => 'unpaid', 'subtotal' => 800000, 'total_amount' => 800000,
            'paid_amount' => 0, 'remaining_amount' => 800000,
        ], $overrides));
    }
}
