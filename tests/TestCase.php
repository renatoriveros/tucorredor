<?php

namespace Tests;

use App\Models\EntidadRol;
use App\Models\User;
use App\Services\PerfilService;
use App\Support\Rut;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }

    /**
     * Le da al usuario una persona (si no tiene) con un perfil activo de ese rol y lo deja elegido
     * en la sesión, como si hubiera pasado por "¿Con qué perfil quieres entrar?". Devuelve el id_persona_rol.
     */
    protected function conPerfil(User $user, int $idEntidadRol = EntidadRol::CORREDOR): int
    {
        if (! DB::table('tipos_documento')->exists()) {
            $this->seed(CatalogosSeeder::class);
        }

        $idPersona = DB::table('personas')->where('user_id', $user->id)->value('id_persona');

        if ($idPersona === null) {
            $numero = (string) (30000000 + $user->id); // RUT de prueba distinto por usuario

            $idPersona = DB::table('personas')->insertGetId([
                'user_id' => $user->id,
                'id_tipo_documento' => DB::table('tipos_documento')->where('codigo', 'RUT')->value('id_tipo_documento'),
                'numero_documento' => $numero,
                'digito_verificador' => Rut::calcularDv($numero),
                'nombres' => 'Usuario',
                'apellidos' => 'De Prueba',
            ]);
        }

        $idPerfil = DB::table('persona_roles')->insertGetId([
            'id_persona' => $idPersona,
            'id_entidad_rol' => $idEntidadRol,
            'activo' => true,
        ]);

        $this->withSession([PerfilService::SESION => $idPerfil]);

        return $idPerfil;
    }
}
