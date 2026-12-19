/**
 * Reglas de los campos de texto del formulario "Crear propiedad" (datos, dirección y mandato).
 *
 * Replica las reglas y mensajes de app/Http/Requests/StorePropiedadRequest.php:
 * si cambias algo aquí, cámbialo allá (el backend es la validación definitiva).
 */
import { REGLAS_LEGAL } from './reglas-legal';
import { REGLAS_PUBLICACION } from './reglas-publicacion';
import {
    MENSAJE_TEXTO_LIBRE,
    TEXTO_LIBRE,
    maximo,
    patron,
    requerido,
    vacio,
} from './reglas-comunes';
import type { Regla } from './reglas-comunes';
import type { CampoPropiedad, CamposTexto } from './tipos';

export { MENSAJE_TEXTO_LIBRE, TEXTO_LIBRE, vacio } from './reglas-comunes';

/** Largo máximo de cada campo de texto (también se usa en maxLength). */
export const LIMITES = {
    /** 6 dígitos, guion y 4 dígitos (la columna admite 50, el formato del SII no más). */
    rol_avaluo: 11,
    calle: 150,
    numero: 30,
    depto_casa_oficina: 50,
    villa_condominio: 150,
    codigo_postal: 7,
    referencia: 255,
    caracteristica_texto: 255,
    codigo_interno_corredor: 50,
    notas_confidenciales_llaves: 1000,
} as const;

