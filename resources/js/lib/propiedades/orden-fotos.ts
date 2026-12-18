/**
 * Al editar, las fotos del formulario mezclan guardadas y nuevas. Para enviarlas se separan:
 * `imagenes` lleva solo los archivos nuevos y `orden_fotos` dice el orden final de todas
 * ("g:<id>" = guardada que se conserva, "n:<i>" = imagen nueva i). La primera es la portada.
 *
 * Par en el backend: UpdatePropiedadRequest (valida orden_fotos) y PropiedadEdicionService::ordenarFotos.
 */
import type { Foto } from './tipos';

export function separarFotos(fotos: Foto[]): {
    imagenes: File[];
    orden_fotos: string[];
} {
    const imagenes: File[] = [];
    const orden_fotos = fotos.map((foto) => {
        if (foto instanceof File) {
            imagenes.push(foto);

            return `n:${imagenes.length - 1}`;
        }

        return `g:${foto.id}`;
    });

    return { imagenes, orden_fotos };
}
