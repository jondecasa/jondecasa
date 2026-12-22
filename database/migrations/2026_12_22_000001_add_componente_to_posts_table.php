<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Bloque interactivo que se pinta debajo del contenido del post.
        Schema::table('posts', function (Blueprint $table) {
            $table->string('componente', 50)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('componente');
        });
    }
};
