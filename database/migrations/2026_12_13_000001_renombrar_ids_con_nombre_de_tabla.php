<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Convención de nombres: cada id lleva el nombre de su tabla.
 *
 *   - Llave primaria: id_<tabla en singular>     (regiones.id      → regiones.id_region)
 *   - Llave foránea:  id_<nombre de la relación> (comunas.region_id → comunas.id_region,
 *                                                 propiedades.propietario_id → id_propietario)
 *
 * Solo tablas de negocio: las de Laravel (users, teams, sessions…) quedan igual, y también
 * personas.user_id, que apunta a users y se revisará junto con el login.
 *
 * Las llaves foráneas siguen funcionando: MySQL y SQLite actualizan sus referencias al renombrar.
 * Las dos columnas virtuales (un contacto principal por persona y una etapa en curso por mesa)
 * se calculan desde otra columna, así que se borran antes de renombrar y se vuelven a crear.
 */
return new class extends Migration
{
    /** @var array<string, string> tabla => nueva llave primaria */
    private const PRIMARIAS = [
        'regiones' => 'id_region',
        'provincias' => 'id_provincia',
        'comunas' => 'id_comuna',
        'tipos_documento' => 'id_tipo_documento',
        'entidades_roles' => 'id_entidad_rol',
        'bancos' => 'id_banco',
        'tipos_propiedad' => 'id_tipo_propiedad',
        'catalogo_caracteristicas' => 'id_caracteristica',
        'planes_suscripcion' => 'id_plan',
        'tipos_mensaje' => 'id_tipo_mensaje',
        'etapas_plantilla' => 'id_etapa_plantilla',
        'direcciones' => 'id_direccion',
        'personas' => 'id_persona',
        'contactos' => 'id_contacto',
        'persona_roles' => 'id_persona_rol',
        'cuentas_bancarias' => 'id_cuenta_bancaria',
        'corredores' => 'id_corredor',
        'zonas_corredor' => 'id_zona_corredor',
        'propiedades' => 'id_propiedad',
        'propiedad_caracteristicas' => 'id_propiedad_caracteristica',
        'propiedad_multimedia' => 'id_propiedad_multimedia',
        'seguros_propiedad' => 'id_seguro',
        'servicios_basicos_propiedad' => 'id_servicio_basico',
        'mandatos_propiedad' => 'id_mandato',
        'publicaciones_propiedad' => 'id_publicacion',
        'interacciones_buscador_telemetria' => 'id_interaccion',
        'mesas_negociacion' => 'id_mesa_negociacion',
        'mesa_negociacion_etapas' => 'id_mesa_negociacion_etapa',
        'mesa_mensajes' => 'id_mesa_mensaje',
        'contratos_arriendo' => 'id_contrato_arriendo',
        'transacciones_ventas' => 'id_transaccion_venta',
    ];

    /** @var array<string, array<int, string>> tabla => llaves foráneas "algo_id" que pasan a "id_algo" */
    private const FORANEAS = [
        'provincias' => ['region_id'],
        'comunas' => ['provincia_id', 'region_id'],
        'direcciones' => ['comuna_id'],
        'personas' => ['tipo_documento_id', 'direccion_id'],
        'contactos' => ['persona_id'],
        'persona_roles' => ['persona_id', 'entidad_rol_id'],
        'cuentas_bancarias' => ['persona_rol_id', 'banco_id'],
        'corredores' => ['persona_id', 'plan_id', 'cuenta_bancaria_principal_id'],
        'zonas_corredor' => ['corredor_id', 'region_id', 'comuna_id'],
        'propiedades' => ['propietario_id', 'tipo_propiedad_id', 'direccion_id'],
        'propiedad_caracteristicas' => ['propiedad_id', 'caracteristica_id'],
        'propiedad_multimedia' => ['propiedad_id'],
        'seguros_propiedad' => ['propiedad_id'],
        'servicios_basicos_propiedad' => ['propiedad_id'],
        'mandatos_propiedad' => ['propiedad_id', 'corredor_id'],
        'publicaciones_propiedad' => ['propiedad_id', 'corredor_id', 'publicador_persona_rol_id'],
        'interacciones_buscador_telemetria' => ['publicacion_id', 'demandante_persona_rol_id'],
        'mesas_negociacion' => ['corredor_id', 'contraparte_persona_rol_id', 'propiedad_id', 'publicacion_id'],
        'mesa_negociacion_etapas' => ['mesa_negociacion_id', 'etapa_plantilla_id'],
        'mesa_mensajes' => ['mesa_negociacion_id', 'emisor_persona_rol_id', 'tipo_mensaje_id'],
        'contratos_arriendo' => ['propiedad_id', 'arrendatario_id', 'corredor_administrador_id'],
        'transacciones_ventas' => [
            'mesa_negociacion_id', 'propiedad_id', 'publicacion_id', 'corredor_principal_id',
            'corredor_colaborador_id', 'cuenta_bancaria_liquidacion_id',
        ],
    ];

    public function up(): void
    {
        $this->quitarColumnasVirtuales('persona_principal_id', 'mesa_en_curso_id');

        foreach ($this->renombres() as $tabla => $columnas) {
            Schema::table($tabla, function (Blueprint $table) use ($columnas) {
                foreach ($columnas as $antes => $despues) {
                    $table->renameColumn($antes, $despues);
                }
            });
        }

        $this->crearColumnasVirtuales(
            principal: 'id_persona_principal',
            persona: 'id_persona',
            enCurso: 'id_mesa_en_curso',
            mesa: 'id_mesa_negociacion',
        );
    }

    public function down(): void
    {
        $this->quitarColumnasVirtuales('id_persona_principal', 'id_mesa_en_curso');

        foreach ($this->renombres() as $tabla => $columnas) {
            Schema::table($tabla, function (Blueprint $table) use ($columnas) {
                foreach ($columnas as $antes => $despues) {
                    $table->renameColumn($despues, $antes);
                }
            });
        }

        $this->crearColumnasVirtuales(
            principal: 'persona_principal_id',
            persona: 'persona_id',
            enCurso: 'mesa_en_curso_id',
            mesa: 'mesa_negociacion_id',
        );
    }

    /**
     * @return array<string, array<string, string>> tabla => [nombre actual => nombre nuevo]
     */
    private function renombres(): array
    {
        $renombres = [];

        foreach (self::PRIMARIAS as $tabla => $primaria) {
            $renombres[$tabla]['id'] = $primaria;
        }

        foreach (self::FORANEAS as $tabla => $foraneas) {
            foreach ($foraneas as $foranea) {
                $renombres[$tabla][$foranea] = 'id_'.substr($foranea, 0, -3);
            }
        }

        return $renombres;
    }

    private function quitarColumnasVirtuales(string $principal, string $enCurso): void
    {
        Schema::table('contactos', function (Blueprint $table) use ($principal) {
            $table->dropUnique('uq_contactos_un_principal_por_persona');
            $table->dropColumn($principal);
        });

        Schema::table('mesa_negociacion_etapas', function (Blueprint $table) use ($enCurso) {
            $table->dropUnique('uq_etapas_una_en_curso_por_mesa');
            $table->dropColumn($enCurso);
        });
    }

    private function crearColumnasVirtuales(string $principal, string $persona, string $enCurso, string $mesa): void
    {
        Schema::table('contactos', function (Blueprint $table) use ($principal, $persona) {
            $table->unsignedBigInteger($principal)->nullable()
                ->virtualAs("CASE WHEN es_principal THEN {$persona} END")
                ->comment('Solo para el índice único: un contacto principal por persona');
            $table->unique($principal, 'uq_contactos_un_principal_por_persona');
        });

        Schema::table('mesa_negociacion_etapas', function (Blueprint $table) use ($enCurso, $mesa) {
            $table->unsignedBigInteger($enCurso)->nullable()
                ->virtualAs("CASE WHEN estado_etapa = 'en_curso' THEN {$mesa} END")
                ->comment('Solo para el índice único: una etapa en curso por mesa');
            $table->unique($enCurso, 'uq_etapas_una_en_curso_por_mesa');
        });
    }
};
