<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('print_jobs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')
                ->constrained()
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('print_terminal_id')
                ->constrained()
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('preparation_ticket_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('order_command_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('sale_document_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->string('job_type', 40);
            $table->string('status', 30)->default('PENDING');
            $table->unsignedSmallInteger('priority')->default(100);
            $table->json('payload');
            $table->string('idempotency_key', 190)->unique();
            $table->unsignedTinyInteger('copies')->default(1);
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->unsignedSmallInteger('max_attempts')->default(5);
            $table->timestamp('available_at')->nullable();
            $table->uuid('claim_token')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('claimed_until')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index([
                'print_terminal_id',
                'status',
                'available_at',
                'priority',
            ], 'print_jobs_terminal_queue_index');
            $table->index(['branch_id', 'job_type', 'status']);
            $table->index('claimed_until');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('print_jobs');
    }
};
