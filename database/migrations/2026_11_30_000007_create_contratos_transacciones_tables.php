<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas: contratos_arriendo, transacciones_ventas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contratos_arriendo', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('propiedad_id')->comment('FK hacia propiedades');
            $table->unsignedBigInteger('arrendatario_id')->comment('FK hacia persona_roles (rol Demandante / Inquilino)');
            $table->unsignedBigInteger('corredor_administrador_id')->nullable()->comment('FK hacia corredores');
            $table->decimal('canon_arriendo_monto', 12, 2);
            $table->enum('moneda', ['CLP', 'UF'])->default('CLP');
            $table->decimal('monto_garantia', 12, 2)->default(0.00);
            $table->tinyInteger('dia_pago_mensual')->default(5);
            $table->enum('tipo_reajuste', ['ipc_semestral', 'ipc_anual', 'uf_diaria', 'sin_reajuste'])->default('ipc_semestral');
            $table->date('fecha_inicio');
            $table->date('fecha_termino');
            $table->enum('estado_contrato', ['activo', 'vacante', 'en_negociacion', 'en_mora', 'finalizado'])->default('activo');
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('arrendatario_id', 'fk_contratos_arrendatario')->references('id')->on('persona_roles')->restrictOnDelete();
            $table->foreign('corredor_administrador_id', 'fk_contratos_corredor')->references('id')->on('corredores')->nullOnDelete();
            $table->foreign('propiedad_id', 'fk_contratos_propiedad')->references('id')->on('propiedades')->cascadeOnDelete();
        });

        Schema::create('transacciones_ventas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mesa_negociacion_id');
            $table->unsignedBigInteger('propiedad_id');
            $table->unsignedBigInteger('publicacion_id')->nullable();
            $table->unsignedBigInteger('corredor_principal_id');
            $table->unsignedBigInteger('corredor_colaborador_id')->nullable();
            $table->enum('tipo_operacion', ['arriendo', 'venta', 'arriendo_con_opcion_compra']);
            $table->decimal('monto_operacion_total', 14, 2);
            $table->enum('moneda', ['CLP', 'UF', 'USD'])->default('CLP');
            $table->decimal('porcentaje_comision_total', 5, 2);
            $table->decimal('monto_comision_total', 12, 2);
            $table->decimal('split_comision_corredor_1_pct', 5, 2)->default(100.00);
            $table->decimal('split_comision_corredor_2_pct', 5, 2)->default(0.00);
            $table->unsignedBigInteger('cuenta_bancaria_liquidacion_id')->nullable();
            $table->enum('estado_transaccion', ['pendiente_cobro', 'comision_cobrada', 'liquidada', 'anulada'])->default('pendiente_cobro');
            $table->timestamp('fecha_cierre')->useCurrent();

            $table->unique(['mesa_negociacion_id'], 'transacciones_ventas_mesa_negociacion_id_unique');

            $table->foreign('corredor_colaborador_id', 'fk_transacciones_corredor_colaborador')->references('id')->on('corredores')->nullOnDelete();
            $table->foreign('corredor_principal_id', 'fk_transacciones_corredor_principal')->references('id')->on('corredores')->restrictOnDelete();
            $table->foreign('cuenta_bancaria_liquidacion_id', 'fk_transacciones_cuenta_bancaria')->references('id')->on('cuentas_bancarias')->nullOnDelete();
            $table->foreign('mesa_negociacion_id', 'fk_transacciones_mesa')->references('id')->on('mesas_negociacion')->restrictOnDelete();
            $table->foreign('propiedad_id', 'fk_transacciones_propiedad')->references('id')->on('propiedades')->restrictOnDelete();
            $table->foreign('publicacion_id', 'fk_transacciones_publicacion')->references('id')->on('publicaciones_propiedad')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transacciones_ventas');
        Schema::dropIfExists('contratos_arriendo');
    }
};
