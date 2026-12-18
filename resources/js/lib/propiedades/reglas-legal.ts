/**
 * Reglas del paso 3 de "Crear inmueble" (antecedentes legales): inscripción en el Conservador,
 * avalúo fiscal, seguros y servicios básicos. Todo es opcional.
 *
 * Par en el backend: app/Http/Requests/Concerns/ReglasLegal.php (mismas reglas y mensajes;
 * el backend es la validación definitiva). Las filas de seguros y servicios se validan con
 * validarLegal(), que devuelve las claves como Laravel: "seguros.0.numero_poliza".
 */
import { patron, vacio } from './reglas-comunes';
import type { Regla } from './reglas-comunes';
import type {
    CampoPropiedad,
    ErroresPropiedad,
    SeguroForm,
    ServicioForm,
} from './tipos';

export const MAX_SEGUROS = 5;
export const MAX_SERVICIOS = 6;

export const TIPOS_SEGURO = [
    { valor: 'incendio_sismo', texto: 'Incendio y sismo' },
    { valor: 'arriendo_garantizado', texto: 'Arriendo garantizado' },
    { valor: 'responsabilidad_civil', texto: 'Responsabilidad civil' },
] as const;

export const TIPOS_SERVICIO = [
    { valor: 'agua', texto: 'Agua' },
    { valor: 'luz', texto: 'Luz' },
    { valor: 'gas', texto: 'Gas' },
    { valor: 'gasto_comun', texto: 'Gasto común' },
    { valor: 'contribuciones', texto: 'Contribuciones' },
    { valor: 'aseo_municipal', texto: 'Aseo municipal' },
] as const;

export const ESTADOS_DEUDA = [
    { valor: 'al_dia', texto: 'Al día' },
    { valor: 'pendiente', texto: 'Pendiente' },
    { valor: 'en_mora', texto: 'En mora' },
] as const;

export const SEGURO_VACIO: SeguroForm = {
    tipo_seguro: '',
    compania_aseguradora: '',
    numero_poliza: '',
    moneda: 'UF',
    monto_cobertura: '',
    fecha_inicio: '',
    fecha_vencimiento: '',
};

export const SERVICIO_VACIO: ServicioForm = {
    tipo_servicio: '',
    proveedor_nombre: '',
    identificador_cliente: '',
    estado_deuda: '',
    monto_deuda: '',
    fecha_vencimiento: '',
};

