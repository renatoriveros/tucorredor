<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Elimina las dos dependencias circulares del esquema:
 *
 * 1. personas.contacto_principal_id -> contactos (y contactos.persona_id -> personas).
 *    El contacto principal ya se marca con contactos.es_principal; ahora es la única fuente.
 *
 * 2. mesas_negociacion.etapa_actual_id -> mesa_negociacion_etapas (y la etapa apunta a la mesa).
 *    La etapa actual es la que tiene estado_etapa = 'en_curso'.
 *
 * Una columna generada + índice único garantiza en la base de datos que haya como máximo
 * un contacto principal por persona y una etapa en curso por mesa.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Sincroniza es_principal con contacto_principal_id antes de borrar la columna.
        DB::statement('
            UPDATE contactos
            SET es_principal = (id = (SELECT p.contacto_principal_id FROM personas p WHERE p.id = contactos.persona_id))
            WHERE persona_id IN (SELECT id FROM personas WHERE contacto_principal_id IS NOT NULL)
        ');

        Schema::table('personas', function (Blueprint $table) {
            $table->dropForeign($this->foreignKey('fk_personas_contacto_principal', 'contacto_principal_id'));
            $table->dropColumn('contacto_principal_id');
        });

        Schema::table('contactos', function (Blueprint $table) {
            $table->unsignedBigInteger('persona_principal_id')->nullable()
                ->virtualAs('CASE WHEN es_principal THEN persona_id END')
                ->comment('Solo para el índice único: un contacto principal por persona');
            $table->unique('persona_principal_id', 'uq_contactos_un_principal_por_persona');
        });

        Schema::table('mesas_negociacion', function (Blueprint $table) {
            $table->dropForeign($this->foreignKey('fk_mesas_etapa_actual', 'etapa_actual_id'));
            $table->dropColumn('etapa_actual_id');
        });

        Schema::table('mesa_negociacion_etapas', function (Blueprint $table) {
            $table->unsignedBigInteger('mesa_en_curso_id')->nullable()
                ->virtualAs("CASE WHEN estado_etapa = 'en_curso' THEN mesa_negociacion_id END")
                ->comment('Solo para el índice único: una etapa en curso por mesa');
            $table->unique('mesa_en_curso_id', 'uq_etapas_una_en_curso_por_mesa');
        });
    }

    /**
     * MySQL borra la llave por su nombre; SQLite (tests) solo por sus columnas.
     *
     * @return string|array<int, string>
     */
    private function foreignKey(string $name, string $column): string|array
    {
        return Schema::getConnection()->getDriverName() === 'sqlite' ? [$column] : $name;
    }

    public function down(): void
    {
        Schema::table('mesa_negociacion_etapas', function (Blueprint $table) {
            $table->dropUnique('uq_etapas_una_en_curso_por_mesa');
            $table->dropColumn('mesa_en_curso_id');
        });

        Schema::table('mesas_negociacion', function (Blueprint $table) {
            $table->unsignedBigInteger('etapa_actual_id')->nullable()->after('publicacion_id');
            $table->foreign('etapa_actual_id', 'fk_mesas_etapa_actual')->references('id')->on('mesa_negociacion_etapas')->nullOnDelete();
        });

        DB::statement("
            UPDATE mesas_negociacion
            SET etapa_actual_id = (
                SELECT e.id FROM mesa_negociacion_etapas e
                WHERE e.mesa_negociacion_id = mesas_negociacion.id AND e.estado_etapa = 'en_curso'
            )
        ");

        Schema::table('contactos', function (Blueprint $table) {
            $table->dropUnique('uq_contactos_un_principal_por_persona');
            $table->dropColumn('persona_principal_id');
        });

        Schema::table('personas', function (Blueprint $table) {
            $table->unsignedBigInteger('contacto_principal_id')->nullable()->after('direccion_id');
            $table->foreign('contacto_principal_id', 'fk_personas_contacto_principal')->references('id')->on('contactos')->nullOnDelete();
        });

        DB::statement('
            UPDATE personas
            SET contacto_principal_id = (
                SELECT c.id FROM contactos c WHERE c.persona_id = personas.id AND c.es_principal = 1
            )
        ');
    }
};
