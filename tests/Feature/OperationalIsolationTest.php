<?php
namespace Tests\Feature;

use App\Models\{Announcement,Company,CompanyUser,Inventory,MaintenanceRequest,Property,Room,Tenant,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SetsCompanyContext;
use Tests\TestCase;

class OperationalIsolationTest extends TestCase
{
    use RefreshDatabase, SetsCompanyContext;
    private array $a; private array $b;

    protected function setUp():void
    {
        parent::setUp(); $this->seed(\Database\Seeders\RolePermissionSeeder::class); $this->actingAsCompanySuperAdmin();
        $this->a=$this->setFor($this->testCompany,'A'); $this->b=$this->setFor(Company::factory()->create(),'B');
    }

    public function test_operational_idor_actions_are_rejected():void
    {
        $this->get(route('maintenance-requests.show',$this->b['maintenance']->id))->assertNotFound();
        $this->put(route('maintenance-requests.update',$this->b['maintenance']->id),$this->maintenancePayload($this->a))->assertNotFound();
        $this->delete(route('maintenance-requests.destroy',$this->b['maintenance']->id))->assertNotFound();
        $this->get(route('inventories.show',$this->b['inventory']->id))->assertNotFound();
        $this->put(route('inventories.update',$this->b['inventory']->id),$this->inventoryPayload($this->a))->assertNotFound();
        $this->delete(route('inventories.destroy',$this->b['inventory']->id))->assertNotFound();
        $this->get(route('announcements.show',$this->b['announcement']->id))->assertNotFound();
        $this->put(route('announcements.update',$this->b['announcement']->id),$this->announcementPayload())->assertNotFound();
        $this->delete(route('announcements.destroy',$this->b['announcement']->id))->assertNotFound();
    }

    public function test_operational_foreign_key_tampering_is_rejected():void
    {
        $this->post(route('maintenance-requests.store'),[...$this->maintenancePayload($this->a),'room_id'=>$this->b['room']->id])->assertSessionHasErrors('room_id');
        $this->post(route('maintenance-requests.store'),[...$this->maintenancePayload($this->a),'assigned_to'=>$this->b['staff']->id])->assertSessionHasErrors('assigned_to');
        $this->post(route('inventories.store'),[...$this->inventoryPayload($this->a),'room_id'=>$this->b['room']->id])->assertSessionHasErrors('room_id');
        $this->post(route('inventories.store'),[...$this->inventoryPayload($this->a),'property_id'=>$this->b['property']->id])->assertSessionHasErrors('property_id');
        $this->post(route('announcements.store'),[...$this->announcementPayload(),'target_type'=>'room','room_id'=>$this->b['room']->id])->assertSessionHasErrors('room_id');
    }

    public function test_operational_lists_and_dropdowns_are_scoped_and_superadmin_uses_explicit_context():void
    {
        $this->get(route('maintenance-requests.index'))->assertSee($this->a['maintenance']->title)->assertDontSee($this->b['maintenance']->title);
        $this->get(route('inventories.index'))->assertSee($this->a['inventory']->name)->assertDontSee($this->b['inventory']->name);
        $this->get(route('announcements.index'))->assertSee($this->a['announcement']->title)->assertDontSee($this->b['announcement']->title);
        $this->get(route('maintenance-requests.create'))->assertSee($this->a['property']->name)->assertDontSee($this->b['property']->name)->assertSee($this->a['staff']->name)->assertDontSee($this->b['staff']->name);
    }

    private function setFor(Company $company,string $suffix):array
    {
        $property=Property::factory()->create(['company_id'=>$company->id,'name'=>"Operational Property $suffix"]); $room=Room::factory()->create(['property_id'=>$property->id,'name'=>"Operational Room $suffix"]); $tenant=Tenant::factory()->create(['company_id'=>$company->id]);
        $staff=User::factory()->create(['name'=>"Operational Staff $suffix"]); CompanyUser::create(['company_id'=>$company->id,'user_id'=>$staff->id,'membership_type'=>'customer','status'=>'active']);
        $maintenance=MaintenanceRequest::factory()->create(['property_id'=>$property->id,'room_id'=>$room->id,'tenant_id'=>$tenant->id,'assigned_to'=>$staff->id,'title'=>"Maintenance $suffix"]);
        $inventory=Inventory::factory()->create(['property_id'=>$property->id,'room_id'=>$room->id,'name'=>"Inventory $suffix"]);
        $announcement=Announcement::factory()->create(['company_id'=>$company->id,'title'=>"Announcement $suffix"]);
        return compact('property','room','tenant','staff','maintenance','inventory','announcement');
    }
    private function maintenancePayload(array $set):array{return ['property_id'=>$set['property']->id,'room_id'=>$set['room']->id,'tenant_id'=>$set['tenant']->id,'title'=>'Valid Maintenance','description'=>'Valid','priority'=>'medium','status'=>'reported'];}
    private function inventoryPayload(array $set):array{return ['property_id'=>$set['property']->id,'room_id'=>$set['room']->id,'code'=>'INV-VALID-'.fake()->unique()->numerify('###'),'name'=>'Valid Inventory','quantity'=>1];}
    private function announcementPayload():array{return ['title'=>'Valid Announcement','content'=>'Valid content','target_type'=>'all','is_active'=>true];}
}
