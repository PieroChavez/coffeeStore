<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('menu_category_id')
                ->constrained('menu_categories')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->string('code', 50)->unique();
            $table->string('name', 160);
            $table->string('description', 500)->nullable();
            $table->string('image_path', 500)->nullable();

            $table->string('unit_code', 10)->default('NIU');
            $table->string('tax_affectation_code', 10)->default('10');
            $table->decimal('tax_rate', 5, 2)->default(18.00);

            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['menu_category_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};
