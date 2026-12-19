<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Revisión de avisos antes de salir en la vitrina (fase 1 de la portada pública).
 *
 *   borrador ─[enviar]─► en_revision ─[aprobar]─► activa (se ve en la vitrina)
 *                             └─[rechazar + motivo]─► rechazada ─[corregir y reenviar]─► en_revision
 *
 * Tablas:
 *   publicaciones_propiedad: estados en_revision y rechazada; slug (URL pública), fecha_envio_revision;
 *     fecha_publicacion pasa a ser la de la aprobación (vacía mientras no se publique).
 *   revisiones_publicacion (nueva): historial de aprobaciones y rechazos, con quién y por qué.
 *   entidades_roles: rol 6 Administrador (equipo TuCorredor, revisa los avisos).
 *
 * Los avisos que ya estaban "activa" quedan aprobados (decisión del equipo) y reciben su slug.
 * Lógica: RevisionPublicacionService.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publicaciones_propiedad', function (Blueprint $table) {
            $table->enum('estado_publicacion', ['borrador', 'en_revision', 'rechazada', 'activa', 'pausada', 'cerrada_exito', 'cancelada'])
                ->default('borrador')->change();
            $table->timestamp('fecha_publicacion')->nullable()->default(null)->change();
            $table->string('slug', 180)->nullable()->unique()->after('titulo');
            $table->timestamp('fecha_envio_revision')->nullable()->after('estado_publicacion');
            $table->index(['estado_publicacion', 'operacion']);
        });

        Schema::create('revisiones_publicacion', function (Blueprint $table) {
            $table->id('id_revision_publicacion');
            $table->foreignId('id_publicacion')->constrained('publicaciones_propiedad', 'id_publicacion')->cascadeOnDelete();
            $table->foreignId('id_revisor_persona_rol')->constrained('persona_roles', 'id_persona_rol');
            $table->enum('resultado', ['aprobada', 'rechazada']);
            $table->string('motivo', 500)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        DB::table('entidades_roles')->updateOrInsert(
            ['id_entidad_rol' => 6],
            ['nombre_rol' => 'Administrador', 'descripcion' => 'Equipo TuCorredor: revisa y aprueba los avisos antes de la vitrina'],
        );

        // Un aviso que nunca se aprobó no tiene fecha de publicación.
        DB::table('publicaciones_propiedad')
            ->whereNotIn('estado_publicacion', ['activa', 'pausada', 'cerrada_exito'])
            ->update(['fecha_publicacion' => null]);

        // Los que ya estaban publicados quedan aprobados: se les da su URL pública.
        DB::table('publicaciones_propiedad as pub')
            ->join('propiedades as p', 'p.id_propiedad', '=', 'pub.id_propiedad')
            ->join('tipos_propiedad as t', 't.id_tipo_propiedad', '=', 'p.id_tipo_propiedad')
            ->join('direcciones as d', 'd.id_direccion', '=', 'p.id_direccion')
            ->join('comunas as c', 'c.id_comuna', '=', 'd.id_comuna')
            ->whereIn('pub.estado_publicacion', ['activa', 'pausada', 'cerrada_exito'])
            ->select(['pub.id_publicacion', 'pub.operacion', 't.nombre as tipo', 'c.nombre as comuna'])
            ->orderBy('pub.id_publicacion')
            ->get()
            ->each(fn ($fila) => DB::table('publicaciones_propiedad')
                ->where('id_publicacion', $fila->id_publicacion)
                ->update(['slug' => Str::slug("{$fila->tipo} {$fila->operacion} {$fila->comuna}").'-'.$fila->id_publicacion]));
    }

    public function down(): void
    {
        Schema::dropIfExists('revisiones_publicacion');

        DB::table('publicaciones_propiedad')->where('estado_publicacion', 'en_revision')->update(['estado_publicacion' => 'borrador']);
        DB::table('publicaciones_propiedad')->where('estado_publicacion', 'rechazada')->update(['estado_publicacion' => 'borrador']);

        Schema::table('publicaciones_propiedad', function (Blueprint $table) {
            $table->dropIndex(['estado_publicacion', 'operacion']);
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'fecha_envio_revision']);
            $table->enum('estado_publicacion', ['borrador', 'activa', 'pausada', 'cerrada_exito', 'cancelada'])->default('activa')->change();
            $table->timestamp('fecha_publicacion')->useCurrent()->change();
        });

        DB::table('persona_roles')->where('id_entidad_rol', 6)->delete();
        DB::table('entidades_roles')->where('id_entidad_rol', 6)->delete();
    }
};
