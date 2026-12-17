/**
 * Datos de un dueño nuevo (persona o empresa) al registrarlo desde "Crear propiedad".
 * Par en el backend: app/Http/Requests/RegistrarPropietarioRequest.php (mismas reglas y mensajes).
 *
 * Dos capas en el front: los filtros (limpiar*) impiden escribir caracteres no permitidos
 * mientras se escribe, y validarPropietarioNuevo avisa lo que falta o sobra al enviar.
 */
export type DatosPropietarioNuevo = {
    es_empresa: boolean;
    nombres: string;
    apellidos: string;
    telefono: string;
    email: string;
};

export const PROPIETARIO_VACIO: DatosPropietarioNuevo = {
    es_empresa: false,
    nombres: '',
    apellidos: '',
    telefono: '',
    email: '',
};

/** Nombres, apellidos, razón social y correo: máximo 50 (se ve con un contador). */
export const LARGO_MAXIMO = 50;

/** Teléfono: hasta 15 dígitos (estándar internacional), sin contar el "+". */
const DIGITOS_TELEFONO = 15;

/** Personas: letras (con tildes y ñ), espacios, apóstrofo y guion (O'Higgins, Pérez-Cotapos). */
const NOMBRE = /^[\p{L}\s'-]+$/u;
/** Empresas: lo anterior más números, punto y coma (Inversiones Sur 2 Ltda.). */
const RAZON_SOCIAL = /^[\p{L}\p{N}\s.,'-]+$/u;
const TELEFONO = /^\+[0-9]{8,15}$/;
/** Letras, números y . _ + - antes de la @. */
const EMAIL =
    /^[A-Za-z0-9._+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$/;

/**
 * Quita lo que no se permite en nombres o razón social (ej. ! " # $ % & / ( ) = ? ¡) y junta los
 * espacios repetidos que quedan al borrarlo ("O'Higgins (2) Soto" → "O'Higgins Soto").
 */
export function limpiarNombre(valor: string, esEmpresa: boolean): string {
    return valor
        .replace(esEmpresa ? /[^\p{L}\p{N}\s.,'-]/gu : /[^\p{L}\s'-]/gu, '')
        .replace(/\s{2,}/g, ' ');
}

/** Solo números, con el "+" al inicio puesto automáticamente: "9 8765-4321" → "+987654321". */
export function limpiarTelefono(valor: string): string {
    const digitos = valor.replace(/\D/g, '').slice(0, DIGITOS_TELEFONO);

    return digitos === '' ? '' : `+${digitos}`;
}

/** Quita espacios y símbolos que un correo no lleva. */
export function limpiarEmail(valor: string): string {
    return valor.replace(/[^A-Za-z0-9._+@-]/g, '');
}

type Errores = Partial<Record<keyof DatosPropietarioNuevo, string>>;

/** Errores por campo; vacío si todo está bien. */
export function validarPropietarioNuevo(d: DatosPropietarioNuevo): Errores {
    const errores: Errores = {};
    const nombres = d.nombres.trim();
    const etiqueta = d.es_empresa ? 'La razón social' : 'Los nombres';

    if (nombres === '') {
        errores.nombres = d.es_empresa
            ? 'Ingresa la razón social.'
            : 'Ingresa los nombres.';
    } else if (nombres.length > LARGO_MAXIMO) {
        errores.nombres = `${etiqueta} no ${d.es_empresa ? 'puede' : 'pueden'} superar los 50 caracteres.`;
    } else if (!(d.es_empresa ? RAZON_SOCIAL : NOMBRE).test(nombres)) {
        errores.nombres = d.es_empresa
            ? "La razón social solo puede tener letras, números, espacios y . , ' -"
            : 'Los nombres solo pueden tener letras, espacios, apóstrofo y guion.';
    }

    if (!d.es_empresa) {
        const apellidos = d.apellidos.trim();

        if (apellidos === '') {
            errores.apellidos = 'Ingresa los apellidos.';
        } else if (apellidos.length > LARGO_MAXIMO) {
            errores.apellidos =
                'Los apellidos no pueden superar los 50 caracteres.';
        } else if (!NOMBRE.test(apellidos)) {
            errores.apellidos =
                'Los apellidos solo pueden tener letras, espacios, apóstrofo y guion.';
        }
    }

    if (d.telefono === '') {
        errores.telefono = 'Ingresa un teléfono de contacto.';
    } else if (!TELEFONO.test(d.telefono)) {
        errores.telefono =
            'El teléfono debe tener solo números, entre 8 y 15 dígitos con el código de país (ej. +56912345678).';
    }

    const email = d.email.trim();

    if (email.length > LARGO_MAXIMO) {
        errores.email = 'El correo no puede superar los 50 caracteres.';
    } else if (email !== '' && !EMAIL.test(email)) {
        errores.email = 'Ingresa un correo válido (ej. nombre@correo.cl).';
    }

    return errores;
}
