<?php

namespace Tests\Feature;

use App\Models\{Bill,Company,Deposit,Expense,ExpenseCategory,MeterReading,Payment,PaymentMethod,Property,RentalContract,Room,Tenant};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SetsCompanyContext;
use Tests\TestCase;

class FinancialIsolationTest extends TestCase
{
    use RefreshDatabase, SetsCompanyContext;

    private array $a; private array $b;

    protected function setUp(): void
    {
        parent::setUp(); $this->seed(\Database\Seeders\RolePermissionSeeder::class); $this->actingAsCompanySuperAdmin();
        $this->a=$this->financialSet($this->testCompany,'A'); $this->b=$this->financialSet(Company::factory()->create(),'B');
    }

    public function test_financial_record_idor_is_rejected(): void
    {
        foreach ([['bills',$this->b['bill']],['payments',$this->b['payment']],['deposits',$this->b['deposit']],['expenses',$this->b['expense']],['meter-readings',$this->b['meter']]] as [$route,$model]) {
            $this->get(route("$route.show",$model->id))->assertNotFound();
            $this->delete(route("$route.destroy",$model->id))->assertNotFound();
        }
        $this->post(route('deposits.refund',$this->b['deposit']->id),['deduction_amount'=>0])->assertNotFound();
        $this->get(route('arrears.index'))->assertOk()->assertDontSee($this->b['bill']->bill_number);
    }

    public function test_financial_foreign_key_tampering_is_rejected(): void
    {
        $this->post(route('bills.store'),$this->billPayload($this->b['contract'],$this->a['contract']))->assertSessionHasErrors('rental_contract_id');
        $this->post(route('payments.store'),['bill_id'=>$this->b['bill']->id,'tenant_id'=>$this->a['tenant']->id,'payment_method_id'=>$this->a['method']->id,'payment_date'=>today()->toDateString(),'amount'=>1000])->assertSessionHasErrors('bill_id');
        $this->post(route('deposits.store'),['tenant_id'=>$this->a['tenant']->id,'rental_contract_id'=>$this->b['contract']->id,'room_id'=>$this->a['room']->id,'amount'=>1000,'received_date'=>today()->toDateString(),'payment_method_id'=>$this->a['method']->id,'status'=>'paid'])->assertSessionHasErrors('rental_contract_id');
        $this->post(route('expenses.store'),['property_id'=>$this->a['property']->id,'expense_category_id'=>$this->b['category']->id,'expense_date'=>today()->toDateString(),'description'=>'Tamper','amount'=>1000,'payment_method_id'=>$this->a['method']->id])->assertSessionHasErrors('expense_category_id');
        $this->post(route('meter-readings.store'),['property_id'=>$this->a['property']->id,'room_id'=>$this->b['room']->id,'tenant_id'=>$this->a['tenant']->id,'reading_type'=>'electricity','period'=>'2026-08','previous_reading'=>1,'current_reading'=>2,'rate'=>1000,'reading_date'=>today()->toDateString()])->assertSessionHasErrors('room_id');
    }

    public function test_lists_and_financial_master_data_are_company_scoped(): void
    {
        $this->get(route('bills.index'))->assertSee($this->a['bill']->bill_number)->assertDontSee($this->b['bill']->bill_number);
        $this->get(route('payments.index'))->assertSee($this->a['payment']->payment_number)->assertDontSee($this->b['payment']->payment_number);
        $this->get(route('expenses.create'))->assertSee($this->a['category']->name)->assertDontSee($this->b['category']->name)->assertSee($this->a['method']->name)->assertDontSee($this->b['method']->name);
        $this->get(route('payment-methods.show',$this->b['method']->id))->assertNotFound();
        $this->get(route('expense-categories.show',$this->b['category']->id))->assertNotFound();
    }

    private function financialSet(Company $company,string $suffix): array
    {
        $property=Property::factory()->create(['company_id'=>$company->id,'name'=>"Property $suffix"]); $room=Room::factory()->create(['property_id'=>$property->id]);
        $tenant=Tenant::factory()->create(['company_id'=>$company->id,'name'=>"Tenant $suffix"]); $contract=RentalContract::factory()->create(['tenant_id'=>$tenant->id,'property_id'=>$property->id,'room_id'=>$room->id]);
        $method=PaymentMethod::factory()->create(['company_id'=>$company->id,'name'=>"Method $suffix"]); $category=ExpenseCategory::factory()->create(['company_id'=>$company->id,'name'=>"Category $suffix"]);
        $bill=Bill::factory()->create(['tenant_id'=>$tenant->id,'rental_contract_id'=>$contract->id,'property_id'=>$property->id,'room_id'=>$room->id,'due_date'=>today()->subDay(),'status'=>'overdue']);
        $payment=Payment::factory()->create(['bill_id'=>$bill->id,'tenant_id'=>$tenant->id,'payment_method_id'=>$method->id]);
        $deposit=Deposit::factory()->create(['tenant_id'=>$tenant->id,'rental_contract_id'=>$contract->id,'room_id'=>$room->id,'payment_method_id'=>$method->id]);
        $expense=Expense::factory()->create(['property_id'=>$property->id,'expense_category_id'=>$category->id,'payment_method_id'=>$method->id]);
        $meter=MeterReading::create(['property_id'=>$property->id,'room_id'=>$room->id,'tenant_id'=>$tenant->id,'reading_type'=>'electricity','period'=>'2026-07','previous_reading'=>1,'current_reading'=>2,'usage'=>1,'rate'=>1000,'total_cost'=>1000,'reading_date'=>today(),'recorded_by'=>auth()->id()]);
        return compact('property','room','tenant','contract','method','category','bill','payment','deposit','expense','meter');
    }

    private function billPayload(RentalContract $foreign,RentalContract $local): array
    { return ['tenant_id'=>$local->tenant_id,'rental_contract_id'=>$foreign->id,'property_id'=>$local->property_id,'room_id'=>$local->room_id,'billing_period_start'=>'2026-08-01','billing_period_end'=>'2026-08-31','bill_date'=>'2026-08-01','due_date'=>'2026-08-07','subtotal'=>1000,'status'=>'unpaid']; }
}
