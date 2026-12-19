<?php

namespace Database\Seeders;

use App\Actions\Teams\CreateTeam;
use App\Models\EntidadRol;
use App\Models\Persona;
use App\Models\TipoDocumento;
use App\Models\User;
use App\Support\Rut;
use Illuminate\Database\Seeder;

/**
 * Usuarios del equipo para desarrollo local (inician sesión con RUT y contraseña).
 * Idempotente: si ya existen, actualiza sus datos sin duplicarlos.
 *
 *   Renato Riveros   RUT 21.763.279-K   contraseña: Tucorredor   perfiles: Corredor, Propietario y Administrador
 *   (con dos perfiles, al entrar aparece "¿Con qué perfil quieres entrar?").
 */
class UsuariosSeeder extends Seeder
{
    public function run(): void
    {
        $this->usuario(
            rut: '21763279',
            nombres: 'Renato',
            apellidos: 'Riveros',
            email: 'renato@tucorredor.test',
            password: 'Tucorredor',
            roles: [EntidadRol::CORREDOR, EntidadRol::OFERTANTE, EntidadRol::ADMINISTRADOR],
        );
    }

    /** @param  array<int, int>  $roles  ids de entidades_roles */
    private function usuario(string $rut, string $nombres, string $apellidos, string $email, string $password, array $roles): void
    {
        $persona = Persona::firstOrNew([
            'id_tipo_documento' => TipoDocumento::where('codigo', TipoDocumento::RUT)->value('id_tipo_documento'),
            'numero_documento' => $rut,
        ]);

        // Si la persona aún no tiene cuenta, se reutiliza la que tenga su mismo nombre o se crea una.
        $user = $persona->user
            ?? User::where('name', "{$nombres} {$apellidos}")->whereDoesntHave('persona')->first()
            ?? new User(['email' => $email]);

        $user->forceFill([
            'name' => "{$nombres} {$apellidos}",
            'password' => $password,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        if ($user->current_team_id === null) {
            app(CreateTeam::class)->handle($user, "Equipo de {$nombres}", isPersonal: true);
        }

        $persona->fill([
            'user_id' => $user->id,
            'digito_verificador' => Rut::calcularDv($rut),
            'nombres' => $nombres,
            'apellidos' => $apellidos,
        ])->save();

        foreach ($roles as $rol) {
            $persona->roles()->firstOrCreate(['id_entidad_rol' => $rol], ['activo' => true]);
        }
    }
}
