<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained()->restrictOnDelete();
        });

        $fallback = DB::table('companies')->orderBy('id')->value('id');
        if ($fallback) {
            DB::table('tenants')->whereNull('company_id')->update(['company_id' => $fallback]);
        }

        if (DB::table('tenants')->whereNull('company_id')->exists()) {
            throw new RuntimeException('Tenant tanpa Company ditemukan; backfill harus diselesaikan terlebih dahulu.');
        }

        Schema::table('tenants', fn (Blueprint $table) => $table->unsignedBigInteger('company_id')->nullable(false)->change());
    }

    public function down(): void
    {
        throw new RuntimeException('Rollback company ownership Tenant memerlukan data migration eksplisit.');
    }
};
