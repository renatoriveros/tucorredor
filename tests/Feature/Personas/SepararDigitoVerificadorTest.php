<?php

use Database\Seeders\CatalogosSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Prueba la migración 2026_12_16_000001 sobre datos con el formato antiguo ("12.345.678-5").
 */
function migracionDigitoVerificador(): object
{
    return require database_path('migrations/2026_12_16_000001_separar_digito_verificador_personas.php');
}

function insertarPersona(string $codigoTipo, string $documento, string $nombre): int
{
    return DB::table('personas')->insertGetId([
        'id_tipo_documento' => DB::table('tipos_documento')->where('codigo', $codigoTipo)->value('id_tipo_documento'),
        'numero_documento' => $documento,
        'nombres' => $nombre,
    ]);
}

beforeEach(function () {
    $this->seed(CatalogosSeeder::class);
    migracionDigitoVerificador()->down(); // vuelve al formato antiguo
});

test('splits the rut and fixes wrong check digits', function () {
    $bien = insertarPersona('RUT', '11.223.344-K', 'Bien');
    $mal = insertarPersona('RUT', '15.342.110-3', 'Mal');
    $empresa = insertarPersona('RUT_EMPRESA', '76.890.123-5', 'Empresa');
    $pasaporte = insertarPersona('PASAPORTE', 'ab-123 456', 'Extranjera');

    migracionDigitoVerificador()->up();

    $doc = fn (int $id) => (array) DB::table('personas')->where('id_persona', $id)->first(['numero_documento', 'digito_verificador']);

    expect($doc($bien))->toBe(['numero_documento' => '11223344', 'digito_verificador' => 'K'])
        ->and($doc($mal))->toBe(['numero_documento' => '15342110', 'digito_verificador' => '2'])
        ->and($doc($empresa))->toBe(['numero_documento' => '76890123', 'digito_verificador' => '6'])
        ->and($doc($pasaporte))->toBe(['numero_documento' => 'AB123456', 'digito_verificador' => null]);
});

test('when two people end up with the same number, the one with the wrong digit gets the next free one', function () {
    $incorrecta = insertarPersona('RUT', '20.123.456-7', 'Daniela'); // insertada primero, dígito incorrecto
    $correcta = insertarPersona('RUT', '20.123.456-5', 'Valentina');

    migracionDigitoVerificador()->up();

    expect(DB::table('personas')->where('id_persona', $correcta)->value('numero_documento'))->toBe('20123456')
        ->and(DB::table('personas')->where('id_persona', $incorrecta)->value('numero_documento'))->toBe('20123457')
        ->and(DB::table('personas')->where('id_persona', $incorrecta)->value('digito_verificador'))->toBe('3');
});

test('the same number cannot be repeated within a document type', function () {
    migracionDigitoVerificador()->up();
    insertarPersona('RUT', '12345678', 'Una');

    expect(fn () => insertarPersona('RUT', '12345678', 'Otra'))
        ->toThrow(UniqueConstraintViolationException::class);
});

test('rolling back restores the formatted rut', function () {
    migracionDigitoVerificador()->up();
    $id = DB::table('personas')->insertGetId([
        'id_tipo_documento' => DB::table('tipos_documento')->where('codigo', 'RUT')->value('id_tipo_documento'),
        'numero_documento' => '12345678',
        'digito_verificador' => '5',
        'nombres' => 'Ana',
    ]);

    migracionDigitoVerificador()->down();

    expect(DB::table('personas')->where('id_persona', $id)->value('numero_documento'))->toBe('12.345.678-5');

    migracionDigitoVerificador()->up(); // deja el esquema como lo espera el resto de los tests
});
