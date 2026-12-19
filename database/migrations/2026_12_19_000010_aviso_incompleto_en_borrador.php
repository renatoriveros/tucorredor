<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Crear un inmueble rápido: el aviso puede quedar en borrador sin título ni descripción.
 * Se exigen recién al enviarlo a revisión (StorePropiedadRequest y RevisionPublicacionService::enviar).
 *
 * Tabla: publicaciones_propiedad (titulo y descripcion pasan a aceptar null).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publicaciones_propiedad', function (Blueprint $table) {
            $table->string('titulo', 200)->nullable()->change();
            $table->text('descripcion')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Antes de volver a NOT NULL, los borradores sin texto quedan con texto vacío.
        DB::table('publicaciones_propiedad')->whereNull('titulo')->update(['titulo' => '']);
        DB::table('publicaciones_propiedad')->whereNull('descripcion')->update(['descripcion' => '']);

        Schema::table('publicaciones_propiedad', function (Blueprint $table) {
            $table->string('titulo', 200)->nullable(false)->change();
            $table->text('descripcion')->nullable(false)->change();
        });
    }
};
