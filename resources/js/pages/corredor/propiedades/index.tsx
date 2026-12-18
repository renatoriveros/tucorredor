/**
 * Página "Ver inmuebles" del corredor (Controllers/Corredor/PropiedadController@index): sus propiedades
 * en tarjetas, con filtros y paginación de 12 en 12. Datos: PropiedadListadoService.
 */
import { Head, Link, usePage } from '@inertiajs/react';
import { Building2, PlusCircle } from 'lucide-react';
import Heading from '@/components/heading';
import Paginacion, { type Paginado } from '@/components/paginacion';
import FiltrosPropiedades, {
    type Filtros,
} from '@/components/propiedades/listado/filtros-propiedades';
import TarjetaPropiedad, {
    type FilaPropiedad,
} from '@/components/propiedades/listado/tarjeta-propiedad';
import { Button } from '@/components/ui/button';
import { create, edit, index } from '@/routes/corredor/propiedades';

type Props = {
    propiedades: Paginado<FilaPropiedad>;
    filtros: Filtros;
    opciones: { tipos: { id: number; nombre: string }[] };
};

export default function VerPropiedades({
    propiedades,
    filtros,
    opciones,
}: Props) {
    const team = usePage().props.currentTeam?.slug ?? '';
    const filtrando = Object.values(filtros).some((v) => v !== '');

    return (
        <>
            <Head title="Ver inmuebles" />

            <div className="mx-auto w-full max-w-6xl space-y-6 p-4 md:p-6">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                    <Heading
                        title="Mis inmuebles"
                        description="Las propiedades que captaste o en las que tienes un mandato."
                    />
                    <Button asChild className="font-bold">
                        <Link href={create(team)}>
                            <PlusCircle className="size-4" />
                            Crear inmueble
                        </Link>
                    </Button>
                </div>

                <FiltrosPropiedades
                    url={index(team).url}
                    filtros={filtros}
                    tipos={opciones.tipos}
                />

                {propiedades.data.length === 0 ? (
                    <div className="flex flex-col items-center gap-3 rounded-xl border border-dashed p-12 text-center">
                        <Building2 className="size-10 text-muted-foreground" />
                        <p className="font-medium">
                            {filtrando
                                ? 'Ninguna propiedad coincide con los filtros.'
                                : 'Todavía no tienes propiedades.'}
                        </p>
                        <p className="text-sm text-muted-foreground">
                            {filtrando
                                ? 'Prueba con otra búsqueda o limpia los filtros.'
                                : 'Capta la primera con "Crear inmueble".'}
                        </p>
                    </div>
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {propiedades.data.map((p) => (
                            <TarjetaPropiedad
                                key={p.id}
                                p={p}
                                editar={
                                    edit({
                                        current_team: team,
                                        propiedad: p.id,
                                    }).url
                                }
                            />
                        ))}
                    </div>
                )}

                <Paginacion pagina={propiedades} nombre="propiedades" />
            </div>
        </>
    );
}

VerPropiedades.layout = (props: { currentTeam?: { slug: string } | null }) => {
    const url = props.currentTeam ? index(props.currentTeam.slug) : '#';

    return {
        breadcrumbs: [
            { title: 'Propiedades', href: url },
            { title: 'Ver inmuebles', href: url },
        ],
    };
};
