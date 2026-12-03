<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * TABLA ingresos
 * Ingresos ADICIONALES del mes (freelance, bonos, regalos, ventas, etc.).
 * SIN categoría (decisión 2026-11-18): solo monto, fecha, descripción y fuente.
 * Complementan users.ingreso_mensual (ingreso BASE recurrente).
 *
 * REGLA: ingreso_total_mes = users.ingreso_mensual + SUM(ingresos del mes)
 *        → consumido SOLO vía ServicioIngresos::ingresoTotalDelMes().
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingresos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('monto');                       // COP enteros
            $table->date('fecha');                                     // fecha del ingreso
            $table->string('descripcion', 150)->nullable();
            $table->string('fuente', 50)->nullable();                  // freelance | bono | regalo | venta | otro
            $table->timestamps();

            $table->index(['user_id', 'fecha']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingresos');
    }
};