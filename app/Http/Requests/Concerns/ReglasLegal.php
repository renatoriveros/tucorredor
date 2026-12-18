<?php

namespace App\Http\Requests\Concerns;

use App\Models\SeguroPropiedad;
use App\Models\ServicioBasicoPropiedad;
use Closure;
use Illuminate\Validation\Rule;

/**
 * Reglas y mensajes del paso 3 de "Crear inmueble" (antecedentes legales): inscripción en el
 * Conservador, avalúo fiscal, seguros y servicios básicos. Todo es opcional.
 *
 * Tablas: propiedades (conservador, fojas, número, año, avalúo), seguros_propiedad, servicios_basicos_propiedad.
 * Par en el front: resources/js/lib/propiedades/reglas-legal.ts (mismas reglas y mensajes).
 * En los mensajes de listas, :position es el número de la fila (Seguro 1, Servicio 2…).
 */
trait ReglasLegal
{
    public const MAX_SEGUROS = 5;

    public const MAX_SERVICIOS = 6;

    /** Nombre de una empresa o del Conservador: letras, números, espacios y . , ' - */
    private const NOMBRE = "/^[\pL\pN\s.,'-]+$/u";

    /** Póliza o número de cliente: letras, números, espacios y . - / (ej. POL-INC-889012, NIS 2894102). */
    private const CODIGO = '/^[\pL\pN\s.\/-]+$/u';

