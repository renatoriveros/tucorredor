<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Todo lo que dice "quién hizo o representa algo" apunta a persona_roles (el perfil),
 * no a corredores ni a personas: así se sabe en qué rol actuaba la persona en ese momento.
 *
 *   1. Nuevo rol 5 "CorredorDependiente" en entidades_roles.
 *   2. propiedades.id_representante (opcional) → persona_roles: quien vende o arrienda la propiedad.
 *      Vacío significa que la ofrece el propio dueño.
 *   3. Las 7 columnas que apuntaban a corredores ahora apuntan a persona_roles. Cada id de
 *      corredores se convierte en el perfil Corredor de esa persona (hoy hay uno por corredor).
 *      Las que se llamaban solo "id_corredor" pasan a "id_corredor_persona_rol", para que nadie
 *      las cruce por error con corredores.id_corredor.
 *   4. corredores.id_persona → corredores.id_persona_rol: los datos de corredor (agencia, plan,
 *      comisión) pertenecen al perfil, no a la persona.
 *
 * Tablas: entidades_roles, propiedades, corredores, mandatos_propiedad, mesas_negociacion,
 * publicaciones_propiedad, zonas_corredor, contratos_arriendo, transacciones_ventas.
 */
return new class extends Migration
{
    /** @var array<int, array{0: string, 1: string, 2: string, 3: string}> tabla, columna actual, llave en MySQL, columna nueva */
    private const REFERENCIAS = [
        ['mandatos_propiedad', 'id_corredor', 'fk_mandatos_corredor', 'id_corredor_persona_rol'],
        ['mesas_negociacion', 'id_corredor', 'fk_mesas_corredor', 'id_corredor_persona_rol'],
        ['publicaciones_propiedad', 'id_corredor', 'fk_publicaciones_corredor', 'id_corredor_persona_rol'],
        ['zonas_corredor', 'id_corredor', 'fk_zonas_corredor_corredor', 'id_corredor_persona_rol'],
        ['contratos_arriendo', 'id_corredor_administrador', 'fk_contratos_corredor', 'id_corredor_administrador'],
        ['transacciones_ventas', 'id_corredor_principal', 'fk_transacciones_corredor_principal', 'id_corredor_principal'],
        ['transacciones_ventas', 'id_corredor_colaborador', 'fk_transacciones_corredor_colaborador', 'id_corredor_colaborador'],
    ];

    private const CORREDOR = 1;

    private const CORREDOR_DEPENDIENTE = 5;

    public function up(): void
    {
        DB::table('entidades_roles')->insertOrIgnore([
            'id_entidad_rol' => self::CORREDOR_DEPENDIENTE,
            'nombre_rol' => 'CorredorDependiente',
            'descripcion' => 'Corredor que trabaja para una agencia o empresa corredora',
        ]);

        Schema::table('propiedades', function (Blueprint $table) {
            $table->unsignedBigInteger('id_representante')->nullable()->after('id_propietario');
            $table->foreign('id_representante', 'fk_propiedades_representante')
                ->references('id_persona_rol')->on('persona_roles');
        });

        // Si algún corredor no tuviera su perfil Corredor, se crea antes de convertir los ids.
        foreach (DB::table('corredores')->pluck('id_persona') as $idPersona) {
            DB::table('persona_roles')->insertOrIgnore([
                'id_persona' => $idPersona, 'id_entidad_rol' => self::CORREDOR, 'activo' => true, 'created_at' => now(),
            ]);
        }

        // id de corredores → id del perfil Corredor de la misma persona
        foreach (self::REFERENCIAS as [$tabla, $columna, $llave, $nueva]) {
            $this->cambiarReferencia($tabla, $columna, $llave, $nueva, 'persona_roles', 'id_persona_rol', '
                (SELECT pr.id_persona_rol FROM corredores c
                 JOIN persona_roles pr ON pr.id_persona = c.id_persona AND pr.id_entidad_rol = '.self::CORREDOR."
                 WHERE c.id_corredor = {$tabla}.{$columna})");
        }

        $this->cambiarCorredores('id_persona', 'id_persona_rol', 'persona_roles', 'id_persona_rol', '
            (SELECT pr.id_persona_rol FROM persona_roles pr
             WHERE pr.id_persona = corredores.id_persona AND pr.id_entidad_rol = '.self::CORREDOR.')');
    }

    public function down(): void
    {
        // Primero las referencias (usan corredores.id_persona_rol para volver al id de corredores).
        foreach (self::REFERENCIAS as [$tabla, $columna, $llave, $nueva]) {
            $this->cambiarReferencia($tabla, $nueva, $llave, $columna, 'corredores', 'id_corredor', "
                (SELECT c.id_corredor FROM corredores c WHERE c.id_persona_rol = {$tabla}.{$nueva})");
        }

        $this->cambiarCorredores('id_persona_rol', 'id_persona', 'personas', 'id_persona', '
            (SELECT pr.id_persona FROM persona_roles pr WHERE pr.id_persona_rol = corredores.id_persona_rol)');

        Schema::table('propiedades', function (Blueprint $table) {
            $table->dropForeign($this->llave('fk_propiedades_representante', 'id_representante'));
            $table->dropColumn('id_representante');
        });

        DB::table('entidades_roles')->where('id_entidad_rol', self::CORREDOR_DEPENDIENTE)
            ->whereNotExists(fn ($q) => $q->from('persona_roles')->whereColumn('persona_roles.id_entidad_rol', 'entidades_roles.id_entidad_rol'))
            ->delete();
    }

    /**
     * Cambia a qué tabla apunta una columna: suelta la llave, convierte los valores,
     * renombra la columna si corresponde y crea la llave nueva (con el mismo nombre).
     */
    private function cambiarReferencia(string $tabla, string $columna, string $llave, string $nueva, string $destino, string $columnaDestino, string $conversion): void
    {
        Schema::table($tabla, fn (Blueprint $t) => $t->dropForeign($this->llave($llave, $columna)));

        DB::update("UPDATE {$tabla} SET {$columna} = {$conversion} WHERE {$columna} IS NOT NULL");

        if ($nueva !== $columna) {
            Schema::table($tabla, fn (Blueprint $t) => $t->renameColumn($columna, $nueva));
        }

        Schema::table($tabla, fn (Blueprint $t) => $t->foreign($nueva, $llave)->references($columnaDestino)->on($destino));
    }

    /** Lo mismo para corredores, que además tiene un índice único sobre la columna (un corredor por perfil). */
    private function cambiarCorredores(string $columna, string $nueva, string $destino, string $columnaDestino, string $conversion): void
    {
        Schema::table('corredores', function (Blueprint $t) use ($columna) {
            $t->dropForeign($this->llave('fk_corredores_persona', $columna));
            $t->dropUnique('corredores_persona_id_unique');
        });

        DB::update("UPDATE corredores SET {$columna} = {$conversion}");

        Schema::table('corredores', fn (Blueprint $t) => $t->renameColumn($columna, $nueva));

        Schema::table('corredores', function (Blueprint $t) use ($nueva, $destino, $columnaDestino) {
            $t->unique([$nueva], 'corredores_persona_id_unique');
            $t->foreign($nueva, 'fk_corredores_persona')->references($columnaDestino)->on($destino);
        });
    }

    /**
     * MySQL borra la llave por su nombre; SQLite (tests) solo sabe borrarla por columna.
     *
     * @return string|array<int, string>
     */
    private function llave(string $nombre, string $columna): string|array
    {
        return DB::getDriverName() === 'sqlite' ? [$columna] : $nombre;
    }
};
