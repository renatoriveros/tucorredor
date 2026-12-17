<?php

namespace App\Services;

use App\Models\EntidadRol;
use App\Models\Persona;
use App\Models\PersonaRol;
use App\Models\TipoDocumento;
use App\Support\Pasaporte;
use App\Support\Rut;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Personas: buscarlas por documento y registrar al dueño de una propiedad.
 *
 * Tablas: personas (documento) → persona_roles (perfil Ofertante) y contactos (teléfono y correo).
 * Lo usa Corredor/PropietarioController al captar una propiedad.
 *
 * Privacidad: el corredor solo ve el nombre de quien ya es dueño (tiene un perfil que puede tener
 * propiedades). Si la persona existe pero no es dueña, solo se le dice que ya está registrada.
 */
class PersonaService
{
    /**
     * Persona con ese documento. "rut" busca en RUT y RUT empresa; "pasaporte" en pasaportes.
     */
    public function buscarPorDocumento(string $tipo, string $documento): ?Persona
    {
        if ($tipo === 'pasaporte') {
            return Persona::query()
                ->whereIn('id_tipo_documento', $this->idsTipo([TipoDocumento::PASAPORTE]))
                ->where('numero_documento', Pasaporte::normalizar($documento))
                ->first();
        }

        $partes = Rut::separar($documento);

        if ($partes === null) {
            return null;
        }

        return Persona::query()
            ->whereIn('id_tipo_documento', $this->idsTipo([TipoDocumento::RUT, TipoDocumento::RUT_EMPRESA]))
            ->where('numero_documento', $partes['cuerpo'])
            ->where('digito_verificador', $partes['dv'])
            ->first();
    }

    /**
     * Resultado de buscar al dueño:
     *   encontrado       perfiles activos que pueden ser dueños (con nombre)
     *   sin_perfil       la persona existe pero no es dueña (sin nombre)
     *   perfil_inactivo  su perfil de propietario está desactivado (sin nombre)
     *   no_existe        nadie tiene ese documento
     *
     * @return array{estado: string, perfiles: array<int, array{id: int, nombre: string, rol: string}>}
     */
    public function buscarPropietario(string $tipo, string $documento): array
    {
        $persona = $this->buscarPorDocumento($tipo, $documento);

        if ($persona === null) {
            return ['estado' => 'no_existe', 'perfiles' => []];
        }

        $perfiles = $persona->roles()->activos()
            ->deRoles(EntidadRol::ROLES_PROPIEDAD)
            ->orderBy('id_entidad_rol')
            ->get();

        if ($perfiles->isNotEmpty()) {
            return [
                'estado' => 'encontrado',
                'perfiles' => $perfiles->map(fn (PersonaRol $p) => $this->datosPerfil($p, $persona->nombre_completo))->all(),
            ];
        }

        $inactivo = $persona->roles()->deRol(EntidadRol::OFERTANTE)->where('activo', false)->exists();

        return ['estado' => $inactivo ? 'perfil_inactivo' : 'sin_perfil', 'perfiles' => []];
    }

    /**
     * Registra al dueño en una sola transacción: crea la persona y sus contactos si no existe,
     * y le agrega el perfil Ofertante (propietario). Si ya existía, solo agrega el perfil y
     * se identifica por su documento, sin mostrar su nombre.
     *
     * @param  array<string, mixed>  $datos  Validados por RegistrarPropietarioRequest.
     * @return array{id: int, nombre: string, rol: string}
     */
    public function registrarPropietario(array $datos): array
    {
        return DB::transaction(function () use ($datos) {
            $persona = $this->buscarPorDocumento($datos['tipo_documento'], $datos['documento']);
            $nueva = $persona === null;
            $persona ??= $this->crearPersona($datos);

            $perfil = $persona->roles()->deRol(EntidadRol::OFERTANTE)->first();

            if ($perfil !== null && ! $perfil->activo) {
                throw ValidationException::withMessages([
                    'documento' => 'El perfil de propietario de esta persona está desactivado. Contacta al administrador de TuCorredor.',
                ]);
            }

            $perfil ??= $persona->roles()->create(['id_entidad_rol' => EntidadRol::OFERTANTE, 'activo' => true]);

            $nombre = $nueva
                ? $persona->nombre_completo
                : ($datos['tipo_documento'] === 'pasaporte' ? 'Pasaporte ' : 'RUT ').$persona->documento_formateado;

            return $this->datosPerfil($perfil, $nombre);
        });
    }

    /** @param  array<string, mixed>  $datos */
    private function crearPersona(array $datos): Persona
    {
        $esEmpresa = $datos['tipo_documento'] === 'rut' && ! empty($datos['es_empresa']);

        if ($datos['tipo_documento'] === 'pasaporte') {
            [$tipo, $numero, $dv] = [TipoDocumento::PASAPORTE, Pasaporte::normalizar($datos['documento']), null];
        } else {
            $partes = Rut::separar($datos['documento']) ?? throw new \RuntimeException('RUT ya validado');
            [$tipo, $numero, $dv] = [$esEmpresa ? TipoDocumento::RUT_EMPRESA : TipoDocumento::RUT, $partes['cuerpo'], $partes['dv']];
        }

        $persona = Persona::create([
            'id_tipo_documento' => $this->idsTipo([$tipo])[0],
            'numero_documento' => $numero,
            'digito_verificador' => $dv,
            'nombres' => $datos['nombres'],
            // Una empresa solo tiene razón social (va en "nombres").
            'apellidos' => $esEmpresa ? null : $datos['apellidos'],
        ]);

        // El teléfono es el contacto principal: es con lo que el corredor coordina con el dueño.
        $persona->contactos()->create(['tipo_contacto' => 'telefono_movil', 'valor_contacto' => $datos['telefono'], 'es_principal' => true]);

        if (! empty($datos['email'])) {
            $persona->contactos()->create(['tipo_contacto' => 'email', 'valor_contacto' => $datos['email'], 'es_principal' => false]);
        }

        return $persona;
    }

    /** @return array{id: int, nombre: string, rol: string} */
    private function datosPerfil(PersonaRol $perfil, string $nombre): array
    {
        return [
            'id' => $perfil->id_persona_rol,
            'nombre' => $nombre,
            'rol' => PerfilService::ROLES[$perfil->id_entidad_rol]['nombre'],
        ];
    }

    /**
     * @param  array<int, string>  $codigos
     * @return array<int, int>
     */
    private function idsTipo(array $codigos): array
    {
        return TipoDocumento::whereIn('codigo', $codigos)->pluck('id_tipo_documento')->all();
    }
}