/** Letras (con tildes y ñ), números, espacios y . , ' ° - / */
const TEXTO_DIRECCION = /^[\p{L}\p{N}\s.,'°/-]+$/u;
/** Letras, números, espacios y - / */
const NUMERO_CALLE = /^[\p{L}\p{N}\s/-]+$/u;
const ROL_AVALUO = /^\d{1,6}-\d{1,4}$/;
const CODIGO_POSTAL = /^\d{7}$/;
const NUMERO = /^\d+(\.\d+)?$/;
const MAX_DECIMALES = /^\d+(\.\d{1,2})?$/;
const COORDENADA = /^-?\d+(\.\d+)?$/;
const MAX_8_DECIMALES = /^-?\d+(\.\d{1,8})?$/;
const SUPERFICIE_MAXIMA = 999999.99;

export const ANIO_MINIMO = 1800;

/** Mismos códigos que Propiedad::CONSERVACION y Propiedad::OCUPACION; el texto es el que se ve. */
export const ESTADOS_CONSERVACION = [
    { valor: 'nueva', texto: 'Nueva (a estrenar)' },
    { valor: 'usada', texto: 'Usada' },
    { valor: 'para_remodelar', texto: 'Para remodelar' },
] as const;

export const OCUPACIONES = [
    { valor: 'habitada_dueno', texto: 'Habitada por el dueño' },
    { valor: 'arrendada', texto: 'Arrendada' },
    { valor: 'desocupada', texto: 'Desocupada' },
] as const;

/** Opcional: vacío vale; si viene, tiene que ser uno de la lista. */
const unoDe =
    (lista: readonly { valor: string }[], mensaje: string): Regla =>
    (v) =>
        !vacio(v) && !lista.some((o) => o.valor === v) ? mensaje : undefined;
export const anioMaximo = (): number => new Date().getFullYear() + 5;

const superficie = (nombre: string): Regla[] => [
    patron(NUMERO, `La ${nombre} debe ser un número.`),
    patron(MAX_DECIMALES, `La ${nombre} admite como máximo 2 decimales.`),
    (v) =>
        !vacio(v) && Number(v) <= 0
            ? `La ${nombre} debe ser mayor que 0.`
            : undefined,
    (v) =>
        Number(v) > SUPERFICIE_MAXIMA
            ? `La ${nombre} no puede superar los 999.999,99 m².`
            : undefined,
];

const coordenada = (
    nombre: 'latitud' | 'longitud',
    otra: 'latitud' | 'longitud',
    limite: number,
    ejemplo: string,
): Regla[] => [
    (v, d) =>
        vacio(v) && !vacio(d[otra])
            ? `Si ingresas la ${otra}, ingresa también la ${nombre}.`
            : undefined,
    patron(COORDENADA, `La ${nombre} debe ser un número (ej. ${ejemplo}).`),
    (v) =>
        !vacio(v) && Math.abs(Number(v)) > limite
            ? `La ${nombre} debe estar entre -${limite} y ${limite}.`
            : undefined,
    patron(MAX_8_DECIMALES, `La ${nombre} admite como máximo 8 decimales.`),
];

/** Porcentaje con hasta 2 decimales, hasta 100 (y mayor que 0 si `mayorQueCero`). */
const porcentaje = (
    nombre: string,
    rango: string,
    mayorQueCero = false,
): Regla[] => [
    patron(NUMERO, `${nombre} debe ser un número.`),
    patron(MAX_DECIMALES, `${nombre} admite como máximo 2 decimales.`),
    (v) =>
        !vacio(v) && mayorQueCero && Number(v) <= 0
            ? `${nombre} debe ser mayor que 0.`
            : undefined,
    (v) => (!vacio(v) && Number(v) > 100 ? rango : undefined),
];

const FECHA = /^\d{4}-\d{2}-\d{2}$/;

const caracteresDireccion = (campo: string) =>
    `${campo} solo puede tener letras, números, espacios y . , ' ° - /`;

const REGLAS: Record<CampoPropiedad, Regla[]> = {
    // Datos de la propiedad
    id_propietario: [
        requerido('Busca al propietario por su RUT y selecciónalo.'),
    ],
    id_tipo_propiedad: [requerido('Selecciona el tipo de propiedad.')],
    rol_avaluo: [
        requerido('Ingresa el rol de avalúo (SII).'),
        maximo(
            LIMITES.rol_avaluo,
            'El rol de avalúo no puede superar los 11 caracteres.',
        ),
        patron(
            ROL_AVALUO,
            'El rol de avalúo debe tener el formato 12345-678 (solo números y un guion).',
        ),
    ],
    superficie_total_m2: [
        requerido('Ingresa la superficie total.'),
        ...superficie('superficie total'),
    ],
    superficie_util_m2: [
        ...superficie('superficie útil'),
        (v, d) =>
            !vacio(v) &&
            !vacio(d.superficie_total_m2) &&
            Number(v) > Number(d.superficie_total_m2)
                ? 'La superficie útil no puede ser mayor que la superficie total.'
                : undefined,
    ],
    anio_construccion: [
        patron(/^\d+$/, 'El año de construcción debe ser un número entero.'),
        (v) =>
            !vacio(v) && Number(v) < ANIO_MINIMO
                ? 'El año de construcción no puede ser anterior a 1800.'
                : undefined,
        (v) =>
            !vacio(v) && Number(v) > anioMaximo()
                ? `El año de construcción no puede ser posterior a ${anioMaximo()}.`
                : undefined,
    ],
    estado_conservacion: [
        unoDe(
            ESTADOS_CONSERVACION,
            'Elige un estado de conservación de la lista.',
        ),
    ],
    estado_ocupacion: [unoDe(OCUPACIONES, 'Elige una ocupación de la lista.')],

    // Dirección
    id_region: [requerido('Selecciona una región.')],
    id_comuna: [requerido('Selecciona una comuna.')],
    calle: [
        requerido('Ingresa la calle.'),
        (v) =>
            !vacio(v) && v.trim().length < 2
                ? 'La calle debe tener al menos 2 caracteres.'
                : undefined,
        maximo(LIMITES.calle, 'La calle no puede superar los 150 caracteres.'),
        patron(TEXTO_DIRECCION, caracteresDireccion('La calle')),
    ],
    numero: [
        requerido('Ingresa el número.'),
        maximo(LIMITES.numero, 'El número no puede superar los 30 caracteres.'),
        patron(
            NUMERO_CALLE,
            'El número solo puede tener letras, números, espacios y - / (ej. 4700 o S/N).',
        ),
    ],
    depto_casa_oficina: [
        maximo(
            LIMITES.depto_casa_oficina,
            'El depto / casa / oficina no puede superar los 50 caracteres.',
        ),
        patron(
            TEXTO_DIRECCION,
            caracteresDireccion('El depto / casa / oficina'),
        ),
    ],
    villa_condominio: [
        maximo(
            LIMITES.villa_condominio,
            'La villa / condominio no puede superar los 150 caracteres.',
        ),
        patron(TEXTO_DIRECCION, caracteresDireccion('La villa / condominio')),
    ],
    codigo_postal: [
        patron(
            CODIGO_POSTAL,
            'El código postal debe tener exactamente 7 dígitos.',
        ),
    ],
    referencia: [
        maximo(
            LIMITES.referencia,
            'La referencia no puede superar los 255 caracteres.',
        ),
        patron(TEXTO_LIBRE, `La referencia ${MENSAJE_TEXTO_LIBRE}`),
    ],
    latitud: coordenada('latitud', 'longitud', 90, '-33.4489'),
    longitud: coordenada('longitud', 'latitud', 180, '-70.6693'),

    // Operación y precio (reglas-publicacion.ts)
    ...REGLAS_PUBLICACION,

    // Mandato
    tipo_mandato: [requerido('Elige el tipo de mandato.')],
    comision_pactada_pct: [
        requerido('Ingresa la comisión pactada.'),
        ...porcentaje(
            'La comisión',
            'La comisión no puede superar el 100%.',
            true,
        ),
    ],
    permite_canje: [],
    // Sin canje no se reparte la comisión: el porcentaje no se pide.
    split_canje_pct: [
        (v, d) =>
            d.permite_canje === '1' && vacio(v)
                ? 'Ingresa el porcentaje de canje.'
                : undefined,
        (v, d) =>
            d.permite_canje === '1'
                ? porcentaje(
                      'El porcentaje de canje',
                      'El porcentaje de canje debe estar entre 0 y 100.',
                  )
                      .map((r) => r(v, d))
                      .find(Boolean)
                : undefined,
    ],
    fecha_inicio: [
        requerido('Ingresa la fecha de inicio del mandato.'),
        patron(FECHA, 'La fecha de inicio no es válida.'),
    ],
    fecha_termino: [
        // La exclusividad siempre tiene plazo; un mandato abierto puede no tenerlo.
        (v, d) =>
            d.tipo_mandato === 'exclusivo' && vacio(v)
                ? 'Un mandato exclusivo necesita fecha de término: indica hasta cuándo dura la exclusividad.'
                : undefined,
        patron(FECHA, 'La fecha de término no es válida.'),
        (v, d) =>
            !vacio(v) && !vacio(d.fecha_inicio) && v <= d.fecha_inicio
                ? 'La fecha de término debe ser posterior a la de inicio.'
                : undefined,
    ],
    codigo_interno_corredor: [
        maximo(
            LIMITES.codigo_interno_corredor,
            'El código interno no puede superar los 50 caracteres.',
        ),
        patron(/^\d+$/, 'El código interno solo puede tener números.'),
    ],
    notas_confidenciales_llaves: [
        maximo(
            LIMITES.notas_confidenciales_llaves,
            'Las notas no pueden superar los 1.000 caracteres.',
        ),
        (v) =>
            /[%=!]/.test(v)
                ? 'Las notas no pueden tener los caracteres % = !'
                : undefined,
    ],

    // Paso 3: inscripción en el Conservador y avalúo fiscal (reglas-legal.ts)
    ...REGLAS_LEGAL,
};

export const CAMPOS_TEXTO = Object.keys(REGLAS) as CampoPropiedad[];

/** Devuelve el primer error del campo, o undefined si es válido. */
export function validarCampo(
    campo: CampoPropiedad,
    datos: CamposTexto,
): string | undefined {
    for (const regla of REGLAS[campo]) {
        const error = regla(datos[campo] ?? '', datos);

        if (error) {
            return error;
        }
    }

    return undefined;
}
