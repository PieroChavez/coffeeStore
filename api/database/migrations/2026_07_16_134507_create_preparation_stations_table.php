<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(
            'preparation_stations',
            function (Blueprint $table): void {
                $table->id();

                $table
                    ->foreignId('branch_id')
                    ->constrained()
                    ->cascadeOnUpdate()
                    ->restrictOnDelete();

                $table->string('code', 30);

                $table->string('name', 120);

                $table
                    ->string('station_type', 30)
                    ->default('KITCHEN')
                    ->index();

                $table
                    ->string('description', 255)
                    ->nullable();

                /*
                 * Indica si la estación utilizará una pantalla
                 * de cocina o KDS.
                 */
                $table
                    ->boolean('kds_enabled')
                    ->default(true);

                /*
                 * Indica si las comandas de la estación también
                 * deben imprimirse automáticamente.
                 */
                $table
                    ->boolean('prints_commands')
                    ->default(true);

                /*
                 * Si está activo, la estación debe aceptar el
                 * pedido antes de iniciar la preparación.
                 */
                $table
                    ->boolean('requires_acceptance')
                    ->default(true);

                /*
                 * Tiempo objetivo de preparación para mostrar
                 * semáforos y alertas de demora.
                 */
                $table
                    ->unsignedSmallInteger(
                        'target_minutes',
                    )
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
            },
        );
    }

    public function down(): void
    {
        Schema::dropIfExists(
            'preparation_stations',
        );
    }
};