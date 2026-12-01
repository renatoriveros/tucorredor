<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas: direcciones, personas, contactos, persona_roles, cuentas_bancarias.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('direcciones', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('comuna_id');
            $table->string('calle', 150);
            $table->string('numero', 30);
            $table->string('depto_casa_oficina', 50)->nullable();
            $table->string('villa_condominio', 150)->nullable();
            $table->string('codigo_postal', 20)->nullable();
            $table->decimal('latitud', 10, 8)->nullable();
            $table->decimal('longitud', 11, 8)->nullable();
            $table->string('referencia', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('comuna_id', 'fk_direcciones_comuna')->references('id')->on('comunas')->restrictOnDelete();
        });

        Schema::create('personas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedInteger('tipo_documento_id');
            $table->string('numero_documento', 20);
            $table->string('nombres', 100);
            $table->string('apellidos', 100)->nullable();
            $table->unsignedBigInteger('direccion_id')->nullable();
            $table->unsignedBigInteger('contacto_principal_id')->nullable();
            $table->date('fecha_nacimiento')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['numero_documento'], 'personas_numero_documento_unique');
            $table->unique(['user_id'], 'uq_personas_user_id');

            $table->foreign('direccion_id', 'fk_personas_direccion')->references('id')->on('direcciones')->nullOnDelete();
            $table->foreign('tipo_documento_id', 'fk_personas_tipo_documento')->references('id')->on('tipos_documento')->restrictOnDelete();
        });

        Schema::create('contactos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('persona_id');
            $table->enum('tipo_contacto', ['email', 'telefono_movil', 'telefono_fijo', 'whatsapp']);
            $table->string('valor_contacto', 150);
            $table->boolean('es_principal')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('persona_id', 'fk_contactos_persona')->references('id')->on('personas')->cascadeOnDelete();
        });

        Schema::create('persona_roles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('persona_id');
            $table->unsignedInteger('entidad_rol_id');
            $table->boolean('activo')->default(true);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['persona_id', 'entidad_rol_id'], 'persona_rol_unico');

            $table->foreign('entidad_rol_id', 'fk_persona_roles_entidad_rol')->references('id')->on('entidades_roles')->restrictOnDelete();
            $table->foreign('persona_id', 'fk_persona_roles_persona')->references('id')->on('personas')->cascadeOnDelete();
        });

        Schema::create('cuentas_bancarias', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('persona_rol_id')->comment('FK hacia persona_roles');
            $table->unsignedInteger('banco_id');
            $table->enum('tipo_cuenta_bancaria', ['corriente', 'vista', 'ahorro', 'rut']);
            $table->string('numero_cuenta_bancaria', 50);
            $table->string('rut_titular', 20);
            $table->string('nombre_titular', 150);
            $table->string('correo_notificacion', 150)->nullable();
            $table->boolean('es_principal')->default(false);
            $table->boolean('activo')->default(true);
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('banco_id', 'fk_cuentas_bancarias_banco')->references('id')->on('bancos')->restrictOnDelete();
            $table->foreign('persona_rol_id', 'fk_cuentas_bancarias_persona_rol')->references('id')->on('persona_roles')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cuentas_bancarias');
        Schema::dropIfExists('persona_roles');
        Schema::dropIfExists('contactos');
        Schema::dropIfExists('personas');
        Schema::dropIfExists('direcciones');
    }
};
