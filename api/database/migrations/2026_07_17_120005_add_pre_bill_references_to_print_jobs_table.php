<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('print_jobs', function (Blueprint $table): void {
            $table->foreignId('table_session_id')
                ->nullable()
                ->after('print_terminal_id')
                ->constrained()
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->foreignId('dining_account_id')
                ->nullable()
                ->after('table_session_id')
                ->constrained()
                ->nullOnDelete()
                ->cascadeOnUpdate();

            $table->index(
                ['table_session_id', 'job_type', 'status'],
                'print_jobs_session_type_status_idx',
            );
        });
    }

    public function down(): void
    {
        Schema::table('print_jobs', function (Blueprint $table): void {
            $table->dropIndex('print_jobs_session_type_status_idx');
            $table->dropConstrainedForeignId('dining_account_id');
            $table->dropConstrainedForeignId('table_session_id');
        });
    }
};
