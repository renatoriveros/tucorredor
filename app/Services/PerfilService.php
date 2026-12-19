<?php

namespace App\Services;

use App\Models\EntidadRol;
use App\Models\PersonaRol;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Perfil activo de la sesión: con qué rol está trabajando la persona ahora.
 *
 * Tablas: users → personas (user_id) → persona_roles (activo) → entidades_roles.
 * El id_persona_rol elegido se guarda en la sesión; cada vez que se lee se vuelve a comprobar
 * que siga siendo de ese usuario y siga activo (si lo desactivan, deja de servir al instante).
 *
 * Lo usan PerfilController (elegir y cambiar), el middleware RequierePerfil y HandleInertiaRequests.
 */
class PerfilService
{
    /** Llave de la sesión donde se guarda el id_persona_rol elegido. */
    public const SESION = 'id_persona_rol_activo';

    /**
     * Cómo se muestra cada rol y qué vista le corresponde. Corredor y Corredor dependiente
     * comparten la vista de corredor. Un rol que no esté aquí no puede iniciar sesión.
     */
    public const ROLES = [
        EntidadRol::CORREDOR => ['nombre' => 'Corredor', 'vista' => 'corredor', 'descripcion' => 'Capta, publica y negocia propiedades.'],
        EntidadRol::CORREDOR_DEPENDIENTE => ['nombre' => 'Corredor dependiente', 'vista' => 'corredor', 'descripcion' => 'Trabaja para una agencia corredora.'],
        EntidadRol::OFERTANTE => ['nombre' => 'Propietario', 'vista' => 'propietario', 'descripcion' => 'Ofrece sus propiedades en venta o arriendo.'],
        EntidadRol::DEMANDANTE => ['nombre' => 'Comprador o arrendatario', 'vista' => 'demandante', 'descripcion' => 'Busca una propiedad para comprar o arrendar.'],
        EntidadRol::PROVEEDOR_SERVICIO => ['nombre' => 'Proveedor de servicios', 'vista' => 'proveedor', 'descripcion' => 'Tasaciones, trámites, reparaciones y más.'],
        EntidadRol::ADMINISTRADOR => ['nombre' => 'Administrador', 'vista' => 'admin', 'descripcion' => 'Revisa y aprueba los avisos antes de la vitrina.'],
    ];

    /**
     * Perfiles activos del usuario, en el orden del catálogo de roles.
     *
     * @return Collection<int, PersonaRol>
     */
    public function perfilesDe(User $user): Collection
    {
        return PersonaRol::activos()
            ->whereHas('persona', fn ($q) => $q->where('user_id', $user->id))
            ->whereIn('id_entidad_rol', array_keys(self::ROLES))
            ->orderBy('id_entidad_rol')
            ->get()
            ->toBase();
    }

    /**
     * Perfiles activos del usuario conectado, consultados una sola vez por petición: el middleware,
     * el perfil activo y el selector del menú usan el mismo resultado.
     *
     * @return Collection<int, PersonaRol>
     */
    public function perfilesDeLaSesion(Request $request): Collection
    {
        $user = $request->user();

        if ($user === null) {
            return collect();
        }

        if (! $request->attributes->has('perfiles')) {
            $request->attributes->set('perfiles', $this->perfilesDe($user));
        }

        return $request->attributes->get('perfiles');
    }

    /** Guarda el perfil en la sesión. Devuelve false si ese perfil no es del usuario o no está activo. */
    public function activar(Request $request, int $idPersonaRol): bool
    {
        $perfil = $this->perfilesDe($request->user())->firstWhere('id_persona_rol', $idPersonaRol);

        if ($perfil === null) {
            return false;
        }

        $request->session()->put(self::SESION, $perfil->id_persona_rol);

        return true;
    }

    /** El perfil elegido en esta sesión, o null si no hay uno o ya no es válido. */
    public function activo(Request $request): ?PersonaRol
    {
        $id = $request->session()->get(self::SESION);

        if ($id === null) {
            return null;
        }

        return $this->perfilesDeLaSesion($request)->firstWhere('id_persona_rol', (int) $id);
    }

    public static function vista(PersonaRol $perfil): string
    {
        return self::ROLES[$perfil->id_entidad_rol]['vista'];
    }

    /**
     * Lo que el frontend necesita de un perfil (tarjetas, selector del menú y dashboard).
     *
     * @return array{id: int, nombre: string, descripcion: string, vista: string}
     */
    public static function datos(PersonaRol $perfil): array
    {
        $rol = self::ROLES[$perfil->id_entidad_rol];

        return [
            'id' => $perfil->id_persona_rol,
            'nombre' => $rol['nombre'],
            'descripcion' => $rol['descripcion'],
            'vista' => $rol['vista'],
        ];
    }
}
