<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $companyId=DB::table('companies')->where('code','JUMONO')->value('id');
        throw_unless($companyId, RuntimeException::class, 'Company JUMONO diperlukan untuk backfill Announcement.');
        Schema::table('announcements',fn(Blueprint $table)=>$table->foreignId('company_id')->nullable()->after('id')->constrained()->restrictOnDelete());
        DB::table('announcements')->whereNull('company_id')->update(['company_id'=>$companyId]);
        Schema::table('announcements',fn(Blueprint $table)=>$table->unsignedBigInteger('company_id')->nullable(false)->change());
        Schema::table('inventories',function(Blueprint $table){$table->dropUnique(['code']);$table->unique(['property_id','code']);});
    }
    public function down(): void { throw new RuntimeException('Rollback operational Company ownership memerlukan data migration eksplisit.'); }
};