    private const MONTO_MAXIMO = 99999999999;

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function reglasLegal(): array
    {
        // La inscripción se completa entera o no se completa: cada dato pide los otros tres.
        $inscripcion = fn (string $campo) => 'required_with:'.implode(',', array_diff(
            ['conservador', 'inscripcion_fojas', 'inscripcion_numero', 'inscripcion_anio'],
            [$campo],
        ));

        return [
            'conservador' => ['nullable', $inscripcion('conservador'), 'string', 'max:100', 'regex:'.self::NOMBRE],
            'inscripcion_fojas' => ['nullable', $inscripcion('inscripcion_fojas'), 'regex:/^\d{1,6}$/'],
            'inscripcion_numero' => ['nullable', $inscripcion('inscripcion_numero'), 'regex:/^\d{1,7}$/'],
            'inscripcion_anio' => ['nullable', $inscripcion('inscripcion_anio'), 'integer', 'min:1850', 'max:'.now()->year],
            'avaluo_fiscal' => ['nullable', 'integer', 'min:1', 'max:'.self::MONTO_MAXIMO],

            'seguros' => ['nullable', 'array', 'max:'.self::MAX_SEGUROS],
            'seguros.*.tipo_seguro' => ['required', Rule::in(SeguroPropiedad::TIPOS)],
            'seguros.*.compania_aseguradora' => ['required', 'string', 'max:100', 'regex:'.self::NOMBRE],
            'seguros.*.numero_poliza' => ['required', 'string', 'max:100', 'regex:'.self::CODIGO],
            'seguros.*.moneda' => ['required', Rule::in(['CLP', 'UF'])],
            'seguros.*.monto_cobertura' => ['required', 'numeric', 'gt:0', 'max:'.self::MONTO_MAXIMO, $this->decimalesCobertura(...)],
            'seguros.*.fecha_inicio' => ['required', 'date_format:Y-m-d'],
            'seguros.*.fecha_vencimiento' => ['required', 'date_format:Y-m-d', 'after:seguros.*.fecha_inicio'],

            'servicios' => ['nullable', 'array', 'max:'.self::MAX_SERVICIOS],
            'servicios.*.tipo_servicio' => ['required', 'distinct', Rule::in(ServicioBasicoPropiedad::TIPOS)],
            'servicios.*.proveedor_nombre' => ['required', 'string', 'max:100', 'regex:'.self::NOMBRE],
            'servicios.*.identificador_cliente' => ['required', 'string', 'max:100', 'regex:'.self::CODIGO],
            'servicios.*.estado_deuda' => ['required', Rule::in(ServicioBasicoPropiedad::ESTADOS_DEUDA)],
            // Al día no hay deuda: el monto no se pide y se guarda 0.
            'servicios.*.monto_deuda' => ['exclude_if:servicios.*.estado_deuda,al_dia', 'required', 'integer', 'min:1', 'max:999999999'],
            'servicios.*.fecha_vencimiento' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function mensajesLegal(): array
    {
        $anio = now()->year;

        return [
            'conservador.required_with' => 'Indica el Conservador donde está inscrita la propiedad.',
            'conservador.max' => 'El Conservador no puede superar los 100 caracteres.',
            'conservador.regex' => "El Conservador solo puede tener letras, números, espacios y . , ' -",
            'inscripcion_fojas.required_with' => 'Indica las fojas de la inscripción.',
            'inscripcion_fojas.regex' => 'Las fojas son solo números (hasta 6).',
            'inscripcion_numero.required_with' => 'Indica el número de la inscripción.',
            'inscripcion_numero.regex' => 'El número de inscripción son solo números (hasta 7).',
            'inscripcion_anio.required_with' => 'Indica el año de la inscripción.',
            'inscripcion_anio.integer' => 'El año de inscripción debe ser un número entero.',
            'inscripcion_anio.min' => "El año de inscripción debe estar entre 1850 y {$anio}.",
            'inscripcion_anio.max' => "El año de inscripción debe estar entre 1850 y {$anio}.",
            'avaluo_fiscal.integer' => 'El avalúo fiscal va en pesos, sin decimales.',
            'avaluo_fiscal.min' => 'El avalúo fiscal debe ser mayor que 0.',
            'avaluo_fiscal.max' => 'El avalúo fiscal no puede superar los $ 99.999.999.999.',

            'seguros.max' => 'Puedes registrar hasta '.self::MAX_SEGUROS.' seguros.',
            'seguros.*.tipo_seguro.*' => 'Seguro :position: elige el tipo de seguro.',
            'seguros.*.compania_aseguradora.required' => 'Seguro :position: ingresa la compañía aseguradora.',
            'seguros.*.compania_aseguradora.max' => 'Seguro :position: la compañía no puede superar los 100 caracteres.',
            'seguros.*.compania_aseguradora.regex' => "Seguro :position: la compañía solo puede tener letras, números, espacios y . , ' -",
            'seguros.*.numero_poliza.required' => 'Seguro :position: ingresa el número de póliza.',
            'seguros.*.numero_poliza.max' => 'Seguro :position: la póliza no puede superar los 100 caracteres.',
            'seguros.*.numero_poliza.regex' => 'Seguro :position: la póliza solo puede tener letras, números, espacios y . - /',
            'seguros.*.moneda.*' => 'Seguro :position: elige la moneda de la cobertura.',
            'seguros.*.monto_cobertura.required' => 'Seguro :position: ingresa el monto de la cobertura.',
            'seguros.*.monto_cobertura.numeric' => 'Seguro :position: la cobertura debe ser un número.',
            'seguros.*.monto_cobertura.gt' => 'Seguro :position: la cobertura debe ser mayor que 0.',
            'seguros.*.monto_cobertura.max' => 'Seguro :position: la cobertura supera el máximo permitido.',
            'seguros.*.fecha_inicio.*' => 'Seguro :position: indica el inicio de la vigencia.',
            'seguros.*.fecha_vencimiento.required' => 'Seguro :position: indica el vencimiento.',
            'seguros.*.fecha_vencimiento.date_format' => 'Seguro :position: indica el vencimiento.',
            'seguros.*.fecha_vencimiento.after' => 'Seguro :position: el vencimiento debe ser posterior al inicio.',

            'servicios.max' => 'Puedes registrar hasta '.self::MAX_SERVICIOS.' servicios.',
            'servicios.*.tipo_servicio.distinct' => 'Servicio :position: ese servicio ya está en la lista.',
            'servicios.*.tipo_servicio.*' => 'Servicio :position: elige el servicio.',
            'servicios.*.proveedor_nombre.required' => 'Servicio :position: ingresa la empresa o institución.',
            'servicios.*.proveedor_nombre.max' => 'Servicio :position: la empresa no puede superar los 100 caracteres.',
            'servicios.*.proveedor_nombre.regex' => "Servicio :position: la empresa solo puede tener letras, números, espacios y . , ' -",
            'servicios.*.identificador_cliente.required' => 'Servicio :position: ingresa el número de cliente.',
            'servicios.*.identificador_cliente.max' => 'Servicio :position: el número de cliente no puede superar los 100 caracteres.',
            'servicios.*.identificador_cliente.regex' => 'Servicio :position: el número de cliente solo puede tener letras, números, espacios y . - /',
            'servicios.*.estado_deuda.*' => 'Servicio :position: indica si está al día o con deuda.',
            'servicios.*.monto_deuda.required' => 'Servicio :position: ingresa el monto de la deuda.',
            'servicios.*.monto_deuda.integer' => 'Servicio :position: la deuda va en pesos, sin decimales.',
            'servicios.*.monto_deuda.min' => 'Servicio :position: la deuda debe ser mayor que 0.',
            'servicios.*.monto_deuda.max' => 'Servicio :position: la deuda supera el máximo permitido.',
            'servicios.*.fecha_vencimiento.*' => 'Servicio :position: la fecha de vencimiento no es válida.',
        ];
    }

    /** Cobertura en pesos sin decimales; en UF, hasta 2 (depende de la moneda de esa misma fila). */
    private function decimalesCobertura(string $campo, mixed $valor, Closure $fail): void
    {
        $fila = (int) explode('.', $campo)[1];
        $enPesos = $this->input("seguros.{$fila}.moneda") === 'CLP';
        $decimales = $enPesos ? '/^\d+$/' : '/^\d+(\.\d{1,2})?$/';

        if (is_numeric($valor) && ! preg_match($decimales, (string) $valor)) {
            $fail('Seguro '.($fila + 1).': '.($enPesos
                ? 'en pesos la cobertura va sin decimales.'
                : 'en UF la cobertura admite como máximo 2 decimales.'));
        }
    }
}
