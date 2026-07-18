<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'restaurant_tables',
            function (Blueprint $table): void {
                $table->id();

                $table
                    ->foreignId('dining_room_id')
                    ->constrained()
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();

                $table->string('code', 30);
                $table->string('name', 100);

                $table
                    ->unsignedTinyInteger('capacity')
                    ->default(4);

                $table
                    ->string('shape', 20)
                    ->default('SQUARE');

                $table
                    ->unsignedInteger('sort_order')
                    ->default(0);

                /*
                 * Token público para una futura carta QR.
                 * No expone el ID interno de la mesa.
                 */
                $table
                    ->uuid('public_token')
                    ->unique();

                $table
                    ->boolean('is_active')
                    ->default(true)
                    ->index();

                $table->timestamps();
                $table->softDeletes();

                $table->unique([
                    'dining_room_id',
                    'code',
                ]);
            },
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_tables');
    }
};