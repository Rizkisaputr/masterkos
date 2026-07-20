<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rental_contracts', function (Blueprint $table) {
            $table->id();
            $table->string('contract_number', 50)->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reservation_id')->nullable()->constrained()->nullOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('rental_cycle', 20);
            $table->integer('rental_duration');
            $table->decimal('rental_price', 15, 2);
            $table->decimal('deposit_amount', 15, 2)->default(0);
            $table->decimal('administration_fee', 15, 2)->default(0);
            $table->integer('due_day')->default(1);
            $table->string('late_fee_type', 30)->default('none');
            $table->decimal('late_fee_amount', 15, 2)->default(0);
            $table->string('status', 30)->default('draft');
            $table->string('contract_file')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_contracts');
    }
};
