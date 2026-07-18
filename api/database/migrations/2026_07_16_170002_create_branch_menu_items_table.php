<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_menu_items', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('branch_id')
                ->constrained()
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreignId('menu_item_id')
                ->constrained()
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->foreignId('preparation_station_id')
                ->constrained('preparation_stations')
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->decimal('sale_price', 12, 2);
            $table->boolean('is_available')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();

            $table->timestamps();
            $table->softDeletes();

            $table->unique(['branch_id', 'menu_item_id']);
            $table->index(['branch_id', 'is_active', 'is_available']);
            $table->index(['preparation_station_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_menu_items');
    }
};
