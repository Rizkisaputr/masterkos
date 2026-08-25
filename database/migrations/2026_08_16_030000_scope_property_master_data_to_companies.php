<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $companyId = DB::table('companies')->where('code', 'JUMONO')->value('id');

        throw_unless($companyId, RuntimeException::class, 'Company JUMONO diperlukan untuk backfill master data existing.');

        Schema::table('room_types', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained()->restrictOnDelete();
        });

        Schema::table('facilities', function (Blueprint $table) {
            $table->foreignId('company_id')->nullable()->after('id')->constrained()->restrictOnDelete();
        });

        DB::table('room_types')->whereNull('company_id')->update(['company_id' => $companyId]);
        DB::table('facilities')->whereNull('company_id')->update(['company_id' => $companyId]);

        Schema::table('properties', function (Blueprint $table) {
            $table->dropUnique('properties_code_unique');
            $table->dropUnique('properties_slug_unique');
            $table->unique(['company_id', 'code']);
            $table->unique(['company_id', 'slug']);
            $table->unsignedBigInteger('company_id')->nullable(false)->change();
        });

        Schema::table('buildings', function (Blueprint $table) {
            $table->dropUnique('buildings_code_unique');
            $table->unique(['property_id', 'code']);
        });

        Schema::table('room_types', function (Blueprint $table) {
            $table->dropUnique('room_types_code_unique');
            $table->dropUnique('room_types_slug_unique');
            $table->unique(['company_id', 'code']);
            $table->unique(['company_id', 'slug']);
            $table->unsignedBigInteger('company_id')->nullable(false)->change();
        });

        Schema::table('facilities', function (Blueprint $table) {
            $table->dropUnique('facilities_code_unique');
            $table->unique(['company_id', 'code']);
            $table->unsignedBigInteger('company_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Rollback memerlukan pemeriksaan duplicate business key lintas Company secara eksplisit.');
    }
};
