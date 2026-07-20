<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('check_outs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_contract_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->dateTime('check_out_at');
            $table->text('room_condition')->nullable();
            $table->decimal('final_electricity_meter', 10, 2)->default(0);
            $table->decimal('final_water_meter', 10, 2)->default(0);
            $table->decimal('damage_cost', 15, 2)->default(0);
            $table->decimal('unpaid_bill_amount', 15, 2)->default(0);
            $table->decimal('deposit_amount', 15, 2)->default(0);
            $table->decimal('deposit_deduction', 15, 2)->default(0);
            $table->decimal('deposit_refund', 15, 2)->default(0);
            $table->text('inspection_notes')->nullable();
            $table->foreignId('handled_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('check_outs');
    }
};
