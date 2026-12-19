<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Consultas que dejan las visitas desde la ficha pública de un aviso ("Contactar al corredor").
 * El corredor del aviso las ve en su panel (Corredor/ConsultaController). No piden cuenta:
 * por eso se guardan nombre, correo y teléfono tal como los escribió la visita.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('consultas_aviso', function (Blueprint $table) {
            $table->id('id_consulta_aviso');
            $table->foreignId('id_publicacion')
                ->constrained('publicaciones_propiedad', 'id_publicacion')->cascadeOnDelete();
            $table->string('nombre', 60);
            $table->string('correo', 80);
            $table->string('telefono', 16)->nullable();
            $table->string('mensaje', 1000);
            $table->boolean('leida')->default(false);
            $table->timestamp('created_at')->useCurrent();

            // La bandeja del corredor: por aviso, las no leídas y las más recientes primero.
            $table->index(['id_publicacion', 'leida', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultas_aviso');
    }
};
