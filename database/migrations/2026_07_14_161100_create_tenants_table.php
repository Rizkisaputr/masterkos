<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('tenant_number', 50)->unique();
            $table->string('name', 100);
            $table->string('identity_number', 50)->nullable()->unique();
            $table->string('identity_card_image')->nullable();
            $table->string('profile_photo')->nullable();
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->string('gender', 20)->nullable();
            $table->text('origin_address')->nullable();
            $table->string('phone', 30);
            $table->string('email', 100)->nullable();
            $table->string('occupation', 100)->nullable();
            $table->string('institution', 100)->nullable();
            $table->string('emergency_contact_name', 100)->nullable();
            $table->string('emergency_contact_phone', 30)->nullable();
            $table->string('vehicle_number', 30)->nullable();
            $table->string('vehicle_image')->nullable();
            $table->string('status', 30)->default('incoming');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
