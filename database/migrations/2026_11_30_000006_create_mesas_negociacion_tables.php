<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas: mesas_negociacion, mesa_negociacion_etapas, mesa_mensajes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mesas_negociacion', function (Blueprint $table) {
            $table->id();
            $table->enum('tipo_mesa', ['captacion', 'arriendo_demandante', 'venta_demandante', 'canje_inter_corredor', 'servicio_complementario']);
            $table->unsignedBigInteger('corredor_id');
            $table->unsignedBigInteger('contraparte_persona_rol_id');
            $table->unsignedBigInteger('propiedad_id');
            $table->unsignedBigInteger('publicacion_id')->nullable();
            $table->unsignedBigInteger('etapa_actual_id')->nullable();
            $table->enum('estado_general', ['abierta', 'ganada', 'perdida', 'suspendida'])->default('abierta');
            $table->decimal('comision_split_pct', 5, 2)->default(50.00);
            $table->timestamp('fecha_inicio')->useCurrent();
            $table->timestamp('fecha_fin')->nullable();

            $table->foreign('contraparte_persona_rol_id', 'fk_mesas_contraparte_rol')->references('id')->on('persona_roles');
            $table->foreign('corredor_id', 'fk_mesas_corredor')->references('id')->on('corredores')->cascadeOnDelete();
            $table->foreign('propiedad_id', 'fk_mesas_propiedad')->references('id')->on('propiedades')->cascadeOnDelete();
            $table->foreign('publicacion_id', 'fk_mesas_publicacion')->references('id')->on('publicaciones_propiedad')->nullOnDelete();
        });

        Schema::create('mesa_negociacion_etapas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mesa_negociacion_id');
            $table->unsignedInteger('etapa_plantilla_id')->nullable();
            $table->integer('orden_etapa');
            $table->string('nombre_etapa', 100);
            $table->enum('estado_etapa', ['pendiente', 'en_curso', 'completada', 'omitida'])->default('pendiente');
            $table->timestamp('fecha_inicio')->useCurrent();
            $table->timestamp('fecha_limite')->nullable();
            $table->timestamp('fecha_completado')->nullable();
            $table->text('notas_etapa')->nullable();

            $table->foreign('etapa_plantilla_id', 'fk_etapas_plantilla')->references('id')->on('etapas_plantilla');
            $table->foreign('mesa_negociacion_id', 'fk_etapas_mesa')->references('id')->on('mesas_negociacion')->cascadeOnDelete();
        });

        Schema::create('mesa_mensajes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mesa_negociacion_id');
            $table->unsignedBigInteger('emisor_persona_rol_id');
            $table->unsignedInteger('tipo_mensaje_id');
            $table->text('contenido_texto');
            $table->decimal('monto_asociado', 14, 2)->nullable();
            $table->enum('estado_propuesta', ['pendiente', 'aceptada', 'rechazada', 'sin_estado'])->default('sin_estado');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['mesa_negociacion_id', 'created_at'], 'idx_chat_cronologico');

            $table->foreign('emisor_persona_rol_id', 'fk_mensajes_emisor')->references('id')->on('persona_roles')->restrictOnDelete();
            $table->foreign('mesa_negociacion_id', 'fk_mensajes_mesa')->references('id')->on('mesas_negociacion')->cascadeOnDelete();
            $table->foreign('tipo_mensaje_id', 'fk_mensajes_tipo')->references('id')->on('tipos_mensaje')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mesa_mensajes');
        Schema::dropIfExists('mesa_negociacion_etapas');
        Schema::dropIfExists('mesas_negociacion');
    }
};
