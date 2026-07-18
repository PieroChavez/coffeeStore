<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            Schema::hasTable('print_terminals')
            && !Schema::hasColumn('print_terminals', 'assigned_user_id')
        ) {
            Schema::table('print_terminals', function (Blueprint $table): void {
                $table->foreignId('assigned_user_id')
                    ->nullable()
                    ->after('branch_id')
                    ->constrained('users')
                    ->nullOnDelete()
                    ->cascadeOnUpdate();

                $table->index(
                    ['assigned_user_id', 'is_active'],
                    'print_terminals_assigned_user_active_index',
                );
            });
        }
    }

    public function down(): void
    {
        if (
            Schema::hasTable('print_terminals')
            && Schema::hasColumn('print_terminals', 'assigned_user_id')
        ) {
            Schema::table('print_terminals', function (Blueprint $table): void {
                $table->dropIndex('print_terminals_assigned_user_active_index');
                $table->dropConstrainedForeignId('assigned_user_id');
            });
        }
    }
};
