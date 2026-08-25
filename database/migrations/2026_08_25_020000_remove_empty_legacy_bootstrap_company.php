<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $legacyId = DB::table('companies')
            ->where('code', 'JUMONO')
            ->where('name', 'Jumono')
            ->value('id');

        if (! $legacyId) {
            return;
        }

        $hasBusinessData = DB::table('properties')->where('company_id', $legacyId)->exists()
            || DB::table('tenants')->where('company_id', $legacyId)->exists()
            || DB::table('company_users')->where('company_id', $legacyId)->exists();

        if (! $hasBusinessData) {
            DB::table('companies')->where('id', $legacyId)->delete();
        }
    }

    public function down(): void
    {
        // This cleanup intentionally does not recreate demo/bootstrap data.
    }
};
