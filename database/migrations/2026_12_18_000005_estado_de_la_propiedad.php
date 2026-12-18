<?php

use App\Models\Propiedad;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Estado de la propiedad al captarla: cómo está (conservación) y quién la ocupa (ocupación).
 *
 * Tabla: propiedades. Opcionales: las propiedades ya guardadas quedan en null ("sin informar").
 * Los valores permitidos están en Propiedad::CONSERVACION y Propiedad::OCUPACION.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('propiedades', function (Blueprint $table) {
            $table->enum('estado_conservacion', Propiedad::CONSERVACION)->nullable()->after('anio_construccion');
            $table->enum('estado_ocupacion', Propiedad::OCUPACION)->nullable()->after('estado_conservacion');
        });
    }

    public function down(): void
    {
        Schema::table('propiedades', function (Blueprint $table) {
            $table->dropColumn(['estado_conservacion', 'estado_ocupacion']);
        });
    }
};
