/**
 * Los 3 pasos de "Crear inmueble". Se completan en orden y se guarda todo junto al final,
 * en una sola transacción (PropiedadService::crear): si se sale a mitad, no queda nada a medias.
 *
 * Cada error se asigna a su paso por su clave, para saber adónde volver si el servidor
 * rechaza algo de un paso anterior.
 */
export const PASOS = [
    {
        numero: 1,
        titulo: 'La propiedad',
        descripcion: 'Datos, precio, mandato, dirección y características',
    },
    {
        numero: 2,
        titulo: 'Fotos',
        descripcion: 'Hasta 10 imágenes; la primera es la portada',
    },
    {
        numero: 3,
        titulo: 'Antecedentes legales',
        descripcion: 'Conservador, avalúo, seguros y servicios (opcional)',
    },
] as const;

export type NumeroPaso = (typeof PASOS)[number]['numero'];

const DEL_PASO_3 = [
    'conservador',
    'inscripcion_fojas',
    'inscripcion_numero',
    'inscripcion_anio',
    'avaluo_fiscal',
];

/** A qué paso pertenece una clave de error ("imagenes.0" → 2, "seguros.1.moneda" → 3, "calle" → 1). */
export function pasoDe(clave: string): NumeroPaso {
    if (clave.startsWith('imagenes')) {
        return 2;
    }

    if (
        clave.startsWith('seguros') ||
        clave.startsWith('servicios') ||
        DEL_PASO_3.includes(clave)
    ) {
        return 3;
    }

    return 1;
}
