<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dining_rooms', function (Blueprint $table): void {
            $table->id();

            $table
                ->foreignId('branch_id')
                ->constrained()
                ->cascadeOnUpdate()
                ->restrictOnDelete();

            $table->string('code', 30);
            $table->string('name', 120);

            $table
                ->string('description', 255)
                ->nullable();

            $table
                ->smallInteger('floor')
                ->nullable();

            $table
                ->unsignedInteger('sort_order')
                ->default(0);

            $table
                ->boolean('is_active')
                ->default(true)
                ->index();

            $table->timestamps();
            $table->softDeletes();

            $table->unique([
                'branch_id',
                'code',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dining_rooms');
    }
};