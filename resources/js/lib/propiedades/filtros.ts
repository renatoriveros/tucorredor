/**
 * Filtros mientras se escribe en "Crear propiedad": lo que nunca sirve ni se alcanza a escribir.
 * Son comodidad; la validación (reglas.ts ↔ StorePropiedadRequest) sigue revisando todo al enviar.
 * El hook use-formulario-propiedad.ts los aplica en campo().
 */
import type { CampoPropiedad } from './tipos';

/** Rol SII: manzana (hasta 6 dígitos), guion y predio (hasta 4 dígitos). */
const DIGITOS_MANZANA = 6;
const DIGITOS_PREDIO = 4;

/** Superficie: hasta 999.999,99 m² (6 enteros y 2 decimales, como la columna decimal(8,2)). */
const ENTEROS_SUPERFICIE = 6;

/**
 * Rol de avalúo: solo números y un guion. Si se escriben más de 6 números seguidos, el guion se
 * pone solo ("1234567" → "123456-7").
 */
export function filtrarRolAvaluo(valor: string): string {
    const [manzana = '', ...resto] = valor.replace(/[^\d-]/g, '').split('-');
    const tieneGuion = resto.length > 0;
    const predio = resto.join('');

    if (!tieneGuion && manzana.length > DIGITOS_MANZANA) {
        return `${manzana.slice(0, DIGITOS_MANZANA)}-${manzana.slice(DIGITOS_MANZANA, DIGITOS_MANZANA + DIGITOS_PREDIO)}`;
    }

    return tieneGuion
        ? `${manzana.slice(0, DIGITOS_MANZANA)}-${predio.slice(0, DIGITOS_PREDIO)}`
        : manzana;
}

/**
 * Superficie en m²: solo números y un separador decimal. La coma se cambia por punto
 * ("75,5" → "75.5"), como la escribe cualquiera en Chile, y se limitan enteros y decimales.
 */
export function filtrarSuperficie(valor: string): string {
    const [enteros = '', ...resto] = valor
        .replace(',', '.')
        .replace(/[^\d.]/g, '')
        .split('.');
    const parteEntera = enteros.slice(0, ENTEROS_SUPERFICIE);

    return resto.length > 0
        ? `${parteEntera}.${resto.join('').slice(0, 2)}`
        : parteEntera;
}

/**
 * Dirección: quita lo que no está en la lista blanca de cada campo (la misma de reglas.ts ↔
 * StorePropiedadRequest), así = ? ¡ " $ % # & < > y similares no se alcanzan a escribir.
 */
const quitar =
    (noPermitidos: RegExp) =>
    (valor: string): string =>
        // Al quitar un símbolo entre espacios ("Apoquindo = 4500") quedaría un espacio doble.
        valor.replace(noPermitidos, '').replace(/ {2,}/g, ' ');

/** Calle, depto y villa: letras, números, espacios y . , ' ° - / */
export const filtrarTextoDireccion = quitar(/[^\p{L}\p{N} .,'°/-]/gu);
/** Número: letras, números, espacios y - / (ej. 4700, S/N, 123-B) */
export const filtrarNumeroCalle = quitar(/[^\p{L}\p{N} /-]/gu);
/** Referencia: letras, números, espacios y . , ; : ' ( ) ° - / */
export const filtrarReferencia = quitar(/[^\p{L}\p{N} .,;:'()°/-]/gu);
/** Código postal: solo dígitos, hasta 7. */
export const filtrarCodigoPostal = (valor: string): string =>
    valor.replace(/\D/g, '').slice(0, 7);
/** Latitud y longitud: dígitos, un signo menos al inicio y un punto (la coma se cambia por punto). */
export function filtrarCoordenada(valor: string): string {
    const negativo = valor.trim().startsWith('-') ? '-' : '';
    const [enteros = '', ...resto] = valor
        .replace(',', '.')
        .replace(/[^\d.]/g, '')
        .split('.');

    return (
        negativo + (resto.length > 0 ? `${enteros}.${resto.join('')}` : enteros)
    );
}

/** Código interno del corredor: solo números (es la numeración que lleva cada corredor). */
export const filtrarCodigoInterno = (valor: string): string =>
    valor.replace(/\D/g, '');

/** Notas confidenciales: texto libre, salvo los caracteres % = ! */
export const filtrarNotas = (valor: string): string =>
    valor.replace(/[%=!]/g, '');

export const FILTROS: Partial<
    Record<CampoPropiedad, (valor: string) => string>
> = {
    rol_avaluo: filtrarRolAvaluo,
    superficie_total_m2: filtrarSuperficie,
    superficie_util_m2: filtrarSuperficie,
    calle: filtrarTextoDireccion,
    numero: filtrarNumeroCalle,
    depto_casa_oficina: filtrarTextoDireccion,
    villa_condominio: filtrarTextoDireccion,
    codigo_postal: filtrarCodigoPostal,
    referencia: filtrarReferencia,
    latitud: filtrarCoordenada,
    longitud: filtrarCoordenada,
    codigo_interno_corredor: filtrarCodigoInterno,
    notas_confidenciales_llaves: filtrarNotas,
};
