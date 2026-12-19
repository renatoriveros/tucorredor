/**
 * Motivo de rechazo de un aviso: obligatorio, entre 10 y 500 caracteres, sin < > { }.
 * Par en el backend: app/Http/Requests/RechazarPublicacionRequest.php (mismos mensajes).
 */
export const MIN_MOTIVO_RECHAZO = 10;
export const MAX_MOTIVO_RECHAZO = 500;

/** Motivos frecuentes para elegir con un clic (el revisor puede completarlos). */
export const MOTIVOS_RECHAZO = [
    'Las fotos no se ven bien o no corresponden a la propiedad.',
    'El precio parece un error de digitación.',
    'La descripción tiene datos de contacto o enlaces.',
    'Falta información importante en la descripción.',
] as const;

export function validarMotivoRechazo(motivo: string): string | undefined {
    const texto = motivo.trim();

    if (texto === '') {
        return 'Escribe el motivo del rechazo: el corredor lo verá para corregir el aviso.';
    }

    if (texto.length < MIN_MOTIVO_RECHAZO) {
        return `El motivo debe tener al menos ${MIN_MOTIVO_RECHAZO} caracteres.`;
    }

    if (texto.length > MAX_MOTIVO_RECHAZO) {
        return `El motivo puede tener como máximo ${MAX_MOTIVO_RECHAZO} caracteres.`;
    }

    return /[<>{}]/.test(texto)
        ? 'El motivo no puede tener < > { }'
        : undefined;
}
