<?php

namespace Tests\Feature;

use App\Models\Bill;
use App\Models\Deposit;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Property;
use App\Models\RentalContract;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialManagementTest extends TestCase
{
    use RefreshDatabase, \Tests\Concerns\SetsCompanyContext;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->actingAsCompanySuperAdmin();
    }

    public function test_bill_index_page_loads(): void
    {
        Bill::factory()->count(3)->create();
        $response = $this->get(route('bills.index'));
        $response->assertOk();
    }

    public function test_bill_can_be_created(): void
    {
        $contract = RentalContract::factory()->create([
            'billing_anchor_date' => now()->addDays(7)->toDateString(),
            'billing_interval_months' => 1,
            'next_due_date' => now()->addDays(7)->toDateString(),
        ]);
        $response = $this->post(route('bills.store'), [
            'tenant_id' => $contract->tenant_id,
            'subtotal' => 1000000,
            'discount' => 0,
            'late_fee' => 0,
            'status' => 'draft',
        ]);
        $response->assertRedirect(route('bills.index'));
        $this->assertDatabaseCount('bills', 1);
        $this->assertDatabaseHas('bills', [
            'tenant_id' => $contract->tenant_id,
            'rental_contract_id' => $contract->id,
            'property_id' => $contract->property_id,
            'room_id' => $contract->room_id,
            'due_date' => now()->addDays(7)->toDateString(),
        ]);
    }

    public function test_bill_tenant_context_auto_resolves_schedule_and_rejects_ambiguous_contract(): void
    {
        $dueDate = now()->addDays(7)->toDateString();
        $contract = RentalContract::factory()->create([
            'billing_anchor_date' => $dueDate,
            'billing_interval_months' => 1,
            'next_due_date' => $dueDate,
            'status' => 'active',
        ]);

        $this->getJson(route('bills.tenant-context', $contract->tenant_id))
            ->assertOk()
            ->assertJsonPath('contract.id', $contract->id)
            ->assertJsonPath('property.id', $contract->property_id)
            ->assertJsonPath('room.id', $contract->room_id)
            ->assertJsonPath('billing_period_start', $dueDate)
            ->assertJsonPath('due_date', $dueDate);

        RentalContract::factory()->create([
            'tenant_id' => $contract->tenant_id,
            'property_id' => $contract->property_id,
            'room_id' => $contract->room_id,
            'status' => 'active',
        ]);
        $this->getJson(route('bills.tenant-context', $contract->tenant_id))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('tenant_id');
    }

    public function test_bill_can_be_updated(): void
    {
        $bill = Bill::factory()->create(['status' => 'unpaid']);
        $response = $this->put(route('bills.update', $bill->id), [
            'tenant_id' => $bill->tenant_id,
            'rental_contract_id' => $bill->rental_contract_id,
            'property_id' => $bill->property_id,
            'room_id' => $bill->room_id,
            'billing_period_start' => now()->startOfMonth()->toDateString(),
            'billing_period_end' => now()->endOfMonth()->toDateString(),
            'bill_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'subtotal' => 1500000,
            'status' => 'unpaid',
        ]);
        $response->assertRedirect(route('bills.index'));
        $this->assertDatabaseHas('bills', ['subtotal' => 1500000.00]);
    }

    public function test_bill_can_be_deleted(): void
    {
        $bill = Bill::factory()->create();
        $response = $this->delete(route('bills.destroy', $bill->id));
        $response->assertRedirect();
        $this->assertSoftDeleted($bill);
    }

    public function test_payment_can_be_created(): void
    {
        $bill = Bill::factory()->create(['status' => 'unpaid']);
        $tenant = $bill->tenant;
        $method = PaymentMethod::factory()->create();
        $response = $this->post(route('payments.store'), [
            'bill_id' => $bill->id,
            'tenant_id' => $tenant->id,
            'payment_method_id' => $method->id,
            'payment_date' => now()->toDateString(),
            'amount' => 500000,
        ]);
        $response->assertRedirect(route('payments.index'));
        $this->assertDatabaseCount('payments', 1);
    }

    public function test_payment_can_be_updated(): void
    {
        $payment = Payment::factory()->create();
        $method = PaymentMethod::factory()->create();
        $response = $this->put(route('payments.update', $payment->id), [
            'bill_id' => $payment->bill_id,
            'tenant_id' => $payment->tenant_id,
            'payment_method_id' => $method->id,
            'payment_date' => now()->toDateString(),
            'amount' => 750000,
        ]);
        $response->assertRedirect(route('payments.index'));
        $this->assertDatabaseHas('payments', ['amount' => 750000.00]);
    }

    public function test_deposit_can_be_created(): void
    {
        $contract = RentalContract::factory()->create();
        $method = PaymentMethod::factory()->create();
        $response = $this->post(route('deposits.store'), [
            'tenant_id' => $contract->tenant_id,
            'rental_contract_id' => $contract->id,
            'room_id' => $contract->room_id,
            'amount' => 500000,
            'received_date' => now()->toDateString(),
            'payment_method_id' => $method->id,
            'status' => 'paid',
        ]);
        $response->assertRedirect(route('deposits.index'));
        $this->assertDatabaseCount('deposits', 1);
    }

    public function test_expense_can_be_created(): void
    {
        $property = Property::factory()->create();
        $category = ExpenseCategory::factory()->create();
        $method = PaymentMethod::factory()->create();
        $response = $this->post(route('expenses.store'), [
            'property_id' => $property->id,
            'expense_category_id' => $category->id,
            'expense_date' => now()->toDateString(),
            'description' => 'Test expense',
            'amount' => 250000,
            'payment_method_id' => $method->id,
        ]);
        $response->assertRedirect(route('expenses.index'));
        $this->assertDatabaseCount('expenses', 1);
    }

    public function test_expense_can_be_updated(): void
    {
        $expense = Expense::factory()->create();
        $category = ExpenseCategory::factory()->create();
        $method = PaymentMethod::factory()->create();
        $response = $this->put(route('expenses.update', $expense->id), [
            'property_id' => $expense->property_id,
            'expense_category_id' => $category->id,
            'expense_date' => now()->toDateString(),
            'description' => 'Updated expense',
            'amount' => 300000,
            'payment_method_id' => $method->id,
        ]);
        $response->assertRedirect(route('expenses.index'));
        $this->assertDatabaseHas('expenses', ['description' => 'Updated expense']);
    }
}
