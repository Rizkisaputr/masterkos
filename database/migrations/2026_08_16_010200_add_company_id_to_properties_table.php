<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained()->restrictOnDelete();
        });

        $now = now();
        $companyId = DB::table('companies')->where('code', 'JUMONO')->value('id');

        if (! $companyId) {
            $companyId = DB::table('companies')->insertGetId([
                'code' => 'JUMONO',
                'name' => 'Jumono',
                'slug' => 'jumono',
                'status' => 'active',
                'owner_name' => 'Jumono',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('properties')->whereNull('company_id')->update([
            'company_id' => $companyId,
            'updated_at' => $now,
        ]);

        $adminId = DB::table('users')->where('email', 'admin@kosmanager.test')->value('id');

        if ($adminId) {
            DB::table('company_users')->updateOrInsert(
                ['company_id' => $companyId, 'user_id' => $adminId],
                [
                    'membership_type' => 'customer',
                    'status' => 'active',
                    'is_default' => true,
                    'assigned_by' => $adminId,
                    'joined_at' => $now,
                    'revoked_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }

        Schema::table('properties', function (Blueprint $table) {
            $table->index(['company_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('properties', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropIndex(['company_id', 'is_active']);
            $table->dropColumn('company_id');
        });
    }
};
