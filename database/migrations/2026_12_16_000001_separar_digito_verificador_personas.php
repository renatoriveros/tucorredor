<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * personas.numero_documento queda limpio y el dígito verificador pasa a su propia columna:
 *
 *   RUT / RUT empresa: "12.345.678-5" → numero_documento "12345678", digito_verificador "5"
 *   Pasaporte:         "ab-123 456"   → numero_documento "AB123456",  digito_verificador null
 *
 * Datos existentes: si un RUT tenía mal el dígito verificador, se guarda el correcto; si al quitar
 * el formato dos personas quedan con el mismo número, la que tenía el dígito incorrecto recibe el
 * siguiente número libre (son datos de prueba).
 *
 * El cálculo del dígito está copiado aquí a propósito (y no usa App\Support\Rut) para que esta
 * migración funcione igual aunque esa clase cambie en el futuro.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personas', function (Blueprint $table) {
            $table->dropUnique('personas_numero_documento_unique');
            $table->char('digito_verificador', 1)->nullable()->after('numero_documento')
                ->comment('0-9 o K. Solo RUT y RUT empresa; null en pasaporte');
        });

        $this->normalizarDatos();

        Schema::table('personas', function (Blueprint $table) {
            // Un mismo número puede existir en tipos distintos (un RUT y un pasaporte), no dos veces en el mismo.
            $table->unique(['id_tipo_documento', 'numero_documento'], 'uq_personas_documento');
        });
    }

    public function down(): void
    {
        Schema::table('personas', function (Blueprint $table) {
            $table->dropUnique('uq_personas_documento');
        });

        foreach (DB::table('personas')->whereNotNull('digito_verificador')->get() as $p) {
            DB::table('personas')->where('id_persona', $p->id_persona)->update([
                'numero_documento' => number_format((int) $p->numero_documento, 0, ',', '.').'-'.$p->digito_verificador,
            ]);
        }

        Schema::table('personas', function (Blueprint $table) {
            $table->dropColumn('digito_verificador');
            $table->unique('numero_documento', 'personas_numero_documento_unique');
        });
    }

    private function normalizarDatos(): void
    {
        $tiposRut = DB::table('tipos_documento')->whereIn('codigo', ['RUT', 'RUT_EMPRESA'])->pluck('id_tipo_documento')->all();
        $personas = DB::table('personas')->orderBy('id_persona')->get(['id_persona', 'id_tipo_documento', 'numero_documento']);

        // Primero los RUT que ya estaban bien: si hay un choque, conservan su número.
        $ruts = $personas->filter(fn ($p) => in_array($p->id_tipo_documento, $tiposRut))
            ->map(function ($p) {
                $limpio = strtoupper((string) preg_replace('/[^0-9kK]/', '', $p->numero_documento));
                $cuerpo = ltrim(substr($limpio, 0, -1), '0');

                return (object) [
                    'id' => $p->id_persona,
                    'cuerpo' => $cuerpo,
                    'correcto' => $this->dv($cuerpo) === substr($limpio, -1),
                ];
            })
            ->sortBy(fn ($r) => [$r->correcto ? 0 : 1, $r->id]);

        $usados = [];

        foreach ($ruts as $r) {
            $cuerpo = (int) $r->cuerpo;

            while (isset($usados[$cuerpo])) {
                $cuerpo++;
            }

            $usados[$cuerpo] = true;

            DB::table('personas')->where('id_persona', $r->id)->update([
                'numero_documento' => (string) $cuerpo,
                'digito_verificador' => $this->dv((string) $cuerpo),
            ]);
        }

        foreach ($personas->reject(fn ($p) => in_array($p->id_tipo_documento, $tiposRut)) as $p) {
            DB::table('personas')->where('id_persona', $p->id_persona)->update([
                'numero_documento' => strtoupper((string) preg_replace('/[^0-9A-Za-z]/', '', $p->numero_documento)),
            ]);
        }
    }

    /** Dígito verificador módulo 11. */
    private function dv(string $cuerpo): string
    {
        $suma = 0;
        $multiplicador = 2;

        for ($i = strlen($cuerpo) - 1; $i >= 0; $i--) {
            $suma += (int) $cuerpo[$i] * $multiplicador;
            $multiplicador = $multiplicador === 7 ? 2 : $multiplicador + 1;
        }

        return match ($resto = 11 - ($suma % 11)) {
            11 => '0',
            10 => 'K',
            default => (string) $resto,
        };
    }
};
