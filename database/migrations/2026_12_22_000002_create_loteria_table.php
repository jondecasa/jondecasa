<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // La tabla puede existir ya, importada a mano con sus datos.
        if (Schema::hasTable('loteria')) {
            return;
        }

        Schema::create('loteria', function (Blueprint $table) {
            $table->string('numero', 20);
            $table->integer('dinero');
            $table->string('puesto', 3);
            $table->integer('anio');
        });
    }

    public function down(): void
    {
        // No se borra: contiene el histórico importado.
    }
};
