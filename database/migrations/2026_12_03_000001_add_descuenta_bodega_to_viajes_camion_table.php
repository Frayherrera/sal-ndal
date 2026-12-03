<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Un viaje puede cargarse sin mover la bodega: el surtido y lo bajado no
 * generan movimientos de inventario (cargue_camion / descargue_camion).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('viajes_camion', function (Blueprint $table) {
            $table->boolean('descuenta_bodega')->default(true)->after('estado');
        });
    }

    public function down(): void
    {
        Schema::table('viajes_camion', function (Blueprint $table) {
            $table->dropColumn('descuenta_bodega');
        });
    }
};
