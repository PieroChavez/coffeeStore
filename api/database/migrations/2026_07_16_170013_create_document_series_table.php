<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_series', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('branch_id')
                ->constrained()
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->string('document_type', 20);
            $table->string('series', 10);
            $table->unsignedBigInteger('current_number')->default(0);
            $table->unsignedTinyInteger('padding')->default(8);
            $table->boolean('is_active')->default(true)->index();

            $table->timestamps();

            $table->unique([
                'branch_id',
                'document_type',
                'series',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_series');
    }
};
