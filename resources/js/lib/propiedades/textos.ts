/**
 * Textos visibles de los códigos que guarda la base (operación, estado del aviso, mandato) y
 * cómo se muestra un precio. Los usan "Ver inmuebles" y la sección "Operación y precio".
 * Códigos en PublicacionPropiedad::OPERACIONES / ::ESTADOS y MandatoPropiedad.
 */
import { montoChileno } from './filtros';

export const TIPOS_OPERACION = [
    { valor: 'venta', texto: 'Venta' },
    { valor: 'arriendo', texto: 'Arriendo' },
    {
        valor: 'arriendo_con_opcion_compra',
        texto: 'Arriendo con opción de compra',
    },
] as const;

export const ESTADOS_PUBLICACION = [
    { valor: 'borrador', texto: 'Borrador' },
    { valor: 'en_revision', texto: 'En revisión' },
    { valor: 'rechazada', texto: 'Rechazada' },
    { valor: 'activa', texto: 'Publicada' },
    { valor: 'pausada', texto: 'Pausada' },
    { valor: 'cerrada_exito', texto: 'Cerrada con éxito' },
    { valor: 'cancelada', texto: 'Cancelada' },
] as const;

/** Texto de un código; si no está en la lista, el código tal cual. */
export const textoDe = (
    lista: readonly { valor: string; texto: string }[],
    valor: string | null,
): string => lista.find((o) => o.valor === valor)?.texto ?? valor ?? '';

/** Precio guardado ("650000.00", "5250.50") como se lee: "$ 650.000" o "UF 5.250,50". */
export function precioLegible(precio: string, moneda: string): string {
    const [enteros, decimales = ''] = precio.split('.');
    const sinCeros = /^0*$/.test(decimales);

    if (moneda === 'CLP') {
        return `$ ${montoChileno(enteros ?? '0')}`;
    }

    return `${moneda} ${montoChileno(sinCeros ? (enteros ?? '0') : `${enteros}.${decimales}`)}`;
}
