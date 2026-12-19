/**
 * Página "Ver inmuebles" del corredor (Controllers/Corredor/PropiedadController@index): sus propiedades
 * en tarjetas, con filtros y paginación de 12 en 12. Datos: PropiedadListadoService.
 * Pestañas Activas / Dadas de baja; "Dar de baja" abre DialogoBaja y "Reactivar" envía PATCH
 * (PropiedadController@destroy y @reactivar, PropiedadBajaService), y enviar el aviso a revisión
 * (PropiedadController@enviarRevision).
 */
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Building2, PlusCircle } from 'lucide-react';
import Heading from '@/components/heading';
import Paginacion, { type Paginado } from '@/components/paginacion';
import DialogoBaja from '@/components/propiedades/listado/dialogo-baja';
import FiltrosPropiedades, {
    type Filtros,
} from '@/components/propiedades/listado/filtros-propiedades';
import TarjetaPropiedad, {
    type FilaPropiedad,
} from '@/components/propiedades/listado/tarjeta-propiedad';
import { Button } from '@/components/ui/button';
import {
    create,
    edit,
    enviarRevision,
    index,
    reactivar,
} from '@/routes/corredor/propiedades';

type Props = {
    propiedades: Paginado<FilaPropiedad>;
    filtros: Filtros;
    opciones: { tipos: { id: number; nombre: string }[] };
    totales: { activas: number; bajas: number };
};

export default function VerPropiedades({
    propiedades,
    filtros,
    opciones,
    totales,
}: Props) {
    const team = usePage().props.currentTeam?.slug ?? '';
    const { vista, ...resto } = filtros;
    const filtrando = Object.values(resto).some((v) => v !== '');
    const enBajas = vista === 'bajas';
    // Propiedad que se está por dar de baja (abre el diálogo).
    const [aDarDeBaja, setADarDeBaja] = useState<{
        id: number;
        nombre: string;
    } | null>(null);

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
                    totales={totales}
                />

                {propiedades.data.length === 0 ? (
                    <div className="flex flex-col items-center gap-3 rounded-xl border border-dashed p-12 text-center">
                        <Building2 className="size-10 text-muted-foreground" />
                        <p className="font-medium">
                            {filtrando
                                ? 'Ninguna propiedad coincide con los filtros.'
                                : enBajas
                                  ? 'No tienes propiedades dadas de baja.'
                                  : 'Todavía no tienes propiedades.'}
                        </p>
                        <p className="text-sm text-muted-foreground">
                            {filtrando
                                ? 'Prueba con otra búsqueda o limpia los filtros.'
                                : enBajas
                                  ? 'Las que des de baja aparecerán aquí y podrás reactivarlas.'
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
                                onDarDeBaja={() =>
                                    setADarDeBaja({
                                        id: p.id,
                                        nombre:
                                            p.titulo ??
                                            `${p.tipo} en ${p.comuna}`,
                                    })
                                }
                                onEnviarRevision={() =>
                                    router.post(
                                        enviarRevision.url({
                                            current_team: team,
                                            propiedad: p.id,
                                        }),
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                                onReactivar={() =>
                                    router.patch(
                                        reactivar.url({
                                            current_team: team,
                                            propiedad: p.id,
                                        }),
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            />
                        ))}
                    </div>
                )}

                <Paginacion pagina={propiedades} nombre="propiedades" />
            </div>

            <DialogoBaja
                team={team}
                propiedad={aDarDeBaja}
                onCerrar={() => setADarDeBaja(null)}
            />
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
