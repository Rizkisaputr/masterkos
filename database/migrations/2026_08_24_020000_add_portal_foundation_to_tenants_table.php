<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->date('historical_move_in_date')->nullable()->after('birth_date');
            $table->string('historical_move_in_date_precision', 20)->default('unknown')->after('historical_move_in_date');
            $table->string('portal_access_status', 20)->default('pending')->after('status')->index();
            $table->timestamp('portal_activated_at')->nullable()->after('portal_access_status');
            $table->timestamp('portal_deactivated_at')->nullable()->after('portal_activated_at');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropIndex(['portal_access_status']);
            $table->dropColumn([
                'historical_move_in_date', 'historical_move_in_date_precision',
                'portal_access_status', 'portal_activated_at', 'portal_deactivated_at',
            ]);
        });
    }
};
