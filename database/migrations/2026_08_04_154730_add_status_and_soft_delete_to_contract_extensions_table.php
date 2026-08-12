<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contract_extensions', function (Blueprint $table) {
            $table->string('status')->default('pending')->after('created_by');
            $table->foreignId('updated_by')->nullable()->constrained('users')->after('status');
            $table->softDeletes()->after('updated_at');
        });
    }

    public function down(): void
    {
        Schema::table('contract_extensions', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropForeign(['updated_by']);
            $table->dropColumn(['status', 'updated_by']);
        });
    }
};