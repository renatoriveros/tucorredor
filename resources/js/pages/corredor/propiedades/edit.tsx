/**
 * Página "Editar inmueble" del corredor (Controllers/Corredor/PropiedadController@edit y @update,
 * rutas en routes/corredor.php). Es el mismo formulario de 3 pasos que "Crear inmueble"
 * (components/propiedades/formulario-inmueble.tsx), lleno con los datos que arma
 * PropiedadEdicionService::datosEdicion. Se puede saltar a cualquier paso: ya están completos.
 */
import FormularioInmueble from '@/components/propiedades/formulario-inmueble';
import type { EstadoAviso } from '@/hooks/propiedades/use-formulario-propiedad';
import type { PerfilDueno } from '@/lib/personas/documento';
import { FORMULARIO_VACIO } from '@/lib/propiedades';
import type {
    FotoGuardada,
    OpcionesPropiedad,
    PropiedadForm,
} from '@/lib/propiedades';
import { edit, index } from '@/routes/corredor/propiedades';

type Props = OpcionesPropiedad & {
    idPropiedad: number;
    propiedad: Omit<PropiedadForm, 'imagenes'>;
    propietario: PerfilDueno | null;
    fotos: FotoGuardada[];
    aviso: EstadoAviso;
};

export default function EditarPropiedad({
    idPropiedad,
    propiedad,
    propietario,
    fotos,
    aviso,
    ...opciones
}: Props) {
    return (
        <FormularioInmueble
            {...opciones}
            titulo="Editar inmueble"
            descripcion="Cambia lo que necesites en cualquiera de los 3 pasos. Nada se guarda hasta que presiones «Guardar cambios»."
            textoGuardar="Guardar cambios"
            edicion={{
                idPropiedad,
                // Lo que falte (por ejemplo, de una propiedad antigua) queda con el valor vacío.
                datos: { ...FORMULARIO_VACIO, ...propiedad, imagenes: fotos },
                propietario,
                aviso,
            }}
        />
    );
}

EditarPropiedad.layout = (props: {
    currentTeam?: { slug: string } | null;
    idPropiedad: number;
}) => {
    const team = props.currentTeam?.slug;

    return {
        breadcrumbs: [
            { title: 'Propiedades', href: team ? index(team) : '#' },
            {
                title: 'Editar inmueble',
                href: team
                    ? edit({ current_team: team, propiedad: props.idPropiedad })
                    : '#',
            },
        ],
    };
};
