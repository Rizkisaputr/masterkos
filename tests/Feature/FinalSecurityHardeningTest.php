<?php

namespace Tests\Feature;

use App\Models\BoardingRule;
use App\Models\Company;
use App\Models\Property;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Tests\Concerns\SetsCompanyContext;
use Tests\TestCase;

class FinalSecurityHardeningTest extends TestCase
{
    use RefreshDatabase, SetsCompanyContext;

    public function test_inactive_user_cannot_login_and_existing_session_is_terminated(): void
    {
        $inactive = User::factory()->create(['is_active' => false]);
        $this->post('/login', ['email' => $inactive->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $active = User::factory()->create(['is_active' => true]);
        $this->post('/login', ['email' => $active->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $active->update(['is_active' => false]);
        auth()->forgetUser();
        $this->get('/profile')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_company_operator_cannot_assign_platform_superadmin_role(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->actingAsCompanySuperAdmin();

        $this->post(route('users.store'), [
            'name' => 'Escalation Attempt',
            'email' => 'escalation@example.test',
            'password' => 'password123',
            'is_active' => true,
            'role' => 'superadmin',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'escalation@example.test']);
    }

    public function test_boarding_rule_idor_and_foreign_key_tampering_are_rejected(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->actingAsCompanySuperAdmin();
        $companyB = Company::factory()->create();
        $propertyB = Property::factory()->create(['company_id' => $companyB->id]);
        $ruleB = BoardingRule::create(['property_id' => $propertyB->id, 'title' => 'Rule B', 'content' => 'Rahasia', 'created_by' => auth()->id()]);

        $this->get(route('boarding-rules.show', $ruleB->id))->assertNotFound();
        $this->delete(route('boarding-rules.destroy', $ruleB->id))->assertNotFound();
        $this->post(route('boarding-rules.store'), [
            'property_id' => $propertyB->id,
            'title' => 'Cross Company',
            'content' => 'Tidak boleh tersimpan',
            'is_active' => true,
        ])->assertSessionHasErrors('property_id');
    }

    public function test_notifications_are_filtered_by_explicit_company_context(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $user = $this->actingAsCompanySuperAdmin();
        $companyB = Company::factory()->create();

        foreach ([[$this->testCompany->id, 'Notifikasi A'], [$companyB->id, 'Notifikasi Rahasia B']] as [$companyId, $title]) {
            DatabaseNotification::query()->create([
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'type' => 'SecurityTestNotification',
                'notifiable_type' => $user->getMorphClass(),
                'notifiable_id' => $user->id,
                'data' => ['company_id' => $companyId, 'title' => $title],
            ]);
        }

        $result = app(NotificationService::class)->getLatest();
        $this->assertSame(['Notifikasi A'], collect($result['notifications'])->pluck('data.title')->all());
        $this->assertSame(1, $result['unread_count']);
    }
}
