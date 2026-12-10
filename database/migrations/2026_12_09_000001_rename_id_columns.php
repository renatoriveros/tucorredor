<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Renombra la llave primaria de las tablas del negocio: id -> Id_<tabla>
 * (ej. personas.id -> personas.Id_personas).
 *
 * Las llaves foráneas conservan su nombre (persona_id, etc.) y la base de datos
 * las re-apunta sola a la columna renombrada.
 *
 * Las tablas propias de Laravel (users, teams, jobs, ...) siguen usando `id`.
 */
return new class extends Migration
{
    private const TABLAS = [
        'regiones',
        'provincias',
        'comunas',
        'tipos_documento',
        'entidades_roles',
        'bancos',
        'tipos_propiedad',
        'catalogo_caracteristicas',
        'planes_suscripcion',
        'tipos_mensaje',
        'etapas_plantilla',
        'direcciones',
        'personas',
        'contactos',
        'persona_roles',
        'cuentas_bancarias',
        'corredores',
        'zonas_corredor',
        'propiedades',
        'propiedad_caracteristicas',
        'propiedad_multimedia',
        'seguros_propiedad',
        'servicios_basicos_propiedad',
        'mandatos_propiedad',
        'publicaciones_propiedad',
        'interacciones_buscador_telemetria',
        'mesas_negociacion',
        'mesa_negociacion_etapas',
        'mesa_mensajes',
        'contratos_arriendo',
        'transacciones_ventas',
    ];

    public function up(): void
    {
        foreach (self::TABLAS as $tabla) {
            Schema::table($tabla, function (Blueprint $table) use ($tabla) {
                $table->renameColumn('id', "Id_$tabla");
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLAS as $tabla) {
            Schema::table($tabla, function (Blueprint $table) use ($tabla) {
                $table->renameColumn("Id_$tabla", 'id');
            });
        }
    }
};
