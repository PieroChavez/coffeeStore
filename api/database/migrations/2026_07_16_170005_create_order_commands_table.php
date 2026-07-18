<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_commands', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('table_session_id')
                ->constrained()
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreignId('created_by')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->unsignedInteger('command_number');
            $table->string('status', 30)->default('SENT')->index();
            $table->string('notes', 500)->nullable();
            $table->timestamp('sent_at');

            $table->timestamps();

            $table->unique(
                ['table_session_id', 'command_number'],
                'order_commands_session_number_unique',
            );

            $table->index(['table_session_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_commands');
    }
};
