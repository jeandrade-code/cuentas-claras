<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Conserva en la FOTO del informe cuánto vino del ingreso base y cuánto de adicionales.
 * La columna 'ingreso' (ya existente) sigue guardando el TOTAL (base + adicionales).
 * 'ingresos_adicionales' es solo para mostrarlo en el detalle / exportaciones.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('informes', function (Blueprint $table) {
            $table->unsignedBigInteger('ingresos_adicionales')
                ->default(0)
                ->after('ingreso');
        });
    }

    public function down(): void
    {
        Schema::table('informes', function (Blueprint $table) {
            $table->dropColumn('ingresos_adicionales');
        });
    }
};