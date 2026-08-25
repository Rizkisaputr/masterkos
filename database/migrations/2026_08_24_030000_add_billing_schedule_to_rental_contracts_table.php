<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_contracts', function (Blueprint $table) {
            $table->date('billing_anchor_date')->nullable()->after('due_day');
            $table->unsignedSmallInteger('billing_interval_months')->nullable()->after('billing_anchor_date');
            $table->date('next_due_date')->nullable()->after('billing_interval_months')->index();
        });
    }

    public function down(): void
    {
        Schema::table('rental_contracts', function (Blueprint $table) {
            $table->dropIndex(['next_due_date']);
            $table->dropColumn(['billing_anchor_date', 'billing_interval_months', 'next_due_date']);
        });
    }
};
