<?php

use App\Models\CatalogoCaracteristica;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Características con una lista de opciones (tipo_dato "opciones" + columna opciones).
 *
 * "Orientación Solar" estaba como Sí/No y "Amoblado" como texto libre, pero sus valores eran una
 * orientación ("Nor-Poniente") y "si/no/semi". Pasan a tener opciones fijas y se normalizan los valores
 * que se pueden traducir sin dudas. También los Sí/No guardados como 1/0 o true/false pasan a si/no.
 *
 * Tablas: catalogo_caracteristicas, propiedad_caracteristicas. Opciones en CatalogoCaracteristica.
 */
return new class extends Migration
{
    private const VALORES = [
        'Orientación Solar' => ['Nor-Oriente' => 'Nororiente', 'Nor-Poniente' => 'Norponiente', 'Sur-Oriente' => 'Suroriente', 'Sur-Poniente' => 'Surponiente'],
        'Amoblado' => ['si' => 'Sí', 'no' => 'No', 'semi' => 'Semiamoblado'],
    ];

    public function up(): void
    {
        // Se puede repetir sin error (por si una ejecución anterior quedó a medias).
        Schema::table('catalogo_caracteristicas', function (Blueprint $table) {
            $table->enum('tipo_dato', ['entero', 'decimal', 'booleano', 'texto', 'opciones'])->change();

            if (! Schema::hasColumn('catalogo_caracteristicas', 'opciones')) {
                $table->json('opciones')->nullable()->after('unidad_medida');
            }
        });

        $opciones = ['Orientación Solar' => CatalogoCaracteristica::ORIENTACIONES, 'Amoblado' => CatalogoCaracteristica::AMOBLADO];

        foreach ($opciones as $nombre => $lista) {
            DB::table('catalogo_caracteristicas')->where('nombre', $nombre)
                ->update(['tipo_dato' => 'opciones', 'opciones' => json_encode($lista, JSON_UNESCAPED_UNICODE)]);
        }

        foreach (self::VALORES as $nombre => $traducciones) {
            foreach ($traducciones as $antes => $ahora) {
                $this->valores()->where('c.nombre', $nombre)->where('pc.valor', $antes)->update(['pc.valor' => $ahora]);
            }
        }

        // Pares y no llaves: PHP convertiría la llave '1' en número y MySQL compararía como número.
        foreach ([['1', 'si'], ['true', 'si'], ['0', 'no'], ['false', 'no']] as [$antes, $ahora]) {
            $this->valores()->where('c.tipo_dato', 'booleano')->where('pc.valor', $antes)->update(['pc.valor' => $ahora]);
        }
    }

    public function down(): void
    {
        DB::table('catalogo_caracteristicas')->where('nombre', 'Orientación Solar')->update(['tipo_dato' => 'booleano']);
        DB::table('catalogo_caracteristicas')->where('nombre', 'Amoblado')->update(['tipo_dato' => 'texto']);

        Schema::table('catalogo_caracteristicas', function (Blueprint $table) {
            $table->dropColumn('opciones');
            $table->enum('tipo_dato', ['entero', 'decimal', 'booleano', 'texto'])->change();
        });
    }

    private function valores(): Builder
    {
        return DB::table('propiedad_caracteristicas as pc')
            ->join('catalogo_caracteristicas as c', 'c.id_caracteristica', '=', 'pc.id_caracteristica');
    }
};
