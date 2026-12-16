<?php

use App\Support\Rut;

/**
 * App\Support\Rut: cálculo del dígito verificador, lectura de un RUT escrito de cualquier forma y formato.
 */
test('calculates the check digit including 0 and K', function (string $cuerpo, string $dv) {
    expect(Rut::calcularDv($cuerpo))->toBe($dv);
})->with([
    ['12345678', '5'],
    ['11111111', '1'],
    ['20123456', '5'],
    ['12456789', '0'],
    ['11223344', 'K'],
    ['77890456', 'K'],
]);

test('splits a rut written in any format', function (string $escrito) {
    expect(Rut::separar($escrito))->toBe(['cuerpo' => '11223344', 'dv' => 'K']);
})->with(['11.223.344-K', '11223344-k', '11223344K', ' 11.223.344 - k ']);

test('rejects text that is not a rut', function (string $escrito) {
    expect(Rut::separar($escrito))->toBeNull();
})->with(['', '5', 'abc', '012345678-5', '123456789-5']);

test('validates the check digit', function () {
    expect(Rut::esValido('12.345.678-5'))->toBeTrue()
        ->and(Rut::esValido('12.345.678-4'))->toBeFalse()
        ->and(Rut::esValido('11.223.344-k'))->toBeTrue();
});

test('formats a rut for display', function () {
    expect(Rut::formatear('12345678', '5'))->toBe('12.345.678-5')
        ->and(Rut::formatear('9876543', 'k'))->toBe('9.876.543-K');
});
