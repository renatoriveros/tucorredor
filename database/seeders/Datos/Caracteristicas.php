<?php

namespace Database\Seeders\Datos;

use App\Models\CatalogoCaracteristica as C;

/**
 * Catálogo de características de una propiedad, con id fijo.
 *
 * Tabla: catalogo_caracteristicas. Lo usan CatalogosSeeder (base nueva) y la migración
 * 2026_12_18_000004_completar_catalogo_caracteristicas (bases que ya existen), para no repetir la lista.
 * Para agregar una: nueva fila al final con el siguiente id; el formulario la dibuja sola según su tipo_dato.
 */
final class Caracteristicas
{
    /** @var list<array{0: int, 1: string, 2: string, 3: string, 4: string|null, 5: list<string>|null}> id, nombre, categoria, tipo_dato, unidad, opciones */
    private const LISTA = [
        [1, 'Dormitorios', 'distribucion', 'entero', 'unidades', null],
        [2, 'Baños', 'distribucion', 'entero', 'unidades', null],
        [3, 'Estacionamientos', 'equipamiento', 'entero', 'unidades', null],
        [4, 'Bodegas', 'equipamiento', 'entero', 'unidades', null],
        [5, 'Orientación Solar', 'equipamiento', 'opciones', null, C::ORIENTACIONES],
        [6, 'Amoblado', 'distribucion', 'opciones', null, C::AMOBLADO],
        [7, 'Acepta Mascotas', 'reglas', 'booleano', null, null],
        [8, 'Piscina', 'equipamiento', 'booleano', null, null],
        [9, 'Quincho', 'equipamiento', 'booleano', null, null],
        // Fase 2: seguridad
        [10, 'Conserjería 24 h', 'seguridad', 'booleano', null, null],
        [11, 'Portón eléctrico', 'seguridad', 'booleano', null, null],
        [12, 'Alarma', 'seguridad', 'booleano', null, null],
        [13, 'Cámaras de seguridad', 'seguridad', 'booleano', null, null],
        [14, 'Condominio cerrado', 'seguridad', 'booleano', null, null],
        // Fase 2: distribución
        [15, 'Piso', 'distribucion', 'entero', null, null],
        [16, 'Dormitorios en suite', 'distribucion', 'entero', 'unidades', null],
        [17, 'Número de pisos', 'distribucion', 'entero', null, null],
        [18, 'Cocina', 'distribucion', 'opciones', null, C::COCINA],
        [19, 'Walk-in closet', 'distribucion', 'booleano', null, null],
        [20, 'Logia', 'distribucion', 'booleano', null, null],
        // Fase 2: equipamiento
        [21, 'Ascensor', 'equipamiento', 'booleano', null, null],
        [22, 'Terraza', 'equipamiento', 'decimal', 'm²', null],
        [23, 'Jardín', 'equipamiento', 'booleano', null, null],
        [24, 'Calefacción', 'equipamiento', 'opciones', null, C::CALEFACCION],
        // Fase 2: espacios comunes del edificio o condominio
        [25, 'Gimnasio', 'edificio', 'booleano', null, null],
        [26, 'Sala multiuso', 'edificio', 'booleano', null, null],
        [27, 'Lavandería', 'edificio', 'booleano', null, null],
        [28, 'Estacionamiento de visitas', 'edificio', 'booleano', null, null],
    ];

    /**
     * Filas listas para insertar (opciones en JSON).
     *
     * @return non-empty-list<non-empty-array<non-empty-string, int|string|null>>
     */
    public static function filas(): array
    {
        $filas = [];

        foreach (self::LISTA as [$id, $nombre, $categoria, $tipo, $unidad, $opciones]) {
            $filas[] = [
                'id_caracteristica' => $id,
                'nombre' => $nombre,
                'categoria' => $categoria,
                'tipo_dato' => $tipo,
                'unidad_medida' => $unidad,
                'opciones' => $opciones === null ? null : json_encode($opciones, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'activo' => 1,
            ];
        }

        return $filas;
    }
}
