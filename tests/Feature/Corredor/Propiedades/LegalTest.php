<?php

use Illuminate\Support\Facades\DB;

/** Paso 3 de "Crear inmueble": Requests/Concerns/ReglasLegal + PropiedadService::guardarLegal. */
function seguro(array $cambios = []): array
{
    return [
        'tipo_seguro' => 'incendio_sismo', 'compania_aseguradora' => 'BCI Seguros', 'numero_poliza' => 'POL-INC-889012',
        'moneda' => 'UF', 'monto_cobertura' => '4500.50', 'fecha_inicio' => '2026-01-01', 'fecha_vencimiento' => '2027-01-01',
        ...$cambios,
    ];
}

function servicio(array $cambios = []): array
{
    return [
        'tipo_servicio' => 'agua', 'proveedor_nombre' => 'Aguas Andinas', 'identificador_cliente' => 'Cuenta 5581290-4',
        'estado_deuda' => 'al_dia', 'monto_deuda' => '', 'fecha_vencimiento' => '',
        ...$cambios,
    ];
}

test('legal data, insurances and utilities are saved with the property', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad([
            'conservador' => 'Santiago', 'inscripcion_fojas' => '1234', 'inscripcion_numero' => '5678',
            'inscripcion_anio' => '2015', 'avaluo_fiscal' => '85000000',
            'seguros' => [seguro(), seguro(['tipo_seguro' => 'responsabilidad_civil', 'moneda' => 'CLP', 'monto_cobertura' => '1000000', 'fecha_inicio' => '2024-01-01', 'fecha_vencimiento' => '2025-01-01'])],
            'servicios' => [servicio(), servicio(['tipo_servicio' => 'luz', 'proveedor_nombre' => 'Enel', 'identificador_cliente' => 'NIS 2894102', 'estado_deuda' => 'en_mora', 'monto_deuda' => '34500'])],
        ]))
        ->assertSessionHasNoErrors();

    $propiedad = DB::table('propiedades')->first();
    expect($propiedad->conservador)->toBe('Santiago')
        ->and($propiedad->inscripcion_fojas)->toBe('1234')
        ->and((int) $propiedad->avaluo_fiscal)->toBe(85000000)
        // El estado del seguro sale de sus fechas.
        ->and(DB::table('seguros_propiedad')->orderBy('id_seguro')->pluck('estado')->all())->toBe(['vigente', 'vencido'])
        // Al día se guarda con deuda 0.
        ->and(DB::table('servicios_basicos_propiedad')->orderBy('id_servicio_basico')->pluck('monto_deuda')->map(fn ($m) => (float) $m)->all())->toBe([0.0, 34500.0]);
});

test('the legal step is optional', function () {
    $this->actingAs($this->user)->post($this->rutaGuardar(), $this->datosPropiedad())->assertSessionHasNoErrors();

    expect(DB::table('seguros_propiedad')->count())->toBe(0)
        ->and(DB::table('propiedades')->value('conservador'))->toBeNull();
});

test('the registration is filled in completely or not at all', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad(['inscripcion_fojas' => '1234']))
        ->assertSessionHasErrors([
            'conservador' => 'Indica el Conservador donde está inscrita la propiedad.',
            'inscripcion_numero' => 'Indica el número de la inscripción.',
            'inscripcion_anio' => 'Indica el año de la inscripción.',
        ]);
});

test('insurance and utility rows show which row has the error', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad([
            'seguros' => [seguro(), seguro(['moneda' => 'CLP', 'monto_cobertura' => '1000.5', 'fecha_vencimiento' => '2025-01-01', 'numero_poliza' => ''])],
            'servicios' => [servicio(), servicio(['estado_deuda' => 'pendiente']), servicio()],
        ]))
        ->assertSessionHasErrors([
            'seguros.1.monto_cobertura' => 'Seguro 2: en pesos la cobertura va sin decimales.',
            'seguros.1.fecha_vencimiento' => 'Seguro 2: el vencimiento debe ser posterior al inicio.',
            'seguros.1.numero_poliza' => 'Seguro 2: ingresa el número de póliza.',
            'servicios.1.monto_deuda' => 'Servicio 2: ingresa el monto de la deuda.',
            'servicios.2.tipo_servicio' => 'Servicio 3: ese servicio ya está en la lista.',
        ]);
});
