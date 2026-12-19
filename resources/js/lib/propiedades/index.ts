/**
 * Punto de entrada de la lógica del formulario "Crear propiedad".
 * Importa desde '@/lib/propiedades' en vez de desde cada archivo.
 */
import { CAMPOS_TEXTO, validarCampo } from './reglas';
import type {
    Caracteristica,
    ErroresPropiedad,
    LimitesImagenes,
    PropiedadForm,
} from './tipos';
import { validarLegal } from './reglas-legal';
import { validarCaracteristica } from './validar-caracteristica';
import { validarImagenes } from './validar-imagenes';

/** Mismo texto que ReglasPublicacion::FOTO_PARA_REVISION. */
const FOTO_PARA_REVISION =
    'Para enviar el aviso a revisión sube al menos una foto.';

export * from './tipos';
export {
    ANIO_MINIMO,
    anioMaximo,
    ESTADOS_CONSERVACION,
    LIMITES,
    OCUPACIONES,
    validarCampo,
} from './reglas';
export { validarCaracteristica } from './validar-caracteristica';
export { LIMITES_PUBLICACION } from './reglas-publicacion';
export { FILTROS, filtrarMonto, montoChileno } from './filtros';
export {
    ESTADOS_DEUDA,
    MAX_SEGUROS,
    MAX_SERVICIOS,
    SEGURO_VACIO,
    SERVICIO_VACIO,
    TIPOS_SEGURO,
    TIPOS_SERVICIO,
    validarLegal,
} from './reglas-legal';
export { enfocarPrimerError } from './enfocar-error';
export { PASOS, pasoDe } from './pasos';
export type { NumeroPaso } from './pasos';
export {
    ESTADOS_PUBLICACION,
    TIPOS_OPERACION,
    precioLegible,
    textoDe,
} from './textos';
export {
    formatearMb,
    pesoNuevas,
    TIPOS_IMAGEN,
    validarImagenes,
} from './validar-imagenes';
export { separarFotos } from './orden-fotos';
export { mensajeErrorHttp, MENSAJE_SIN_CONEXION } from './errores-servidor';

/** Valida todo el formulario y devuelve solo las claves con error. */
export function validarPropiedad(
    datos: PropiedadForm,
    caracteristicas: Caracteristica[],
    limites: LimitesImagenes,
): ErroresPropiedad {
    const errores: ErroresPropiedad = {};

    for (const campo of CAMPOS_TEXTO) {
        const error = validarCampo(campo, datos);

        if (error) {
            errores[campo] = error;
        }
    }

    for (const c of caracteristicas) {
        const error = validarCaracteristica(
            c,
            datos.caracteristicas[c.id] ?? '',
        );

        if (error) {
            errores[`caracteristicas.${c.id}`] = error;
        }
    }

    // Igual que StorePropiedadRequest / UpdatePropiedadRequest: un aviso a revisión necesita fotos.
    if (datos.enviar_revision === '1' && datos.imagenes.length === 0) {
        errores.imagenes = FOTO_PARA_REVISION;
    }

    return {
        ...errores,
        ...validarImagenes(datos.imagenes, limites),
        ...validarLegal(datos.seguros, datos.servicios),
    };
}
export {
    MAX_MOTIVO_BAJA,
    MOTIVOS_BAJA,
    validarMotivoBaja,
} from './reglas-baja';
