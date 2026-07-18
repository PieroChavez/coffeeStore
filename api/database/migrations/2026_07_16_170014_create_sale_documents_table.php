<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_documents', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('dining_account_id')
                ->unique()
                ->constrained()
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreignId('table_session_id')
                ->constrained()
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreignId('branch_id')
                ->constrained()
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreignId('customer_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('document_series_id')
                ->constrained('document_series')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreignId('issued_by')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->string('document_type', 20);
            $table->string('series', 10);
            $table->unsignedBigInteger('number');
            $table->string('full_number', 30);
            $table->timestamp('issued_at');
            $table->string('currency_code', 3)->default('PEN');

            $table->string('customer_document_type', 15)->nullable();
            $table->string('customer_document_number', 20)->nullable();
            $table->string('customer_name', 180);
            $table->string('customer_address', 300)->nullable();

            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2);
            $table->decimal('total', 12, 2);

            $table->string('status', 20)->default('ISSUED')->index();

            $table->string('sunat_status', 30)->nullable();
            $table->json('sunat_response')->nullable();

            $table->foreignId('voided_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('void_reason', 500)->nullable();
            $table->timestamp('voided_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['branch_id', 'document_type', 'series', 'number'],
                'sale_documents_number_unique',
            );

            $table->unique(
                ['branch_id', 'full_number'],
                'sale_documents_branch_full_number_unique',
            );

            $table->index(['branch_id', 'issued_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_documents');
    }
};
