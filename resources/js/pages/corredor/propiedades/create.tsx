/**
 * Página "Crear propiedad" del corredor (Controllers/Corredor/PropiedadController@create,
 * rutas en routes/corredor.php). Solo arma las secciones: cada una vive en components/propiedades/
 * (compartidas entre roles) y la lógica del formulario en hooks/propiedades/use-formulario-propiedad.ts.
 */
import { Head, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import SeccionCaracteristicas from '@/components/propiedades/seccion-caracteristicas';
import SeccionDatosPropiedad from '@/components/propiedades/seccion-datos-propiedad';
import SeccionDireccion from '@/components/propiedades/seccion-direccion';
import SeccionMandato from '@/components/propiedades/seccion-mandato';
import SeccionPublicacion from '@/components/propiedades/seccion-publicacion';
import SeccionImagenes from '@/components/propiedades/seccion-imagenes';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useFormularioPropiedad } from '@/hooks/propiedades/use-formulario-propiedad';
import type { OpcionesPropiedad } from '@/lib/propiedades';
import { create } from '@/routes/corredor/propiedades';

export default function CrearPropiedad({
    tiposPropiedad,
    regiones,
    comunas,
    caracteristicas,
    limitesImagenes,
}: OpcionesPropiedad) {
    const { currentTeam } = usePage().props;

    const formulario = useFormularioPropiedad({
        team: currentTeam?.slug ?? '',
        caracteristicas,
        limitesImagenes,
    });
    const { processing, progreso, hayErrores, errorGeneral } = formulario;

    return (
        <>
            <Head title="Crear propiedad" />

            <div className="mx-auto w-full max-w-5xl p-4 md:p-6">
                <Heading
                    title="Crear propiedad"
                    description="Registra un nuevo inmueble con su precio, dirección, características y fotos."
                />

                <form
                    onSubmit={formulario.enviar}
                    noValidate
                    className="space-y-6"
                >
                    <SeccionDatosPropiedad
                        formulario={formulario}
                        team={currentTeam?.slug ?? ''}
                        tiposPropiedad={tiposPropiedad}
                    />
                    <SeccionPublicacion formulario={formulario} />
                    <SeccionMandato formulario={formulario} />
                    <SeccionDireccion
                        formulario={formulario}
                        regiones={regiones}
                        comunas={comunas}
                    />
                    <SeccionCaracteristicas
                        formulario={formulario}
                        caracteristicas={caracteristicas}
                    />
                    <SeccionImagenes
                        formulario={formulario}
                        limites={limitesImagenes}
                    />

                    {errorGeneral && (
                        <div
                            role="alert"
                            className="rounded-lg border border-destructive/40 bg-destructive/5 p-4 text-sm text-destructive"
                        >
                            {errorGeneral}
                        </div>
                    )}

                    <div className="flex items-center justify-end gap-4">
                        {hayErrores && !errorGeneral && (
                            <p
                                className="text-sm text-destructive"
                                role="alert"
                            >
                                Revisa los campos marcados en rojo.
                            </p>
                        )}
                        <Button
                            type="submit"
                            disabled={processing}
                            className="font-bold"
                        >
                            {processing && <Spinner />}
                            {processing && progreso !== null
                                ? `Subiendo… ${progreso}%`
                                : 'Crear propiedad'}
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}

CrearPropiedad.layout = (props: { currentTeam?: { slug: string } | null }) => {
    const url = props.currentTeam ? create(props.currentTeam.slug) : '#';

    return {
        breadcrumbs: [
            { title: 'Propiedades', href: url },
            { title: 'Crear propiedad', href: url },
        ],
    };
};
