<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Antecedentes legales de la propiedad (paso 3 de "Crear inmueble"): inscripción en el Conservador
 * de Bienes Raíces (fojas, número y año) y el avalúo fiscal del SII. Todo opcional.
 *
 * Tabla: propiedades. Seguros y servicios básicos ya tenían sus tablas (seguros_propiedad,
 * servicios_basicos_propiedad). Reglas: Requests/Concerns/ReglasLegal ↔ lib/propiedades/reglas-legal.ts.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('propiedades', function (Blueprint $table) {
            $table->string('conservador', 100)->nullable()->after('estado_ocupacion');
            $table->string('inscripcion_fojas', 6)->nullable()->after('conservador');
            $table->string('inscripcion_numero', 7)->nullable()->after('inscripcion_fojas');
            $table->unsignedSmallInteger('inscripcion_anio')->nullable()->after('inscripcion_numero');
            $table->unsignedBigInteger('avaluo_fiscal')->nullable()->after('inscripcion_anio');
        });
    }

    public function down(): void
    {
        Schema::table('propiedades', function (Blueprint $table) {
            $table->dropColumn(['conservador', 'inscripcion_fojas', 'inscripcion_numero', 'inscripcion_anio', 'avaluo_fiscal']);
        });
    }
};
