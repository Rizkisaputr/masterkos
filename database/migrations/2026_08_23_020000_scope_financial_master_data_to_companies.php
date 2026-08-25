<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['bill_categories', 'expense_categories', 'payment_methods'] as $table) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->foreignId('company_id')->nullable()->after('id')->constrained()->restrictOnDelete());
        }

        $companyId = DB::table('companies')->where('code', 'JUMONO')->value('id');
        throw_unless($companyId, RuntimeException::class, 'Company JUMONO diperlukan untuk backfill financial master data.');
        foreach (['bill_categories', 'expense_categories', 'payment_methods'] as $table) {
            DB::table($table)->whereNull('company_id')->update(['company_id' => $companyId]);
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->unsignedBigInteger('company_id')->nullable(false)->change());
        }

        Schema::table('bill_categories', function (Blueprint $table) {
            $table->dropUnique(['code']); $table->unique(['company_id', 'code']);
        });
        Schema::table('expense_categories', function (Blueprint $table) {
            $table->dropUnique(['code']); $table->unique(['company_id', 'code']);
        });
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->dropUnique(['code']); $table->unique(['company_id', 'code']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Rollback financial Company ownership memerlukan audit duplicate dan data migration eksplisit.');
    }
};
