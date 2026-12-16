<?php

use App\Support\Rut;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * persona_roles tenía perfiles que apuntaban a personas inexistentes (cargados con un dump SQL que
 * desactivó la revisión de llaves foráneas). Caso conocido: el perfil 10 (Ofertante), dueño de la
 * propiedad 101. Se recrea cada persona faltante con datos provisorios para completar después.
 *
 * En una base sin perfiles huérfanos (nueva o de otro equipo) no hace nada.
 */
return new class extends Migration
{
    /** Primer número de los RUT provisorios (no corresponde a nadie real). */
    private const RUT_PROVISORIO_DESDE = 99000000;

    public function up(): void
    {
        $faltantes = DB::table('persona_roles as pr')
            ->leftJoin('personas as p', 'p.id_persona', '=', 'pr.id_persona')
            ->whereNull('p.id_persona')
            ->distinct()
            ->pluck('pr.id_persona');

        $tipoRut = DB::table('tipos_documento')->where('codigo', 'RUT')->value('id_tipo_documento');

        foreach ($faltantes as $idPersona) {
            $cuerpo = (string) (self::RUT_PROVISORIO_DESDE + $idPersona);

            DB::table('personas')->insert([
                'id_persona' => $idPersona,
                'id_tipo_documento' => $tipoRut,
                'numero_documento' => $cuerpo,
                'digito_verificador' => Rut::calcularDv($cuerpo),
                'nombres' => 'Propietario',
                'apellidos' => "por completar (perfil recuperado {$idPersona})",
            ]);
        }
    }

    public function down(): void
    {
        // Las personas recreadas pueden haberse completado con datos reales: no se borran.
    }
};
