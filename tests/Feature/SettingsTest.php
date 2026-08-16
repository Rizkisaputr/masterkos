<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
class SettingsTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(\Database\Seeders\RolePermissionSeeder::class); $user=User::factory()->create(); $user->assignRole('superadmin'); $this->actingAs($user); }
    public function test_all_setting_submenus_load(): void
    {
        foreach (['business-profile','payment-accounts','contract-template','late-fee'] as $group) $this->get(route('settings.edit',$group))->assertOk()->assertInertia(fn(Assert $page)=>$page->component('Settings/Edit'));
        $this->get(route('users.index'))->assertOk(); $this->get(route('roles.index'))->assertOk(); $this->get(route('activity-logs.index'))->assertOk(); $this->get(route('notifications.index'))->assertOk();
    }
    public function test_business_profile_can_be_saved(): void
    {
        $this->put(route('settings.update','business-profile'),['name'=>'Kos Rizki','phone'=>'08123456789','email'=>'rizki@example.com','address'=>'Jakarta'])->assertRedirect();
        $this->assertDatabaseHas('settings',['group'=>'business-profile']);
    }

    public function test_other_settings_can_be_saved(): void
    {
        $payloads = [
            'payment-accounts' => ['bank_name'=>'BCA','account_number'=>'123456','account_holder'=>'Rizki','instructions'=>'Cantumkan nomor tagihan.'],
            'contract-template' => ['title'=>'Perjanjian Sewa','content'=>'Isi perjanjian sewa kamar.'],
            'late-fee' => ['type'=>'fixed','amount'=>50000,'grace_days'=>3,'maximum_amount'=>500000],
        ];
        foreach ($payloads as $group => $payload) $this->put(route('settings.update',$group),$payload)->assertRedirect();
        foreach (array_keys($payloads) as $group) $this->assertDatabaseHas('settings',['group'=>$group]);
    }

    public function test_mark_all_notifications_returns_an_inertia_compatible_redirect(): void
    {
        $this->from(route('notifications.index'))
            ->post(route('notifications.mark-all-as-read'))
            ->assertRedirect(route('notifications.index'))
            ->assertSessionHas('success');
    }
}
