/**
 * Reglas del aviso (publicaciones_propiedad) de "Crear propiedad": operación y precio (tarjeta
 * "Lo esencial") y título, descripción y envío a revisión (tarjeta "Aviso").
 *
 * Par en el backend: app/Http/Requests/Concerns/ReglasPublicacion.php (mismas reglas y mensajes;
 * el backend es la validación definitiva).
 */
import {
    MENSAJE_TEXTO_LIBRE,
    TEXTO_LIBRE,
    maximo,
    minimo,
    patron,
    requerido,
    vacio,
} from './reglas-comunes';
import type { Regla } from './reglas-comunes';
import type { CampoPropiedad } from './tipos';

export const LIMITES_PUBLICACION = {
    titulo: 200,
    descripcion: 3000,
} as const;

/** Descripción: texto libre con puntuación de un aviso (¡! ¿? " % $ +), sin < > { } # & * = … */
const DESCRIPCION = /^[\p{L}\p{N}\s.,;:'"()°/%$+¡!¿?-]+$/u;
const NUMERO = /^\d+(\.\d+)?$/;
const PRECIO_MAXIMO = 99_999_999_999;

type CampoPublicacion = Extract<
    CampoPropiedad,
    | 'operacion'
    | 'tipo_moneda_precio'
    | 'precio'
    | 'gastos_comunes_referenciales'
    | 'titulo'
    | 'descripcion'
    | 'mostrar_direccion_exacta'
    | 'enviar_revision'
>;

/** En pesos no hay decimales; en UF, hasta 2 (ej. 5.250,50 UF). */
const decimalesPrecio: Regla = (v, d) => {
    if (vacio(v) || !NUMERO.test(v.trim())) {
        return undefined;
    }

    const decimales = v.trim().split('.')[1]?.length ?? 0;

    if (d.tipo_moneda_precio === 'CLP' && decimales > 0) {
        return 'En pesos (CLP) el precio va sin decimales.';
    }

    return decimales > 2
        ? 'En UF el precio admite como máximo 2 decimales.'
        : undefined;
};

/**
 * Obligatorio solo si el aviso va a revisión. Al editar un aviso publicado, enviar_revision ya
 * viene en '1' (PropiedadEdicionService), igual que lo exige UpdatePropiedadRequest.
 */
const paraRevision =
    (mensaje: string): Regla =>
    (v, d) =>
        d.enviar_revision === '1' && vacio(v) ? mensaje : undefined;

export const REGLAS_PUBLICACION: Record<CampoPublicacion, Regla[]> = {
    operacion: [requerido('Elige la operación: venta o arriendo.')],
    tipo_moneda_precio: [requerido('Elige la moneda del precio.')],
    precio: [
        requerido('Ingresa el precio.'),
        patron(NUMERO, 'El precio debe ser un número.'),
        (v) =>
            !vacio(v) && NUMERO.test(v.trim()) && Number(v) <= 0
                ? 'El precio debe ser mayor que 0.'
                : undefined,
        (v) =>
            Number(v) > PRECIO_MAXIMO
                ? 'El precio no puede superar 99.999.999.999.'
                : undefined,
        decimalesPrecio,
    ],
    gastos_comunes_referenciales: [
        patron(/^\d+$/, 'Los gastos comunes van en pesos, sin decimales.'),
        (v) =>
            Number(v) > 9_999_999
                ? 'Los gastos comunes no pueden superar $9.999.999.'
                : undefined,
    ],
    // Un borrador se guarda sin título ni descripción: se piden al enviarlo a revisión.
    titulo: [
        paraRevision('Para enviar el aviso a revisión ingresa el título.'),
        minimo(10, 'El título debe tener al menos 10 caracteres.'),
        maximo(
            LIMITES_PUBLICACION.titulo,
            'El título no puede superar los 200 caracteres.',
        ),
        patron(TEXTO_LIBRE, `El título ${MENSAJE_TEXTO_LIBRE}`),
    ],
    descripcion: [
        paraRevision('Para enviar el aviso a revisión ingresa la descripción.'),
        minimo(30, 'La descripción debe tener al menos 30 caracteres.'),
        maximo(
            LIMITES_PUBLICACION.descripcion,
            'La descripción no puede superar los 3.000 caracteres.',
        ),
        patron(
            DESCRIPCION,
            'La descripción no puede tener < > { } [ ] # & * = | ~ ^ @ _ \\ ni `',
        ),
    ],
    mostrar_direccion_exacta: [],
    enviar_revision: [],
};
