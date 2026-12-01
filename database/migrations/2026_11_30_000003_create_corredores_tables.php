<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas: corredores, zonas_corredor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('corredores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('persona_id');
            $table->string('rut_agencia', 20)->nullable();
            $table->string('nombre_agencia', 150);
            $table->string('licencia_certificacion', 100)->nullable();
            $table->string('telefono_comercial', 30);
            $table->unsignedInteger('plan_id');
            $table->decimal('comision_default_pct', 5, 2)->default(8.00);
            $table->unsignedBigInteger('cuenta_bancaria_principal_id')->nullable();
            $table->decimal('calificacion_promedio', 3, 2)->default(5.00);
            $table->boolean('activo')->default(true);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['persona_id'], 'corredores_persona_id_unique');

            $table->foreign('cuenta_bancaria_principal_id', 'fk_corredores_cuenta_bancaria')->references('id')->on('cuentas_bancarias')->nullOnDelete();
            $table->foreign('persona_id', 'fk_corredores_persona')->references('id')->on('personas')->cascadeOnDelete();
            $table->foreign('plan_id', 'fk_corredores_plan')->references('id')->on('planes_suscripcion')->restrictOnDelete();
        });

        Schema::create('zonas_corredor', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('corredor_id');
            $table->unsignedInteger('region_id');
            $table->unsignedInteger('comuna_id');
            $table->boolean('es_principal')->default(false);
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('comuna_id', 'fk_zonas_corredor_comuna')->references('id')->on('comunas')->cascadeOnDelete();
            $table->foreign('corredor_id', 'fk_zonas_corredor_corredor')->references('id')->on('corredores')->cascadeOnDelete();
            $table->foreign('region_id', 'fk_zonas_corredor_region')->references('id')->on('regiones')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zonas_corredor');
        Schema::dropIfExists('corredores');
    }
};
