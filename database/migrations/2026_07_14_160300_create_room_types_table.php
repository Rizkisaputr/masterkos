<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->integer('default_capacity')->default(1);
            $table->decimal('default_size', 8, 2)->nullable();
            $table->string('bathroom_type', 20)->default('private');
            $table->decimal('daily_price', 15, 2)->default(0);
            $table->decimal('weekly_price', 15, 2)->default(0);
            $table->decimal('monthly_price', 15, 2)->default(0);
            $table->decimal('quarterly_price', 15, 2)->default(0);
            $table->decimal('semiannual_price', 15, 2)->default(0);
            $table->decimal('annual_price', 15, 2)->default(0);
            $table->decimal('default_deposit', 15, 2)->default(0);
            $table->decimal('administration_fee', 15, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_types');
    }
};
