<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_login_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('username_base', 64);
            $table->unsignedBigInteger('next_sequence')->default(1);
            $table->timestamps();
            $table->unique(['company_id', 'username_base']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_login_sequences');
    }
};
