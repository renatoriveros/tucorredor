<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas: regiones, provincias, comunas, tipos_documento, entidades_roles, bancos, tipos_propiedad, catalogo_caracteristicas, planes_suscripcion, tipos_mensaje, etapas_plantilla.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regiones', function (Blueprint $table) {
            $table->increments('id');
            $table->string('numero', 5)->comment('1 al 16');
            $table->string('nombre', 100);
            $table->integer('orden_geografico')->comment('1: Arica a 16: Magallanes');
            $table->boolean('activo')->default(true);
        });

        Schema::create('provincias', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('region_id');
            $table->string('nombre', 100);
            $table->boolean('activo')->default(true);

            $table->foreign('region_id', 'fk_provincias_region')->references('id')->on('regiones')->cascadeOnDelete();
        });

        Schema::create('comunas', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('provincia_id');
            $table->unsignedInteger('region_id');
            $table->string('nombre', 100);
            $table->string('codigo_postal_default', 10)->nullable();
            $table->boolean('activo')->default(true);

            $table->foreign('provincia_id', 'fk_comunas_provincia')->references('id')->on('provincias')->cascadeOnDelete();
            $table->foreign('region_id', 'fk_comunas_region')->references('id')->on('regiones')->cascadeOnDelete();
        });

        Schema::create('tipos_documento', function (Blueprint $table) {
            $table->increments('id');
            $table->string('codigo', 20);
            $table->string('nombre', 50);

            $table->unique(['codigo'], 'tipos_documento_codigo_unique');
        });

        Schema::create('entidades_roles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nombre_rol', 50);
            $table->string('descripcion', 255)->nullable();

            $table->unique(['nombre_rol'], 'entidades_roles_nombre_rol_unique');
        });

        Schema::create('bancos', function (Blueprint $table) {
            $table->increments('id');
            $table->string('codigo_sbif', 10);
            $table->string('nombre', 100);
            $table->boolean('activo')->default(true);

            $table->unique(['codigo_sbif'], 'bancos_codigo_sbif_unique');
        });

        Schema::create('tipos_propiedad', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nombre', 50);
            $table->boolean('activo')->default(true);

            $table->unique(['nombre'], 'tipos_propiedad_nombre_unique');
        });

        Schema::create('catalogo_caracteristicas', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nombre', 100);
            $table->enum('categoria', ['distribucion', 'equipamiento', 'seguridad', 'reglas']);
            $table->enum('tipo_dato', ['entero', 'decimal', 'booleano', 'texto']);
            $table->string('unidad_medida', 20)->nullable();
            $table->boolean('activo')->default(true);

            $table->unique(['nombre'], 'catalogo_caracteristicas_nombre_unique');
        });

        Schema::create('planes_suscripcion', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nombre', 50);
            $table->decimal('precio_mensual', 12, 2)->default(0.00);
            $table->integer('limite_propiedades');
            $table->boolean('incluye_busqueda_plus')->default(false);
            $table->boolean('activo')->default(true);
        });

        Schema::create('tipos_mensaje', function (Blueprint $table) {
            $table->increments('id');
            $table->string('codigo', 50)->comment('texto, oferta, contraoferta, visita, servicio, acuerdo');
            $table->string('nombre', 100);
            $table->string('componente_ui', 50)->comment('Nombre del componente React a renderizar');

            $table->unique(['codigo'], 'tipos_mensaje_codigo_unique');
        });

        Schema::create('etapas_plantilla', function (Blueprint $table) {
            $table->increments('id');
            $table->enum('tipo_mesa', ['captacion', 'arriendo_demandante', 'venta_demandante', 'canje_inter_corredor', 'servicio_complementario']);
            $table->integer('orden_etapa');
            $table->string('nombre_etapa', 100);
            $table->integer('dias_sla')->nullable()->comment('Plazo sugerido para calcular fecha_limite');
            $table->boolean('es_final')->default(false);
            $table->boolean('activo')->default(true);

            $table->unique(['tipo_mesa', 'orden_etapa'], 'uq_etapas_plantilla_tipo_orden');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('etapas_plantilla');
        Schema::dropIfExists('tipos_mensaje');
        Schema::dropIfExists('planes_suscripcion');
        Schema::dropIfExists('catalogo_caracteristicas');
        Schema::dropIfExists('tipos_propiedad');
        Schema::dropIfExists('bancos');
        Schema::dropIfExists('entidades_roles');
        Schema::dropIfExists('tipos_documento');
        Schema::dropIfExists('comunas');
        Schema::dropIfExists('provincias');
        Schema::dropIfExists('regiones');
    }
};
