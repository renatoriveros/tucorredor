/**
 * Piezas para escribir reglas del formulario "Crear propiedad": las usan reglas.ts y
 * reglas-publicacion.ts. Cada regla devuelve el mensaje de error, o undefined si está bien.
 */
import type { CamposTexto } from './tipos';

export type Regla = (valor: string, datos: CamposTexto) => string | undefined;

/** Letras, números, espacios y . , ; : ' ( ) ° - / */
export const TEXTO_LIBRE = /^[\p{L}\p{N}\s.,;:'()°/-]+$/u;
export const MENSAJE_TEXTO_LIBRE =
    "solo puede tener letras, números, espacios y . , ; : ' ( ) ° - /";

export const vacio = (v: string) => v.trim() === '';

export const requerido =
    (mensaje: string): Regla =>
    (v) =>
        vacio(v) ? mensaje : undefined;

export const minimo =
    (min: number, mensaje: string): Regla =>
    (v) =>
        !vacio(v) && v.trim().length < min ? mensaje : undefined;

export const maximo =
    (max: number, mensaje: string): Regla =>
    (v) =>
        v.trim().length > max ? mensaje : undefined;

export const patron =
    (regex: RegExp, mensaje: string): Regla =>
    (v) =>
        !vacio(v) && !regex.test(v.trim()) ? mensaje : undefined;
