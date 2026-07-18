<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table): void {
            $table->id();

            $table->string('document_type', 15)->default('NONE');
            $table->string('document_number', 20)->nullable();
            $table->string('name', 180);
            $table->string('trade_name', 180)->nullable();
            $table->string('address', 300)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 180)->nullable();

            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['document_type', 'document_number'],
                'customers_document_unique',
            );

            $table->index(['name', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
