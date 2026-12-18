<?php

use Illuminate\Support\Facades\DB;

/**
 * Sección "Mandato" de "Crear propiedad" → mandatos_propiedad (misma transacción que la propiedad).
 * Reglas: StorePropiedadRequest ↔ resources/js/lib/propiedades/reglas.ts.
 */
test('the mandate is saved with the property, for the broker who captures it', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad([
            'fecha_termino' => '2027-06-01',
            'codigo_interno_corredor' => '2026014',
            'notas_confidenciales_llaves' => 'Llaves con el conserje #2, torre B.',
        ]))
        ->assertSessionHasNoErrors();

    $mandato = DB::table('mandatos_propiedad')->first();

    expect($mandato->id_propiedad)->toBe(DB::table('propiedades')->value('id_propiedad'))
        ->and($mandato->id_corredor_persona_rol)->toBe($this->corredorId)
        ->and($mandato->tipo_mandato)->toBe('exclusivo')
        ->and((float) $mandato->comision_pactada_pct)->toBe(2.0)
        ->and((bool) $mandato->permite_canje)->toBeTrue()
        ->and((float) $mandato->split_canje_pct)->toBe(50.0)
        ->and($mandato->estado_mandato)->toBe('activo')
        ->and(substr($mandato->fecha_inicio, 0, 10))->toBe('2026-12-01')
        ->and(substr($mandato->fecha_termino, 0, 10))->toBe('2027-06-01')
        ->and($mandato->codigo_interno_corredor)->toBe('2026014');
});

test('without canje the split is not required and is saved as null', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad(['permite_canje' => '0', 'split_canje_pct' => '']))
        ->assertSessionHasNoErrors();

    $mandato = DB::table('mandatos_propiedad')->first();

    expect((bool) $mandato->permite_canje)->toBeFalse()
        ->and($mandato->split_canje_pct)->toBeNull();
});

test('mandate data is validated like the frontend', function (array $cambios, string $campo, string $mensaje) {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad($cambios))
        ->assertSessionHasErrors([$campo => $mensaje]);

    expect(DB::table('propiedades')->count())->toBe(0)
        ->and(DB::table('mandatos_propiedad')->count())->toBe(0);
})->with([
    'sin tipo' => [['tipo_mandato' => ''], 'tipo_mandato', 'Elige el tipo de mandato.'],
    'tipo inventado' => [['tipo_mandato' => 'eterno'], 'tipo_mandato', 'Elige el tipo de mandato.'],
    'sin comisión' => [['comision_pactada_pct' => ''], 'comision_pactada_pct', 'Ingresa la comisión pactada.'],
    'comisión cero' => [['comision_pactada_pct' => 0], 'comision_pactada_pct', 'La comisión debe ser mayor que 0.'],
    'comisión sobre 100' => [['comision_pactada_pct' => 101], 'comision_pactada_pct', 'La comisión no puede superar el 100%.'],
    'comisión con 3 decimales' => [['comision_pactada_pct' => '2.505'], 'comision_pactada_pct', 'La comisión admite como máximo 2 decimales.'],
    'canje sin porcentaje' => [['split_canje_pct' => ''], 'split_canje_pct', 'Ingresa el porcentaje de canje.'],
    'canje sobre 100' => [['split_canje_pct' => 120], 'split_canje_pct', 'El porcentaje de canje debe estar entre 0 y 100.'],
    'sin inicio' => [['fecha_inicio' => ''], 'fecha_inicio', 'Ingresa la fecha de inicio del mandato.'],
    'inicio mal escrito' => [['fecha_inicio' => '01-12-2026'], 'fecha_inicio', 'La fecha de inicio no es válida.'],
    'exclusivo sin término' => [['fecha_termino' => ''], 'fecha_termino', 'Un mandato exclusivo necesita fecha de término: indica hasta cuándo dura la exclusividad.'],
    'término antes del inicio' => [['fecha_termino' => '2026-11-30'], 'fecha_termino', 'La fecha de término debe ser posterior a la de inicio.'],
    'código con letras' => [['codigo_interno_corredor' => 'CAP-1'], 'codigo_interno_corredor', 'El código interno solo puede tener números.'],
    'notas con % = !' => [['notas_confidenciales_llaves' => 'Clave 50% = 1234!'], 'notas_confidenciales_llaves', 'Las notas no pueden tener los caracteres % = !'],
    'notas muy largas' => [['notas_confidenciales_llaves' => str_repeat('a', 1001)], 'notas_confidenciales_llaves', 'Las notas no pueden superar los 1.000 caracteres.'],
]);

test('an open mandate can have no end date', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad(['tipo_mandato' => 'abierto', 'fecha_termino' => '']))
        ->assertSessionHasNoErrors();

    expect(DB::table('mandatos_propiedad')->value('fecha_termino'))->toBeNull();
});

test('an exclusive mandate has no maximum term', function () {
    $this->actingAs($this->user)
        ->post($this->rutaGuardar(), $this->datosPropiedad(['fecha_termino' => '2031-12-01']))
        ->assertSessionHasNoErrors();
});
