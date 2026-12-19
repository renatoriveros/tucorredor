/**
 * Formulario de inmueble en 3 pasos (lib/propiedades/pasos.ts), el mismo para crear y para editar:
 *
 *   1. La propiedad: "Lo esencial" (lo mínimo para crearla) y tarjetas plegables con lo demás
 *      (aviso, más datos, dirección, mandato y características), que se completan después.
 *   2. Fotos.
 *   3. Antecedentes legales: inscripción y avalúo, seguros y servicios básicos (opcional).
 *
 * Los pasos solo cambian qué se ve: todo se guarda junto al final, en una transacción. Las secciones
 * de los otros pasos quedan ocultas (no se desmontan) para no perder lo escrito.
 * Páginas: pages/corredor/propiedades/create.tsx y edit.tsx. Lógica: hooks/propiedades/use-formulario-propiedad.ts.
 */
import { Head, usePage } from '@inertiajs/react';
import { ArrowLeft, ArrowRight } from 'lucide-react';
import type { ReactNode } from 'react';
import Heading from '@/components/heading';
import SeccionInscripcion from './legal/seccion-inscripcion';
import SeccionSeguros from './legal/seccion-seguros';
import SeccionServicios from './legal/seccion-servicios';
import PasosPropiedad from './pasos-propiedad';
import SeccionCaracteristicas from './seccion-caracteristicas';
import SeccionDatosPropiedad from './seccion-datos-propiedad';
import SeccionDireccion from './seccion-direccion';
import SeccionEsencial from './seccion-esencial';
import SeccionImagenes from './seccion-imagenes';
import SeccionMandato from './seccion-mandato';
import SeccionPublicacion from './seccion-publicacion';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useFormularioPropiedad } from '@/hooks/propiedades/use-formulario-propiedad';
import type { EdicionPropiedad } from '@/hooks/propiedades/use-formulario-propiedad';
import { PASOS } from '@/lib/propiedades';
import type { NumeroPaso, OpcionesPropiedad } from '@/lib/propiedades';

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

type Props = OpcionesPropiedad & {
    titulo: string;
    descripcion: string;
    /** Texto del botón final: "Crear inmueble" o "Guardar cambios". */
    textoGuardar: string;
    /** Solo al editar: datos de la propiedad y su dueño. */
    edicion?: EdicionPropiedad;
};

export default function FormularioInmueble({
    tiposPropiedad,
    regiones,
    comunas,
    caracteristicas,
    limitesImagenes,
    titulo,
    descripcion,
    textoGuardar,
    edicion,
}: Props) {
    const { currentTeam } = usePage().props;
    const team = currentTeam?.slug ?? '';

    const formulario = useFormularioPropiedad({
        team,
        caracteristicas,
        limitesImagenes,
        edicion,
    });
    const { paso, processing, progreso, hayErrores, errorGeneral } = formulario;
    const ultimo = paso === PASOS.length;

    return (
        <>
            <Head title={titulo} />

            <div className="mx-auto w-full max-w-5xl space-y-6 p-4 md:p-6">
                <Heading title={titulo} description={descripcion} />

                <PasosPropiedad
                    actual={paso}
                    onIrA={formulario.irAPaso}
                    libre={edicion !== undefined}
                />

                <form
                    onSubmit={formulario.enviar}
                    noValidate
                    className="space-y-6"
                >
                    <Paso numero={1} actual={paso}>
                        <SeccionEsencial
                            formulario={formulario}
                            team={team}
                            tiposPropiedad={tiposPropiedad}
                            regiones={regiones}
                            comunas={comunas}
                        />
                        <SeccionPublicacion
                            formulario={formulario}
                            aviso={edicion?.aviso}
                        />
                        <SeccionDatosPropiedad formulario={formulario} />
                        <SeccionDireccion formulario={formulario} />
                        <SeccionMandato formulario={formulario} />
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

                    {/* Navegación: Anterior a la izquierda; Siguiente o Guardar a la derecha. */}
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
                                      ? textoGuardar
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
