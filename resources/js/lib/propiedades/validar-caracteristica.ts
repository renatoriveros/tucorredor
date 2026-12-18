/**
 * Validación de las características (catalogo_caracteristicas) según su tipo de dato.
 * Replica StorePropiedadRequest::reglasCaracteristicas().
 */
import { LIMITES, MENSAJE_TEXTO_LIBRE, TEXTO_LIBRE, vacio } from './reglas';
import type { Caracteristica } from './tipos';

const MAXIMO_ENTERO = 99;
/** Decimales: por ahora solo Terraza (m²). */
const MAXIMO_DECIMAL = 9999.99;

function validarEntero(nombre: string, v: string): string | undefined {
    if (!/^-?\d+$/.test(v)) {
        return `${nombre} debe ser un número entero.`;
    }

    if (Number(v) < 0) {
        return `${nombre} no puede ser negativo.`;
    }

    return Number(v) > MAXIMO_ENTERO
        ? `${nombre} supera el máximo permitido (${MAXIMO_ENTERO}).`
        : undefined;
}

function validarDecimal(nombre: string, v: string): string | undefined {
    if (!/^-?\d+(\.\d+)?$/.test(v)) {
        return `${nombre} debe ser un número.`;
    }

    if (!/^-?\d+(\.\d{1,2})?$/.test(v)) {
        return `${nombre} admite como máximo 2 decimales.`;
    }

    if (Number(v) < 0) {
        return `${nombre} no puede ser negativo.`;
    }

    return Number(v) > MAXIMO_DECIMAL
        ? `${nombre} supera el máximo permitido (${MAXIMO_DECIMAL}).`
        : undefined;
}

function validarTexto(nombre: string, v: string): string | undefined {
    if (v.length > LIMITES.caracteristica_texto) {
        return `${nombre} supera el máximo permitido (${LIMITES.caracteristica_texto}).`;
    }

    return TEXTO_LIBRE.test(v) ? undefined : `${nombre} ${MENSAJE_TEXTO_LIBRE}`;
}

const elegir = (c: Caracteristica) =>
    `Elige una de las opciones de ${c.nombre}.`;

/** Valida el valor de una característica según su tipo de dato. Vacío = válido (no se guarda). */
export function validarCaracteristica(
    c: Caracteristica,
    valor: string,
): string | undefined {
    if (vacio(valor)) {
        return undefined;
    }

    const v = valor.trim();

    switch (c.tipo_dato) {
        case 'entero':
            return validarEntero(c.nombre, v);
        case 'decimal':
            return validarDecimal(c.nombre, v);
        case 'booleano':
            return v === 'si' || v === 'no' ? undefined : elegir(c);
        case 'opciones':
            return c.opciones?.includes(v) ? undefined : elegir(c);
        default:
            return validarTexto(c.nombre, v);
    }
}
