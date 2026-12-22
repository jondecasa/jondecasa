<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loteria_pedidos', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique();
            $table->string('stripe_session_id')->nullable()->unique();
            $table->string('stripe_payment_intent')->nullable()->index();
            $table->string('email')->nullable();
            $table->unsignedInteger('importe_centimos');
            $table->string('moneda', 3);
            // pendiente | pagado | cancelado | reembolsado
            $table->string('estado', 20)->default('pendiente');
            $table->timestamp('pagado_at')->nullable();
            $table->timestamps();
        });

        Schema::create('loteria_codigos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('loteria_pedidos')->cascadeOnDelete();
            $table->string('codigo', 14)->unique();
            // Cada código sirve para un único número; queda fijado al consultarlo.
            $table->string('numero_consultado', 10)->nullable();
            $table->timestamp('consultado_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loteria_codigos');
        Schema::dropIfExists('loteria_pedidos');
    }
};
