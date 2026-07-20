<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('check_ins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_contract_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->dateTime('check_in_at');
            $table->text('room_condition')->nullable();
            $table->decimal('initial_electricity_meter', 10, 2)->default(0);
            $table->decimal('initial_water_meter', 10, 2)->default(0);
            $table->integer('key_quantity')->default(0);
            $table->decimal('deposit_received', 15, 2)->default(0);
            $table->text('inspection_notes')->nullable();
            $table->foreignId('handled_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('check_ins');
    }
};
