/**
 * "Consultas" del corredor (Corredor/ConsultaController): lo que preguntaron las visitas desde la
 * ficha pública de sus avisos, las más nuevas primero. Pestañas Todas / Sin leer; cada consulta
 * se puede marcar como leída (o volver a no leída) y responder por correo o teléfono.
 * Datos: ConsultaAvisoService::bandeja.
 */
import { Head, Link, router, usePage } from '@inertiajs/react';
import { Check, ExternalLink, Inbox, Mail, Phone, Undo2 } from 'lucide-react';
import Heading from '@/components/heading';
import Paginacion, { type Paginado } from '@/components/paginacion';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { index, marcar } from '@/routes/corredor/consultas';
import { show as verFicha } from '@/routes/vitrina';

type Consulta = {
    id: number;
    nombre: string;
    correo: string;
    telefono: string | null;
    mensaje: string;
    leida: boolean;
    fecha: string;
    aviso: { titulo: string; slug: string | null };
};

const fecha = (iso: string) =>
    new Date(iso).toLocaleString('es-CL', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

export default function Consultas({
    consultas,
    filtro,
    sinLeer,
}: {
    consultas: Paginado<Consulta>;
    filtro: 'todas' | 'sin_leer';
    sinLeer: number;
}) {
    const team = usePage().props.currentTeam?.slug ?? '';

    const pestana = (valor: 'todas' | 'sin_leer', texto: string) => (
        <Link
            href={index(team, {
                query: valor === 'todas' ? {} : { filtro: valor },
            })}
            preserveScroll
            className={cn(
                'border-b-2 px-3 pb-2 text-sm font-medium transition',
                filtro === valor
                    ? 'border-brand-amber text-foreground'
                    : 'border-transparent text-muted-foreground hover:text-foreground',
            )}
        >
            {texto}
        </Link>
    );

    const cambiarLeida = (c: Consulta) =>
        router.patch(
            marcar.url({ current_team: team, consulta: c.id }),
            { leida: !c.leida },
            { preserveScroll: true },
        );

    return (
        <>
            <Head title="Consultas" />

            <div className="mx-auto w-full max-w-4xl space-y-6 p-4 md:p-6">
                <Heading
                    title="Consultas"
                    description="Lo que te preguntan las visitas desde la ficha pública de tus avisos."
                />

                <nav className="flex gap-2 border-b">
                    {pestana('todas', 'Todas')}
                    {pestana('sin_leer', `Sin leer (${sinLeer})`)}
                </nav>

                {consultas.data.length === 0 ? (
                    <div className="flex flex-col items-center gap-3 rounded-xl border border-dashed p-12 text-center">
                        <Inbox className="size-10 text-muted-foreground" />
                        <p className="font-medium">
                            {filtro === 'sin_leer'
                                ? 'No tienes consultas sin leer.'
                                : 'Todavía no tienes consultas.'}
                        </p>
                        <p className="text-sm text-muted-foreground">
                            Llegan cuando una visita usa «Contactar al corredor»
                            en uno de tus avisos publicados.
                        </p>
                    </div>
                ) : (
                    <ul className="space-y-3">
                        {consultas.data.map((c) => (
                            <li
                                key={c.id}
                                className={cn(
                                    'space-y-2 rounded-xl border bg-card p-4',
                                    !c.leida && 'border-brand-amber/60',
                                )}
                            >
                                <div className="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <p className="font-semibold">
                                            {!c.leida && (
                                                <span className="mr-2 inline-block size-2 rounded-full bg-brand-amber align-middle" />
                                            )}
                                            {c.nombre}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {fecha(c.fecha)} · por{' '}
                                            {c.aviso.slug ? (
                                                <a
                                                    href={verFicha.url(
                                                        c.aviso.slug,
                                                    )}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="inline-flex items-center gap-1 underline-offset-2 hover:underline"
                                                >
                                                    {c.aviso.titulo}
                                                    <ExternalLink className="size-3" />
                                                </a>
                                            ) : (
                                                c.aviso.titulo
                                            )}
                                        </p>
                                    </div>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        onClick={() => cambiarLeida(c)}
                                    >
                                        {c.leida ? (
                                            <Undo2 className="size-4" />
                                        ) : (
                                            <Check className="size-4" />
                                        )}
                                        {c.leida
                                            ? 'Marcar no leída'
                                            : 'Marcar leída'}
                                    </Button>
                                </div>

                                <p className="text-sm whitespace-pre-line">
                                    {c.mensaje}
                                </p>

                                <div className="flex flex-wrap gap-2 pt-1">
                                    <Button asChild variant="outline" size="sm">
                                        <a href={`mailto:${c.correo}`}>
                                            <Mail className="size-4" />
                                            {c.correo}
                                        </a>
                                    </Button>
                                    {c.telefono && (
                                        <Button
                                            asChild
                                            variant="outline"
                                            size="sm"
                                        >
                                            <a href={`tel:${c.telefono}`}>
                                                <Phone className="size-4" />
                                                {c.telefono}
                                            </a>
                                        </Button>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}

                <Paginacion pagina={consultas} nombre="consultas" />
            </div>
        </>
    );
}

Consultas.layout = (props: { currentTeam?: { slug: string } | null }) => ({
    breadcrumbs: [
        {
            title: 'Consultas',
            href: props.currentTeam ? index(props.currentTeam.slug) : '#',
        },
    ],
});
