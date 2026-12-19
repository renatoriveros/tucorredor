/**
 * Motivo al dar de baja una propiedad ("Eliminar inmueble"): opcional, hasta 150 caracteres.
 * Par en el backend: app/Http/Requests/BajaPropiedadRequest.php (mismos mensajes).
 */
import { MENSAJE_TEXTO_LIBRE, TEXTO_LIBRE, vacio } from './reglas-comunes';

export const MAX_MOTIVO_BAJA = 150;

/** Motivos frecuentes para elegir con un clic (se pueden escribir otros). */
export const MOTIVOS_BAJA = [
    'Vendida o arrendada por otro medio',
    'El dueño desistió',
    'Terminó el mandato',
    'Datos duplicados o de prueba',
] as const;

export function validarMotivoBaja(motivo: string): string | undefined {
    if (vacio(motivo)) {
        return undefined;
    }

    if (motivo.trim().length > MAX_MOTIVO_BAJA) {
        return `El motivo puede tener como máximo ${MAX_MOTIVO_BAJA} caracteres.`;
    }

    return TEXTO_LIBRE.test(motivo.trim())
        ? undefined
        : `El motivo ${MENSAJE_TEXTO_LIBRE}`;
}
