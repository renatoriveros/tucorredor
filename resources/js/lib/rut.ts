/**
 * RUT chileno en el front: limpiar, formatear mientras se escribe y validar el dígito verificador.
 * Misma lógica que app/Support/Rut.php (el backend vuelve a validar).
 */

/** "21.763.279-K" tiene 12 caracteres: el máximo del campo. */
export const RUT_LARGO_MAXIMO = 12;

/** Hasta 8 dígitos de cuerpo + 1 dígito verificador. */
const MAXIMO_SIN_FORMATO = 9;

/**
 * Deja solo dígitos y una K final, en mayúscula: "21.763.279-k" → "21763279K".
 * Una K que no está al final se descarta (solo puede ser dígito verificador).
 */
export function limpiarRut(valor: string): string {
    const limpio = valor.toUpperCase().replace(/[^0-9K]/g, '');
    const sinKIntermedias = limpio.replace(/K(?=.)/g, '');

    return sinKIntermedias.slice(0, MAXIMO_SIN_FORMATO);
}

/** Formato mientras se escribe: "217632" → "21.763-2", "21763279K" → "21.763.279-K". */
export function formatearRut(valor: string): string {
    const limpio = limpiarRut(valor);

    if (limpio.length < 2) {
        return limpio;
    }

    const cuerpo = limpio.slice(0, -1).replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    return `${cuerpo}-${limpio.slice(-1)}`;
}

/** Dígito verificador (módulo 11) de un cuerpo de RUT: "21763279" → "K". */
export function calcularDv(cuerpo: string): string {
    let suma = 0;
    let multiplicador = 2;

    for (let i = cuerpo.length - 1; i >= 0; i--) {
        suma += Number(cuerpo[i]) * multiplicador;
        multiplicador = multiplicador === 7 ? 2 : multiplicador + 1;
    }

    const resto = 11 - (suma % 11);

    return resto === 11 ? '0' : resto === 10 ? 'K' : String(resto);
}

/** true si el RUT tiene forma válida y su dígito verificador corresponde. */
export function rutValido(valor: string): boolean {
    const limpio = limpiarRut(valor);
    const cuerpo = limpio.slice(0, -1);

    return (
        /^[1-9]\d{0,7}$/.test(cuerpo) && calcularDv(cuerpo) === limpio.slice(-1)
    );
}
