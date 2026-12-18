/**
 * Página "Crear inmueble" del corredor (Controllers/Corredor/PropiedadController@create y @store,
 * rutas en routes/corredor.php). El formulario de 3 pasos está en components/propiedades/formulario-inmueble.tsx.
 */
import FormularioInmueble from '@/components/propiedades/formulario-inmueble';
import type { OpcionesPropiedad } from '@/lib/propiedades';
import { create, index } from '@/routes/corredor/propiedades';

export default function CrearPropiedad(opciones: OpcionesPropiedad) {
    return (
        <FormularioInmueble
            {...opciones}
            titulo="Crear inmueble"
            descripcion="Completa los 3 pasos. Nada se guarda hasta que presiones «Crear inmueble» en el último."
            textoGuardar="Crear inmueble"
        />
    );
}

CrearPropiedad.layout = (props: { currentTeam?: { slug: string } | null }) => {
    const url = props.currentTeam ? create(props.currentTeam.slug) : '#';
    const lista = props.currentTeam ? index(props.currentTeam.slug) : '#';

    return {
        breadcrumbs: [
            { title: 'Propiedades', href: lista },
            { title: 'Crear inmueble', href: url },
        ],
    };
};
