/**
 * "Contactar al corredor" de la ficha pública: mismas reglas y mensajes que
 * app/Http/Requests/StoreConsultaAvisoRequest.php. Los limpiadores de nombre, teléfono y correo
 * se reciclan de lib/personas (los mismos del registro de propietarios).
 */
export const MAX_NOMBRE = 60;
export const MAX_CORREO = 80;
export const MIN_MENSAJE = 10;
export const MAX_MENSAJE = 1000;

const NOMBRE = /^[\p{L}\s'-]+$/u;
const TELEFONO = /^\+[0-9]{8,15}$/;
const CORREO =
    /^[A-Za-z0-9._+-]+@[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}$/;

export type DatosConsulta = {
    nombre: string;
    correo: string;
    telefono: string;
    mensaje: string;
    acepta: boolean;
};

/** El mensaje parte escrito, como en otros portales: la visita solo lo ajusta. */
export const consultaInicial = (titulo: string): DatosConsulta => ({
    nombre: '',
    correo: '',
    telefono: '',
    mensaje: `Hola, me interesa la propiedad «${titulo}». ¿Me pueden contactar para más información?`,
    acepta: false,
});

export function validarConsulta(
    d: DatosConsulta,
): Partial<Record<keyof DatosConsulta, string>> {
    const errores: Partial<Record<keyof DatosConsulta, string>> = {};
    const nombre = d.nombre.trim();
    const correo = d.correo.trim();
    const mensaje = d.mensaje.trim();

    if (nombre === '') {
        errores.nombre = 'Ingresa tu nombre.';
    } else if (nombre.length > MAX_NOMBRE) {
        errores.nombre = `El nombre no puede superar los ${MAX_NOMBRE} caracteres.`;
    } else if (!NOMBRE.test(nombre)) {
        errores.nombre =
            'El nombre solo puede tener letras, espacios, apóstrofo y guion.';
    }

    if (correo === '') {
        errores.correo = 'Ingresa tu correo para que el corredor te responda.';
    } else if (correo.length > MAX_CORREO) {
        errores.correo = `El correo no puede superar los ${MAX_CORREO} caracteres.`;
    } else if (!CORREO.test(correo)) {
        errores.correo = 'Ingresa un correo válido (ej. nombre@correo.cl).';
    }

    if (d.telefono !== '' && !TELEFONO.test(d.telefono)) {
        errores.telefono =
            'El teléfono debe tener solo números, entre 8 y 15 dígitos con el código de país (ej. +56912345678).';
    }

    if (mensaje === '') {
        errores.mensaje = 'Escribe tu mensaje.';
    } else if (mensaje.length < MIN_MENSAJE) {
        errores.mensaje = `El mensaje debe tener al menos ${MIN_MENSAJE} caracteres.`;
    } else if (mensaje.length > MAX_MENSAJE) {
        errores.mensaje = `El mensaje no puede superar los ${MAX_MENSAJE} caracteres.`;
    } else if (/[<>{}]/.test(mensaje)) {
        errores.mensaje = 'El mensaje no puede tener < > { }';
    }

    if (!d.acepta) {
        errores.acepta =
            'Para enviar la consulta acepta compartir tus datos con el corredor.';
    }

    return errores;
}