/** Nombre de una empresa o del Conservador: letras, números, espacios y . , ' - */
const NOMBRE = /^[\p{L}\p{N}\s.,'-]+$/u;
/** Póliza o número de cliente: letras, números, espacios y . - / */
const CODIGO = /^[\p{L}\p{N}\s./-]+$/u;
const FECHA = /^\d{4}-\d{2}-\d{2}$/;
const MONTO_MAXIMO = 99_999_999_999;

const INSCRIPCION = [
    'conservador',
    'inscripcion_fojas',
    'inscripcion_numero',
    'inscripcion_anio',
] as const;

/** La inscripción se completa entera o no se completa: si hay otro dato, este es obligatorio. */
const conLosDemas =
    (campo: (typeof INSCRIPCION)[number], mensaje: string): Regla =>
    (v, d) =>
        vacio(v) && INSCRIPCION.some((c) => c !== campo && !vacio(d[c]))
            ? mensaje
            : undefined;

type CampoLegal = Extract<
    CampoPropiedad,
    (typeof INSCRIPCION)[number] | 'avaluo_fiscal'
>;

export const REGLAS_LEGAL: Record<CampoLegal, Regla[]> = {
    conservador: [
        conLosDemas(
            'conservador',
            'Indica el Conservador donde está inscrita la propiedad.',
        ),
        (v) =>
            v.trim().length > 100
                ? 'El Conservador no puede superar los 100 caracteres.'
                : undefined,
        patron(
            NOMBRE,
            "El Conservador solo puede tener letras, números, espacios y . , ' -",
        ),
    ],
    inscripcion_fojas: [
        conLosDemas('inscripcion_fojas', 'Indica las fojas de la inscripción.'),
        patron(/^\d{1,6}$/, 'Las fojas son solo números (hasta 6).'),
    ],
    inscripcion_numero: [
        conLosDemas(
            'inscripcion_numero',
            'Indica el número de la inscripción.',
        ),
        patron(
            /^\d{1,7}$/,
            'El número de inscripción son solo números (hasta 7).',
        ),
    ],
    inscripcion_anio: [
        conLosDemas('inscripcion_anio', 'Indica el año de la inscripción.'),
        patron(/^\d+$/, 'El año de inscripción debe ser un número entero.'),
        (v) => {
            const anio = new Date().getFullYear();

            return !vacio(v) && (Number(v) < 1850 || Number(v) > anio)
                ? `El año de inscripción debe estar entre 1850 y ${anio}.`
                : undefined;
        },
    ],
    avaluo_fiscal: [
        patron(/^\d+$/, 'El avalúo fiscal va en pesos, sin decimales.'),
        (v) =>
            !vacio(v) && Number(v) < 1
                ? 'El avalúo fiscal debe ser mayor que 0.'
                : undefined,
        (v) =>
            Number(v) > MONTO_MAXIMO
                ? 'El avalúo fiscal no puede superar los $ 99.999.999.999.'
                : undefined,
    ],
};

/** Primer mensaje que aplica de una lista [condición, mensaje]; undefined si ninguna. */
const primero = (casos: [boolean, string][]) =>
    casos.find(([falla]) => falla)?.[1];

function erroresSeguro(
    s: SeguroForm,
    n: number,
): Partial<Record<keyof SeguroForm, string>> {
    const p = `Seguro ${n}:`;
    const monto = s.monto_cobertura.trim();
    const enPesos = s.moneda === 'CLP';

    return {
        tipo_seguro: primero([
            [
                !TIPOS_SEGURO.some((t) => t.valor === s.tipo_seguro),
                `${p} elige el tipo de seguro.`,
            ],
        ]),
        compania_aseguradora: primero([
            [
                vacio(s.compania_aseguradora),
                `${p} ingresa la compañía aseguradora.`,
            ],
            [
                s.compania_aseguradora.trim().length > 100,
                `${p} la compañía no puede superar los 100 caracteres.`,
            ],
            [
                !NOMBRE.test(s.compania_aseguradora.trim()),
                `${p} la compañía solo puede tener letras, números, espacios y . , ' -`,
            ],
        ]),
        numero_poliza: primero([
            [vacio(s.numero_poliza), `${p} ingresa el número de póliza.`],
            [
                s.numero_poliza.trim().length > 100,
                `${p} la póliza no puede superar los 100 caracteres.`,
            ],
            [
                !CODIGO.test(s.numero_poliza.trim()),
                `${p} la póliza solo puede tener letras, números, espacios y . - /`,
            ],
        ]),
        monto_cobertura: primero([
            [monto === '', `${p} ingresa el monto de la cobertura.`],
            [
                !/^\d+(\.\d+)?$/.test(monto),
                `${p} la cobertura debe ser un número.`,
            ],
            [Number(monto) <= 0, `${p} la cobertura debe ser mayor que 0.`],
            [
                Number(monto) > MONTO_MAXIMO,
                `${p} la cobertura supera el máximo permitido.`,
            ],
            [
                enPesos && !/^\d+$/.test(monto),
                `${p} en pesos la cobertura va sin decimales.`,
            ],
            [
                !/^\d+(\.\d{1,2})?$/.test(monto),
                `${p} en UF la cobertura admite como máximo 2 decimales.`,
            ],
        ]),
        fecha_inicio: primero([
            [
                !FECHA.test(s.fecha_inicio),
                `${p} indica el inicio de la vigencia.`,
            ],
        ]),
        fecha_vencimiento: primero([
            [!FECHA.test(s.fecha_vencimiento), `${p} indica el vencimiento.`],
            // Las fechas AAAA-MM-DD se comparan bien como texto.
            [
                FECHA.test(s.fecha_inicio) &&
                    s.fecha_vencimiento <= s.fecha_inicio,
                `${p} el vencimiento debe ser posterior al inicio.`,
            ],
        ]),
    };
}

function erroresServicio(
    s: ServicioForm,
    n: number,
    repetido: boolean,
): Partial<Record<keyof ServicioForm, string>> {
    const p = `Servicio ${n}:`;
    const monto = s.monto_deuda.trim();

    return {
        tipo_servicio: primero([
            [
                !TIPOS_SERVICIO.some((t) => t.valor === s.tipo_servicio),
                `${p} elige el servicio.`,
            ],
            [repetido, `${p} ese servicio ya está en la lista.`],
        ]),
        proveedor_nombre: primero([
            [
                vacio(s.proveedor_nombre),
                `${p} ingresa la empresa o institución.`,
            ],
            [
                s.proveedor_nombre.trim().length > 100,
                `${p} la empresa no puede superar los 100 caracteres.`,
            ],
            [
                !NOMBRE.test(s.proveedor_nombre.trim()),
                `${p} la empresa solo puede tener letras, números, espacios y . , ' -`,
            ],
        ]),
        identificador_cliente: primero([
            [
                vacio(s.identificador_cliente),
                `${p} ingresa el número de cliente.`,
            ],
            [
                s.identificador_cliente.trim().length > 100,
                `${p} el número de cliente no puede superar los 100 caracteres.`,
            ],
            [
                !CODIGO.test(s.identificador_cliente.trim()),
                `${p} el número de cliente solo puede tener letras, números, espacios y . - /`,
            ],
        ]),
        estado_deuda: primero([
            [s.estado_deuda === '', `${p} indica si está al día o con deuda.`],
        ]),
        // Al día no hay deuda: el monto no se pide.
        monto_deuda:
            s.estado_deuda === 'al_dia' || s.estado_deuda === ''
                ? undefined
                : primero([
                      [monto === '', `${p} ingresa el monto de la deuda.`],
                      [
                          !/^\d+$/.test(monto),
                          `${p} la deuda va en pesos, sin decimales.`,
                      ],
                      [
                          Number(monto) < 1,
                          `${p} la deuda debe ser mayor que 0.`,
                      ],
                      [
                          Number(monto) > 999_999_999,
                          `${p} la deuda supera el máximo permitido.`,
                      ],
                  ]),
        fecha_vencimiento: primero([
            [
                !vacio(s.fecha_vencimiento) && !FECHA.test(s.fecha_vencimiento),
                `${p} la fecha de vencimiento no es válida.`,
            ],
        ]),
    };
}

/** Errores de las filas de seguros y servicios, con claves como las de Laravel ("seguros.0.moneda"). */
export function validarLegal(
    seguros: SeguroForm[],
    servicios: ServicioForm[],
): ErroresPropiedad {
    const errores: ErroresPropiedad = {};
    const agregar = (
        lista: string,
        i: number,
        fila: Record<string, string | undefined>,
    ) =>
        Object.entries(fila).forEach(([campo, error]) => {
            if (error) {
                errores[`${lista}.${i}.${campo}`] = error;
            }
        });

    seguros.forEach((s, i) => agregar('seguros', i, erroresSeguro(s, i + 1)));

    // Como la regla distinct de Laravel: se marcan todas las filas con el servicio repetido.
    servicios.forEach((s, i) =>
        agregar(
            'servicios',
            i,
            erroresServicio(
                s,
                i + 1,
                s.tipo_servicio !== '' &&
                    servicios.filter((o) => o.tipo_servicio === s.tipo_servicio)
                        .length > 1,
            ),
        ),
    );

    return errores;
}
