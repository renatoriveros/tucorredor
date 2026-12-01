<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Llaves foráneas circulares (las tablas se referencian mutuamente).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personas', function (Blueprint $table) {
            $table->foreign('contacto_principal_id', 'fk_personas_contacto_principal')->references('id')->on('contactos')->nullOnDelete();
        });

        Schema::table('mesas_negociacion', function (Blueprint $table) {
            $table->foreign('etapa_actual_id', 'fk_mesas_etapa_actual')->references('id')->on('mesa_negociacion_etapas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('mesas_negociacion', function (Blueprint $table) {
            $table->dropForeign('fk_mesas_etapa_actual');
        });

        Schema::table('personas', function (Blueprint $table) {
            $table->dropForeign('fk_personas_contacto_principal');
        });
    }
};
