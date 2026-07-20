<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('check_out_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('check_out_id')->constrained()->cascadeOnDelete();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();
            $table->integer('quantity')->default(1);
            $table->string('condition', 30)->default('good');
            $table->decimal('damage_cost', 15, 2)->default(0);
            $table->string('image')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('check_out_items');
    }
};
