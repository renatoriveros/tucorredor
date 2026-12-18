<?php

use Database\Seeders\Datos\Caracteristicas;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Completa el catálogo de características: Seguridad, más distribución y equipamiento, y la
 * categoría nueva "edificio" (espacios comunes: gimnasio, sala multiuso…).
 *
 * Tablas: catalogo_caracteristicas. La lista vive en Database\Seeders\Datos\Caracteristicas
 * (la misma que usa CatalogosSeeder). Inserta o actualiza por id, así que no toca las respuestas
 * ya guardadas en propiedad_caracteristicas.
 */
return new class extends Migration
{
    private const CATEGORIAS = ['distribucion', 'equipamiento', 'seguridad', 'reglas'];

    public function up(): void
    {
        Schema::table('catalogo_caracteristicas', function (Blueprint $table) {
            $table->enum('categoria', [...self::CATEGORIAS, 'edificio'])->change();
        });

        DB::table('catalogo_caracteristicas')->upsert(
            Caracteristicas::filas(),
            ['id_caracteristica'],
            ['nombre', 'categoria', 'tipo_dato', 'unidad_medida', 'opciones', 'activo'],
        );
    }

    public function down(): void
    {
        // Borrar del catálogo borra en cascada las respuestas de esas características.
        DB::table('catalogo_caracteristicas')->where('id_caracteristica', '>', 9)->delete();

        Schema::table('catalogo_caracteristicas', function (Blueprint $table) {
            $table->enum('categoria', self::CATEGORIAS)->change();
        });
    }
};
