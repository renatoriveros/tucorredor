<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas: propiedades, propiedad_caracteristicas, propiedad_multimedia, seguros_propiedad, servicios_basicos_propiedad, mandatos_propiedad.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('propiedades', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('propietario_id')->comment('FK hacia persona_roles (Ofertante)');
            $table->unsignedInteger('tipo_propiedad_id')->comment('FK hacia tipos_propiedad');
            $table->unsignedBigInteger('direccion_id')->comment('FK hacia direcciones (Calle, N°, Comuna)');
            $table->string('rol_avaluo', 50)->nullable()->comment('Rol SII (ej: 107-074)');
            $table->decimal('superficie_util_m2', 10, 2)->nullable();
            $table->decimal('superficie_total_m2', 10, 2);
            $table->integer('anio_construccion')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('direccion_id', 'fk_propiedades_direccion')->references('id')->on('direcciones')->restrictOnDelete();
            $table->foreign('propietario_id', 'fk_propiedades_propietario_rol')->references('id')->on('persona_roles')->restrictOnDelete();
            $table->foreign('tipo_propiedad_id', 'fk_propiedades_tipo')->references('id')->on('tipos_propiedad')->restrictOnDelete();
        });

        Schema::create('propiedad_caracteristicas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('propiedad_id');
            $table->unsignedInteger('caracteristica_id');
            $table->string('valor', 255);

            $table->unique(['propiedad_id', 'caracteristica_id'], 'propiedad_caracteristica_unica');

            $table->foreign('caracteristica_id', 'fk_propiedad_caracteristicas_catalogo')->references('id')->on('catalogo_caracteristicas')->cascadeOnDelete();
            $table->foreign('propiedad_id', 'fk_propiedad_caracteristicas_propiedad')->references('id')->on('propiedades')->cascadeOnDelete();
        });

        Schema::create('propiedad_multimedia', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('propiedad_id');
            $table->enum('tipo_media', ['imagen', 'video', 'tour_360', 'plano_pdf'])->default('imagen');
            $table->string('url', 500);
            $table->integer('orden')->default(1);
            $table->boolean('es_portada')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('propiedad_id', 'fk_propiedad_multimedia_propiedad')->references('id')->on('propiedades')->cascadeOnDelete();
        });

        Schema::create('seguros_propiedad', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('propiedad_id');
            $table->enum('tipo_seguro', ['incendio_sismo', 'arriendo_garantizado', 'responsabilidad_civil']);
            $table->string('compania_aseguradora', 100);
            $table->string('numero_poliza', 100);
            $table->decimal('monto_cobertura', 14, 2);
            $table->enum('moneda', ['CLP', 'UF'])->default('UF');
            $table->date('fecha_inicio');
            $table->date('fecha_vencimiento');
            $table->enum('estado', ['vigente', 'vencido', 'en_tramite', 'cancelado'])->default('vigente');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('propiedad_id', 'fk_seguros_propiedad')->references('id')->on('propiedades')->cascadeOnDelete();
        });

        Schema::create('servicios_basicos_propiedad', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('propiedad_id');
            $table->enum('tipo_servicio', ['agua', 'luz', 'gas', 'gasto_comun', 'contribuciones', 'aseo_municipal']);
            $table->string('proveedor_nombre', 100);
            $table->string('identificador_cliente', 100);
            $table->enum('estado_deuda', ['al_dia', 'pendiente', 'en_mora', 'no_enlazado'])->default('al_dia');
            $table->decimal('monto_deuda', 12, 2)->default(0.00);
            $table->date('fecha_vencimiento')->nullable();
            $table->timestamp('ultima_actualizacion')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('propiedad_id', 'fk_servicios_basicos_propiedad')->references('id')->on('propiedades')->cascadeOnDelete();
        });

        Schema::create('mandatos_propiedad', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('propiedad_id');
            $table->unsignedBigInteger('corredor_id');
            $table->string('codigo_interno_corredor', 50)->nullable();
            $table->enum('tipo_mandato', ['exclusivo', 'abierto'])->default('abierto');
            $table->decimal('comision_pactada_pct', 5, 2)->default(2.00);
            $table->text('notas_confidenciales_llaves')->nullable();
            $table->boolean('permite_canje')->default(true);
            $table->decimal('split_canje_pct', 5, 2)->default(50.00);
            $table->enum('estado_mandato', ['activo', 'revocado', 'finalizado_exito', 'vencido'])->default('activo');
            $table->date('fecha_inicio');
            $table->date('fecha_termino')->nullable();

            $table->foreign('corredor_id', 'fk_mandatos_corredor')->references('id')->on('corredores')->cascadeOnDelete();
            $table->foreign('propiedad_id', 'fk_mandatos_propiedad')->references('id')->on('propiedades')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mandatos_propiedad');
        Schema::dropIfExists('servicios_basicos_propiedad');
        Schema::dropIfExists('seguros_propiedad');
        Schema::dropIfExists('propiedad_multimedia');
        Schema::dropIfExists('propiedad_caracteristicas');
        Schema::dropIfExists('propiedades');
    }
};
