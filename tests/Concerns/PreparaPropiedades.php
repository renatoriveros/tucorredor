<?php

namespace Tests\Concerns;

use App\Models\EntidadRol;
use App\Models\Team;
use App\Models\User;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Support\Facades\DB;

/**
 * Preparación común de los tests de tests/Feature/Corredor/Propiedades: catálogos, un usuario con su equipo
 * que trabaja con su perfil Corredor y un propietario (persona con rol Ofertante). Laravel ejecuta setUpPreparaPropiedades() antes de cada test.
 */
trait PreparaPropiedades
{
    protected User $user;

    protected Team $team;

    protected int $propietarioId;

    /** Perfil Corredor del usuario conectado: queda como representante de lo que crea. */
    protected int $corredorId;

    protected function setUpPreparaPropiedades(): void
    {
        $this->withoutVite();
        $this->seed(CatalogosSeeder::class);

        $this->user = User::factory()->create();
        $this->team = $this->user->currentTeam;
        $this->corredorId = $this->conPerfil($this->user);

        $personaId = DB::table('personas')->insertGetId([
            'id_tipo_documento' => DB::table('tipos_documento')->where('codigo', 'RUT')->value('id_tipo_documento'),
            'numero_documento' => '11111111',
            'digito_verificador' => '1',
            'nombres' => 'Ana',
            'apellidos' => 'Propietaria',
        ]);

        $this->propietarioId = DB::table('persona_roles')->insertGetId([
            'id_persona' => $personaId,
            'id_entidad_rol' => EntidadRol::OFERTANTE,
            'activo' => true,
        ]);
    }

    /**
     * Datos válidos del formulario; $overrides reemplaza o agrega campos.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function datosPropiedad(array $overrides = []): array
    {
        $comuna = DB::table('comunas')->orderBy('id_comuna')->first();

        return array_merge([
            'id_propietario' => $this->propietarioId,
            'id_tipo_propiedad' => DB::table('tipos_propiedad')->value('id_tipo_propiedad'),
            'rol_avaluo' => '123-456',
            'superficie_util_m2' => 68,
            'superficie_total_m2' => 75.5,
            'anio_construccion' => 2020,
            'id_region' => $comuna->id_region,
            'id_comuna' => $comuna->id_comuna,
            'calle' => 'Av. Apoquindo',
            'numero' => '4700',
            'depto_casa_oficina' => 'Of. 1204',
            'tipo_mandato' => 'exclusivo',
            'comision_pactada_pct' => 2,
            'permite_canje' => '1',
            'split_canje_pct' => 50,
            'fecha_inicio' => '2026-12-01',
            'fecha_termino' => '2027-06-01', // obligatoria en un mandato exclusivo
            'operacion' => 'venta',
            'tipo_moneda_precio' => 'UF',
            'precio' => '5250.50',
            'gastos_comunes_referenciales' => '120000',
            'titulo' => 'Oficina en Av. Apoquindo, piso alto',
            'descripcion' => 'Oficina luminosa de 75 m², a pasos del metro Escuela Militar. ¡Lista para usar!',
            'mostrar_direccion_exacta' => '0',
            'enviar_revision' => '0',
        ], $overrides);
    }

    protected function rutaCrear(): string
    {
        return route('corredor.propiedades.create', ['current_team' => $this->team->slug]);
    }

    protected function rutaGuardar(): string
    {
        return route('corredor.propiedades.store', ['current_team' => $this->team->slug]);
    }

    /** id_persona de Ana Propietaria (RUT 11.111.111-1). */
    protected function personaPropietaria(): int
    {
        return (int) DB::table('persona_roles')->where('id_persona_rol', $this->propietarioId)->value('id_persona');
    }

    protected function rutaBuscarPropietario(): string
    {
        return route('corredor.propietarios.buscar', ['current_team' => $this->team->slug]);
    }

    protected function rutaRegistrarPropietario(): string
    {
        return route('corredor.propietarios.store', ['current_team' => $this->team->slug]);
    }

    /** Agrega un perfil (persona_roles) a una persona y devuelve su id. */
    protected function perfilDe(int $idPersona, int $idEntidadRol, bool $activo = true): int
    {
        return DB::table('persona_roles')->insertGetId([
            'id_persona' => $idPersona, 'id_entidad_rol' => $idEntidadRol, 'activo' => $activo,
        ]);
    }
}
