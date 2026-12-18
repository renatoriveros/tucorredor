/**
 * Filtros mientras se escribe en "Crear propiedad": lo que nunca sirve ni se alcanza a escribir.
 * Son comodidad; la validación (reglas.ts ↔ StorePropiedadRequest) sigue revisando todo al enviar.
 * El hook use-formulario-propiedad.ts los aplica en campo().
 */
import type { CampoPropiedad, CamposTexto } from './tipos';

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

/**
 * Precio escrito a la chilena: el punto es de miles y la coma, decimal ("650.000" → 650000,
 * "5.250,50" → 5250.50). En pesos no hay decimales: se quitan puntos y comas. Hasta 11 enteros.
 * Se guarda con punto decimal, que es lo que espera el backend.
 */
export const filtrarPrecio = (valor: string, datos: CamposTexto): string =>
    filtrarMonto(valor, datos.tipo_moneda_precio);

/** Monto a la chilena en CLP (sin decimales) o UF (hasta 2): precio, cobertura de un seguro, avalúo. */
export function filtrarMonto(valor: string, moneda: string): string {
    const sinMiles = valor.replace(/\./g, '');

    // En pesos lo que va después de una coma (decimales) se descarta.
    if (moneda === 'CLP') {
        return (sinMiles.split(',')[0] ?? '').replace(/\D/g, '').slice(0, 11);
    }

    const [enteros = '', ...resto] = sinMiles.replace(/[^\d,]/g, '').split(',');
    const parteEntera = enteros.slice(0, 11);

    return resto.length > 0
        ? `${parteEntera}.${resto.join('').slice(0, 2)}`
        : parteEntera;
}

/**
 * Cómo se ve un monto guardado ("5250.5" → "5.250,5", "650000" → "650.000"): el inverso de
 * filtrarPrecio, para que el campo siempre muestre puntos de miles y coma decimal.
 */
export function montoChileno(guardado: string): string {
    const [enteros, decimales] = guardado.split('.');
    const conMiles = (enteros ?? '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    return decimales === undefined ? conMiles : `${conMiles},${decimales}`;
}

/** Descripción del aviso: quita lo que no está permitido (< > { } # & * = | ~ ^ @ _ \ `). */
export const filtrarDescripcion = (valor: string): string =>
    valor.replace(/[^\p{L}\p{N}\s.,;:'"()°/%$+¡!¿?-]/gu, '');

/** Código interno del corredor: solo números (es la numeración que lleva cada corredor). */
export const filtrarCodigoInterno = (valor: string): string =>
    valor.replace(/\D/g, '');

/** Notas confidenciales: texto libre, salvo los caracteres % = ! */
export const filtrarNotas = (valor: string): string =>
    valor.replace(/[%=!]/g, '');

export const FILTROS: Partial<
    Record<CampoPropiedad, (valor: string, datos: CamposTexto) => string>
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
    precio: filtrarPrecio,
    // Pesos: "95.000" → 95000; lo que va después de una coma (decimales) se descarta.
    gastos_comunes_referenciales: (v) =>
        (v.split(',')[0] ?? '').replace(/\D/g, '').slice(0, 7),
    titulo: filtrarReferencia,
    descripcion: filtrarDescripcion,
    notas_confidenciales_llaves: filtrarNotas,
    // Paso 3
    conservador: quitar(/[^\p{L}\p{N} .,'-]/gu),
    inscripcion_fojas: (v) => v.replace(/\D/g, '').slice(0, 6),
    inscripcion_numero: (v) => v.replace(/\D/g, '').slice(0, 7),
    inscripcion_anio: (v) => v.replace(/\D/g, '').slice(0, 4),
    avaluo_fiscal: (v) => filtrarMonto(v, 'CLP'),
};
