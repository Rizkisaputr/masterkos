<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prospective_tenants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_type_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 100);
            $table->string('phone', 30)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('source', 50)->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('occupation', 100)->nullable();
            $table->string('origin_city', 100)->nullable();
            $table->date('planned_check_in_date')->nullable();
            $table->string('lead_source', 50)->nullable();
            $table->string('status', 30)->default('new');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prospective_tenants');
    }
};
