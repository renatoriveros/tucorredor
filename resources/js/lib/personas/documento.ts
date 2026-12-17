/**
 * Documento para buscar o registrar al dueño: RUT (persona o empresa) o pasaporte.
 * Par en el backend: app/Http/Requests/BuscarPropietarioRequest.php y app/Support/Pasaporte.php
 * (mismas reglas y mismos mensajes).
 */
import { limpiarRut, rutValido } from '@/lib/rut';

export type TipoDocumento = 'rut' | 'pasaporte';

/** Pasaporte: solo letras mayúsculas y números ("ab-123 456" → "AB123456"). */
export function normalizarPasaporte(valor: string): string {
    return valor.toUpperCase().replace(/[^A-Z0-9]/g, '');
}

/** Mensaje de error del documento, o undefined si está bien. */
export function errorDocumento(
    tipo: TipoDocumento,
    valor: string,
): string | undefined {
    if (valor.trim() === '') {
        return 'Ingresa el RUT o pasaporte del propietario.';
    }

    if (tipo === 'pasaporte') {
        return /^[A-Z0-9]{5,20}$/.test(normalizarPasaporte(valor))
            ? undefined
            : 'El pasaporte debe tener entre 5 y 20 letras o números.';
    }

    return rutValido(valor)
        ? undefined
        : 'El RUT ingresado no es válido. Revisa el número y el dígito verificador.';
}

/**
 * En Chile los RUT de empresa parten en 50.000.000: sirve para marcar "Es empresa" por defecto.
 * El corredor lo puede cambiar.
 */
export function pareceEmpresa(rut: string): boolean {
    return Number(limpiarRut(rut).slice(0, -1)) >= 50_000_000;
}

/** Perfil que puede ser dueño, como lo devuelve el servidor. */
export type PerfilDueno = { id: number; nombre: string; rol: string };

/** Mensaje para errores HTTP que no son de validación (límite de intentos, caída del servidor). */
export function mensajeErrorHttp(status: number): string {
    return status === 429
        ? 'Hiciste muchos intentos seguidos. Espera un minuto e inténtalo de nuevo.'
        : 'No se pudo completar la operación. Inténtalo de nuevo.';
}

export const SIN_CONEXION =
    'No hay conexión con el servidor. Revisa tu internet e inténtalo de nuevo.';
