/**
 * Sección "Imágenes": tabla propiedad_multimedia. La primera foto es la portada.
 */
import type { FormularioPropiedad } from '@/hooks/propiedades/use-formulario-propiedad';
import type { LimitesImagenes } from '@/lib/propiedades';
import { Seccion } from './campos';
import SelectorImagenes from './selector-imagenes';

type Props = {
    formulario: FormularioPropiedad;
    limites: LimitesImagenes;
};

export default function SeccionImagenes({ formulario, limites }: Props) {
    return (
        <Seccion
            id="seccion-imagenes"
            titulo="Imágenes"
            descripcion={`Sube hasta ${limites.maxImagenes} fotos. La primera es la portada; puedes cambiarla con la estrella.`}
        >
            <SelectorImagenes
                imagenes={formulario.data.imagenes}
                onChange={formulario.cambiarImagenes}
                limites={limites}
                errores={formulario.errors}
            />
        </Seccion>
    );
}
