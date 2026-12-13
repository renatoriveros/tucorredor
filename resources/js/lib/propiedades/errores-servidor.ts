/**
 * Mensajes para los errores que NO son de validación: el servidor falló, la sesión expiró,
 * se envió demasiado, o no hay conexión. Los errores de validación (422) se muestran bajo cada campo.
 */
import { formatearMb } from './validar-imagenes';

export function mensajeErrorHttp(
    status: number,
    maxTotalBytes: number,
): string {
    switch (status) {
        case 403:
            return 'No tienes permiso para crear propiedades.';
        case 413:
            return `El envío es demasiado grande. Las imágenes deben sumar menos de ${formatearMb(maxTotalBytes)}.`;
        case 419:
            return 'Tu sesión expiró. Recarga la página e inténtalo de nuevo (tus datos siguen en el formulario).';
        case 429:
            return 'Demasiados intentos seguidos. Espera un momento y vuelve a intentarlo.';
        case 503:
            return 'El sistema está en mantención. Inténtalo en unos minutos.';
        default:
            return status >= 500
                ? 'Ocurrió un error en el servidor y la propiedad no se guardó. Inténtalo de nuevo; si sigue fallando, avisa al equipo técnico.'
                : `No se pudo guardar la propiedad (error ${status}).`;
    }
}

export const MENSAJE_SIN_CONEXION =
    'No hay conexión con el servidor. Revisa tu internet e inténtalo de nuevo; tus datos siguen en el formulario.';
