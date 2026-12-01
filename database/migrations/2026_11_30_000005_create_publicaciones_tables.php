<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas: publicaciones_propiedad, interacciones_buscador_telemetria.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publicaciones_propiedad', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('propiedad_id');
            $table->unsignedBigInteger('corredor_id')->nullable();
            $table->unsignedBigInteger('publicador_persona_rol_id');
            $table->enum('operacion', ['arriendo', 'venta', 'arriendo_con_opcion_compra']);
            $table->string('titulo', 200);
            $table->text('descripcion');
            $table->decimal('precio', 14, 2);
            $table->enum('tipo_moneda_precio', ['CLP', 'UF', 'USD'])->default('CLP');
            $table->decimal('gastos_comunes_referenciales', 12, 2)->default(0.00);
            $table->boolean('mostrar_direccion_exacta')->default(false);
            $table->enum('estado_publicacion', ['borrador', 'activa', 'pausada', 'cerrada_exito', 'cancelada'])->default('activa');
            $table->boolean('es_destacada')->default(false);
            $table->integer('vistas_count')->default(0);
            $table->integer('likes_count')->default(0);
            $table->integer('guardados_count')->default(0);
            $table->integer('contactos_count')->default(0);
            $table->timestamp('fecha_publicacion')->useCurrent();
            $table->timestamp('fecha_cierre')->nullable();

            $table->foreign('corredor_id', 'fk_publicaciones_corredor')->references('id')->on('corredores')->cascadeOnDelete();
            $table->foreign('propiedad_id', 'fk_publicaciones_propiedad')->references('id')->on('propiedades')->cascadeOnDelete();
            $table->foreign('publicador_persona_rol_id', 'fk_publicaciones_publicador')->references('id')->on('persona_roles');
        });

        Schema::create('interacciones_buscador_telemetria', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('publicacion_id');
            $table->unsignedBigInteger('demandante_persona_rol_id')->nullable();
            $table->enum('tipo_evento', ['impresion', 'vista_detalle', 'like', 'guardado', 'compartido', 'clic_contacto']);
            $table->string('canal_envio', 50)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('demandante_persona_rol_id', 'fk_telemetria_demandante_rol')->references('id')->on('persona_roles');
            $table->foreign('publicacion_id', 'fk_telemetria_publicacion')->references('id')->on('publicaciones_propiedad')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interacciones_buscador_telemetria');
        Schema::dropIfExists('publicaciones_propiedad');
    }
};
