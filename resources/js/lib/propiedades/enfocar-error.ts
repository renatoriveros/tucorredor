/**
 * Lleva la pantalla y el foco al primer campo con error de "Crear inmueble", en el orden en que
 * aparecen. Lo usa hooks/propiedades/use-formulario-propiedad.ts al validar y al recibir errores.
 */

/** id del elemento del DOM para una clave de error ("caracteristicas.1" → "caracteristica-1"). */
const idDeError = (clave: string): string => {
    if (clave.startsWith('caracteristicas.')) {
        return `caracteristica-${clave.split('.')[1]}`;
    }

    // El propietario no es un input: se busca por RUT (buscador-propietario.tsx).
    if (clave === 'id_propietario') {
        return 'rut_propietario';
    }

    return clave.startsWith('imagenes') ? 'seccion-imagenes' : clave;
};

/** Lleva la pantalla y el foco al primer campo con error, en el orden en que aparecen. */
export function enfocarPrimerError(claves: string[]) {
    const [primero] = claves
        .map((clave) => document.getElementById(idDeError(clave)))
        .filter((el): el is HTMLElement => el !== null)
        .sort((a, b) =>
            a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING
                ? -1
                : 1,
        );

    primero?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    primero?.focus({ preventScroll: true });
}
