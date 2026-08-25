<?php

use Database\Seeders\SaasFeaturePlanSeeder;
use Database\Seeders\TenantPortalRoleSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Production migrations do not implicitly run DatabaseSeeder. Both seeders are
        // idempotent and make the new entitlement and locked role available immediately.
        app(SaasFeaturePlanSeeder::class)->run();
        app(TenantPortalRoleSeeder::class)->run();
    }

    public function down(): void
    {
        // Deliberately retain authorization data. Removing shared permissions, role
        // assignments, or Company overrides during rollback could revoke live access.
    }
};
