/**
 * Ficha pública de un aviso, /propiedades/{slug} (VitrinaController@show): galería, precio, datos,
 * características, descripción y "Contactar al corredor". Si el aviso ya no está publicado llega
 * aviso = null y se muestra "ya no está disponible". Datos: VitrinaService::ficha.
 */
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, CalendarDays, MapPin, Ruler, SearchX } from 'lucide-react';
import { Button } from '@/components/ui/button';
import BarraVitrina from '@/components/vitrina/barra-vitrina';
import CaracteristicasAviso from '@/components/vitrina/caracteristicas-aviso';
import type { Caracteristica } from '@/components/vitrina/caracteristicas-aviso';
import FormularioConsulta from '@/components/vitrina/formulario-consulta';
import GaleriaFotos from '@/components/vitrina/galeria-fotos';
import { precioLegible, textoDe, TIPOS_OPERACION } from '@/lib/propiedades';
import { home } from '@/routes';

export type FichaAviso = {
    slug: string;
    titulo: string;
    descripcion: string;
    operacion: string;
    precio: string;
    moneda: string;
    gastos_comunes: string;
    tipo: string;
    superficie_total_m2: string;
    superficie_util_m2: string | null;
    calle: string | null;
    comuna: string;
    region: string;
    publicado: string | null;
    fotos: string[];
    caracteristicas: Caracteristica[];
};

const m2 = (valor: string) => Number(valor).toLocaleString('es-CL');

export default function FichaPropiedad({
    aviso,
}: {
    aviso: FichaAviso | null;
}) {
    if (!aviso) {
        return (
            <>
                <Head title="Aviso no disponible" />
                <BarraVitrina />
                <main className="mx-auto flex max-w-xl flex-col items-center gap-3 px-4 py-20 text-center">
                    <SearchX className="size-12 text-muted-foreground" />
                    <h1 className="text-xl font-bold">
                        Este aviso ya no está disponible
                    </h1>
                    <p className="text-muted-foreground">
                        Puede que la propiedad ya se haya arrendado o vendido.
                    </p>
                    <Button asChild>
                        <Link href={home()}>Ver otras propiedades</Link>
                    </Button>
                </main>
            </>
        );
    }

    const gastos = Number(aviso.gastos_comunes);

    return (
        <>
            <Head title={aviso.titulo} />
            <BarraVitrina />

            <main className="mx-auto max-w-6xl space-y-4 px-4 py-6">
                <Button asChild variant="ghost" size="sm">
                    <Link href={home()}>
                        <ArrowLeft className="size-4" />
                        Volver a las propiedades
                    </Link>
                </Button>

                <div className="grid gap-8 lg:grid-cols-[1fr_360px]">
                    <article className="space-y-6">
                        <GaleriaFotos
                            fotos={aviso.fotos}
                            titulo={aviso.titulo}
                        />

                        <div className="space-y-2">
                            <p className="text-sm font-medium text-muted-foreground uppercase">
                                {aviso.tipo} ·{' '}
                                {textoDe(TIPOS_OPERACION, aviso.operacion)}
                            </p>
                            <h1 className="text-2xl font-bold md:text-3xl">
                                {aviso.titulo}
                            </h1>
                            <p className="text-3xl font-bold text-brand-amber">
                                {precioLegible(aviso.precio, aviso.moneda)}
                                {aviso.operacion !== 'venta' && (
                                    <span className="text-base font-normal text-muted-foreground">
                                        {' '}
                                        / mes
                                    </span>
                                )}
                            </p>
                            {gastos > 0 && (
                                <p className="text-sm text-muted-foreground">
                                    Gastos comunes aprox. $
                                    {gastos.toLocaleString('es-CL')}
                                </p>
                            )}
                            <ul className="flex flex-wrap gap-x-6 gap-y-1 pt-1 text-sm text-muted-foreground">
                                <li className="flex items-center gap-1.5">
                                    <MapPin className="size-4" />
                                    {aviso.calle ? `${aviso.calle}, ` : ''}
                                    {aviso.comuna}, {aviso.region}
                                </li>
                                <li className="flex items-center gap-1.5">
                                    <Ruler className="size-4" />
                                    {m2(aviso.superficie_total_m2)} m² totales
                                    {aviso.superficie_util_m2 &&
                                        ` · ${m2(aviso.superficie_util_m2)} m² útiles`}
                                </li>
                                {aviso.publicado && (
                                    <li className="flex items-center gap-1.5">
                                        <CalendarDays className="size-4" />
                                        Publicado el{' '}
                                        {new Date(
                                            aviso.publicado,
                                        ).toLocaleDateString('es-CL', {
                                            day: 'numeric',
                                            month: 'long',
                                            year: 'numeric',
                                        })}
                                    </li>
                                )}
                            </ul>
                        </div>

                        <section className="space-y-2">
                            <h2 className="text-lg font-semibold">
                                Descripción
                            </h2>
                            <p className="text-sm leading-relaxed whitespace-pre-line">
                                {aviso.descripcion}
                            </p>
                        </section>

                        <CaracteristicasAviso
                            caracteristicas={aviso.caracteristicas}
                        />
                    </article>

                    <aside className="lg:sticky lg:top-20 lg:self-start">
                        <FormularioConsulta
                            slug={aviso.slug}
                            titulo={aviso.titulo}
                        />
                    </aside>
                </div>
            </main>
        </>
    );
}
