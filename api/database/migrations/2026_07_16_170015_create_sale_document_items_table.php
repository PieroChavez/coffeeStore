<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_document_items', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('sale_document_id')
                ->constrained()
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreignId('menu_item_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->string('item_code', 50);
            $table->string('description', 200);
            $table->string('unit_code', 10)->default('NIU');

            $table->decimal('quantity', 10, 2);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('subtotal', 12, 2);
            $table->decimal('tax_amount', 12, 2);
            $table->decimal('total', 12, 2);
            $table->decimal('tax_rate', 5, 2)->default(18.00);
            $table->string('tax_affectation_code', 10)->default('10');

            $table->timestamps();

            $table->index('sale_document_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_document_items');
    }
};
