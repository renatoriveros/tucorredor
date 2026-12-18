/**
 * Página "Crear inmueble" del corredor (Controllers/Corredor/PropiedadController@create,
 * rutas en routes/corredor.php), en 3 pasos (lib/propiedades/pasos.ts):
 *
 *   1. La propiedad: datos, operación y precio, mandato, dirección y características.
 *   2. Fotos.
 *   3. Antecedentes legales: inscripción y avalúo, seguros y servicios básicos (opcional).
 *
 * Los pasos solo cambian qué se ve: todo se guarda junto al final, en una transacción. Las secciones
 * de los otros pasos quedan ocultas (no se desmontan) para no perder lo escrito.
 * Cada sección vive en components/propiedades/; la lógica, en hooks/propiedades/use-formulario-propiedad.ts.
 */
import { Head, usePage } from '@inertiajs/react';
import { ArrowLeft, ArrowRight } from 'lucide-react';
import type { ReactNode } from 'react';
import Heading from '@/components/heading';
import SeccionInscripcion from '@/components/propiedades/legal/seccion-inscripcion';
import SeccionSeguros from '@/components/propiedades/legal/seccion-seguros';
import SeccionServicios from '@/components/propiedades/legal/seccion-servicios';
import PasosPropiedad from '@/components/propiedades/pasos-propiedad';
import SeccionCaracteristicas from '@/components/propiedades/seccion-caracteristicas';
import SeccionDatosPropiedad from '@/components/propiedades/seccion-datos-propiedad';
import SeccionDireccion from '@/components/propiedades/seccion-direccion';
import SeccionImagenes from '@/components/propiedades/seccion-imagenes';
import SeccionMandato from '@/components/propiedades/seccion-mandato';
import SeccionPublicacion from '@/components/propiedades/seccion-publicacion';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useFormularioPropiedad } from '@/hooks/propiedades/use-formulario-propiedad';
import { PASOS } from '@/lib/propiedades';
import type { NumeroPaso, OpcionesPropiedad } from '@/lib/propiedades';
import { create, index } from '@/routes/corredor/propiedades';

/** Las secciones de un paso; las de los otros pasos siguen montadas pero ocultas. */
function Paso({
    numero,
    actual,
    children,
}: {
    numero: NumeroPaso;
    actual: NumeroPaso;
    children: ReactNode;
}) {
    return (
        <div hidden={numero !== actual} className="space-y-6">
            {children}
        </div>
    );
}

export default function CrearPropiedad({
    tiposPropiedad,
    regiones,
    comunas,
    caracteristicas,
    limitesImagenes,
}: OpcionesPropiedad) {
    const { currentTeam } = usePage().props;
    const team = currentTeam?.slug ?? '';

    const formulario = useFormularioPropiedad({
        team,
        caracteristicas,
        limitesImagenes,
    });
    const { paso, processing, progreso, hayErrores, errorGeneral } = formulario;
    const ultimo = paso === PASOS.length;

    return (
        <>
            <Head title="Crear inmueble" />

            <div className="mx-auto w-full max-w-5xl space-y-6 p-4 md:p-6">
                <Heading
                    title="Crear inmueble"
                    description="Completa los 3 pasos. Nada se guarda hasta que presiones «Crear inmueble» en el último."
                />

                <PasosPropiedad actual={paso} onIrA={formulario.irAPaso} />

                <form
                    onSubmit={formulario.enviar}
                    noValidate
                    className="space-y-6"
                >
                    <Paso numero={1} actual={paso}>
                        <SeccionDatosPropiedad
                            formulario={formulario}
                            team={team}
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
                    </Paso>

                    <Paso numero={2} actual={paso}>
                        <SeccionImagenes
                            formulario={formulario}
                            limites={limitesImagenes}
                        />
                    </Paso>

                    <Paso numero={3} actual={paso}>
                        <SeccionInscripcion formulario={formulario} />
                        <SeccionSeguros formulario={formulario} />
                        <SeccionServicios formulario={formulario} />
                    </Paso>

                    {errorGeneral && (
                        <div
                            role="alert"
                            className="rounded-lg border border-destructive/40 bg-destructive/5 p-4 text-sm text-destructive"
                        >
                            {errorGeneral}
                        </div>
                    )}

                    {/* Navegación: Anterior a la izquierda; Siguiente o Crear a la derecha. */}
                    <div className="sticky bottom-0 -mx-4 flex items-center justify-between gap-4 border-t bg-background/95 px-4 py-4 backdrop-blur md:mx-0 md:rounded-xl md:border md:px-6">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={formulario.anterior}
                            disabled={paso === 1 || processing}
                        >
                            <ArrowLeft className="size-4" />
                            Anterior
                        </Button>

                        <div className="flex items-center gap-4">
                            {hayErrores && !errorGeneral && (
                                <p
                                    className="hidden text-sm text-destructive sm:block"
                                    role="alert"
                                >
                                    Revisa los campos marcados en rojo.
                                </p>
                            )}
                            <span className="text-sm text-muted-foreground">
                                Paso {paso} de {PASOS.length}
                            </span>
                            <Button
                                type="submit"
                                disabled={processing}
                                className="font-bold"
                            >
                                {processing && <Spinner />}
                                {processing && progreso !== null
                                    ? `Subiendo… ${progreso}%`
                                    : ultimo
                                      ? 'Crear inmueble'
                                      : 'Siguiente'}
                                {!ultimo && <ArrowRight className="size-4" />}
                            </Button>
                        </div>
                    </div>
                </form>
            </div>
        </>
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
