/**
 * Validación de las imágenes: formato, peso de cada una, cantidad y peso total del envío.
 * Los límites vienen del servidor (App\Support\LimitesSubida), según la configuración real de PHP.
 */
import type { ErroresPropiedad, LimitesImagenes } from './tipos';

export const TIPOS_IMAGEN = ['image/jpeg', 'image/png', 'image/webp'];

/** Peso legible: "850 KB", "2,4 MB". */
export const formatearMb = (bytes: number): string =>
    bytes < 1024 * 1024
        ? `${Math.max(1, Math.round(bytes / 1024))} KB`
        : `${(bytes / 1024 / 1024).toLocaleString('es-CL', { maximumFractionDigits: 1 })} MB`;

export function validarImagenes(
    imagenes: File[],
    limites: LimitesImagenes,
): ErroresPropiedad {
    const errores: ErroresPropiedad = {};

    if (imagenes.length > limites.maxImagenes) {
        errores.imagenes = `Puedes subir como máximo ${limites.maxImagenes} imágenes.`;
    }

    imagenes.forEach((imagen, i) => {
        if (!TIPOS_IMAGEN.includes(imagen.type)) {
            errores[`imagenes.${i}`] =
                `La imagen ${i + 1} debe ser JPG, PNG o WebP.`;
        } else if (imagen.size > limites.maxImagenBytes) {
            errores[`imagenes.${i}`] =
                `La imagen ${i + 1} no puede pesar más de ${formatearMb(limites.maxImagenBytes)}.`;
        }
    });

    const total = imagenes.reduce((suma, imagen) => suma + imagen.size, 0);

    if (!errores.imagenes && total > limites.maxTotalBytes) {
        errores.imagenes = `Las imágenes suman ${formatearMb(total)} y el máximo por envío es ${formatearMb(limites.maxTotalBytes)}. Quita alguna o usa fotos más livianas.`;
    }

    return errores;
}
