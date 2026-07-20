<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('building_id')->constrained()->cascadeOnDelete();
            $table->foreignId('floor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $table->string('code', 30);
            $table->string('room_number', 20);
            $table->string('name', 100)->nullable();
            $table->decimal('size', 8, 2)->nullable();
            $table->integer('capacity')->default(1);
            $table->decimal('current_price', 15, 2);
            $table->decimal('deposit_amount', 15, 2)->default(0);
            $table->string('status', 30)->default('available');
            $table->string('condition', 30)->default('good');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['property_id', 'code']);
            $table->unique(['building_id', 'floor_id', 'room_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
