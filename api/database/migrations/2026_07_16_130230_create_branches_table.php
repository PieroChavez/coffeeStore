<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $table): void {
            $table->id();

            $table
                ->string('code', 30)
                ->unique();

            $table
                ->string('name', 120);

            $table
                ->string('legal_name', 180)
                ->nullable();

            $table
                ->string('ruc', 11)
                ->nullable()
                ->unique();

            $table
                ->string('phone', 20)
                ->nullable();

            $table
                ->string('email')
                ->nullable();

            $table
                ->string('address')
                ->nullable();

            $table
                ->string('district', 100)
                ->nullable();

            $table
                ->string('province', 100)
                ->nullable();

            $table
                ->string('department', 100)
                ->nullable();

            $table
                ->string('timezone', 50)
                ->default('America/Lima');

            $table
                ->char('currency_code', 3)
                ->default('PEN');

            $table
                ->boolean('is_main')
                ->default(false)
                ->index();

            $table
                ->boolean('is_active')
                ->default(true)
                ->index();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};