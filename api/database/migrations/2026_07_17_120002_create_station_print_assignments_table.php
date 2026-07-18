<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('station_print_assignments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')
                ->constrained()
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('preparation_station_id')
                ->constrained()
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->foreignId('print_terminal_id')
                ->constrained()
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->unsignedTinyInteger('copies')->default(1);
            $table->boolean('auto_print')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique('preparation_station_id');
            $table->index(
                ['branch_id', 'print_terminal_id', 'is_active'],
                'spa_branch_terminal_active_idx',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('station_print_assignments');
    }
};
