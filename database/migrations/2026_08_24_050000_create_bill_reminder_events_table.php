<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bill_reminder_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('tenant_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('bill_id')->constrained()->restrictOnDelete();
            $table->date('due_date');
            $table->string('milestone', 32);
            $table->string('channel', 24)->default('database');
            $table->string('status', 24)->default('pending');
            $table->string('idempotency_key')->unique();
            $table->uuid('notification_id')->nullable()->index();
            $table->unsignedInteger('attempt_count')->default(0);
            $table->timestamp('last_attempt_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->text('failure_reason')->nullable();
            $table->timestamps();

            $table->unique(
                ['company_id', 'tenant_id', 'bill_id', 'due_date', 'milestone', 'channel'],
                'bill_reminder_delivery_unique'
            );
            $table->index(['company_id', 'due_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bill_reminder_events');
    }
};
