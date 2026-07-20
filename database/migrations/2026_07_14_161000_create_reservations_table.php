<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('reservation_number', 50)->unique();
            $table->foreignId('prospective_tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->date('planned_check_in_date');
            $table->date('planned_check_out_date')->nullable();
            $table->string('rental_cycle', 20)->default('monthly');
            $table->integer('rental_duration')->default(1);
            $table->decimal('rental_price', 15, 2);
            $table->decimal('down_payment', 15, 2)->default(0);
            $table->decimal('deposit_amount', 15, 2)->default(0);
            $table->dateTime('payment_deadline')->nullable();
            $table->string('status', 30)->default('waiting_payment');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};
