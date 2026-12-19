<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Dar de baja" una propiedad en vez de borrarla: borrarla arrastraría en cascada sus contratos de
 * arriendo y mesas de negociación. Las que ya existen quedan activas.
 *
 * Tabla: propiedades. Lógica: PropiedadBajaService. Reglas: BajaPropiedadRequest ↔ lib/propiedades/reglas-baja.ts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('propiedades', function (Blueprint $table) {
            $table->boolean('activa')->default(true)->after('avaluo_fiscal');
            $table->dateTime('fecha_baja')->nullable()->after('activa');
            $table->string('motivo_baja', 150)->nullable()->after('fecha_baja');
            $table->index('activa');
        });
    }

    public function down(): void
    {
        Schema::table('propiedades', function (Blueprint $table) {
            $table->dropIndex(['activa']);
            $table->dropColumn(['activa', 'fecha_baja', 'motivo_baja']);
        });
    }
};
