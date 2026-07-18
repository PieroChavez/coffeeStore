<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('print_terminals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')
                ->constrained()
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('assigned_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->string('code', 50);
            $table->string('name', 120);
            $table->string('terminal_type', 30)->default('GENERAL');
            $table->string('printer_name', 190)->nullable();
            $table->unsignedSmallInteger('paper_width_mm')->default(80);
            $table->char('token_hash', 64)->unique();
            $table->string('token_hint', 20)->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('auto_print')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->string('last_user_agent', 500)->nullable();
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['branch_id', 'code']);
            $table->index(['branch_id', 'terminal_type', 'is_active']);
            $table->index(['assigned_user_id', 'is_active']);
            $table->index('last_seen_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('print_terminals');
    }
};
