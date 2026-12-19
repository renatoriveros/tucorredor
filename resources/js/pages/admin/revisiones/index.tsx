/**
 * "Revisión de avisos" del Administrador (Admin/RevisionController@index): los avisos que enviaron los
 * corredores, el que lleva más tiempo esperando primero. Datos: RevisionPublicacionService::pendientes.
 */
import { Head, Link, usePage } from '@inertiajs/react';
import { Building2, ClipboardCheck, RefreshCw } from 'lucide-react';
import Heading from '@/components/heading';
import Paginacion, { type Paginado } from '@/components/paginacion';
import { Badge } from '@/components/ui/badge';
import { precioLegible, textoDe, TIPOS_OPERACION } from '@/lib/propiedades';
import { index, show } from '@/routes/admin/revisiones';

type AvisoPendiente = {
    id: number;
    titulo: string;
    tipo: string;
    comuna: string;
    operacion: string;
    precio: string;
    moneda: string;
    portada: string | null;
    corredor: string | null;
    enviado: string | null;
    reenvio: boolean;
};

/** "hace 3 horas", "hace 2 días": cuánto lleva esperando. */
function haceCuanto(iso: string | null): string {
    if (!iso) {
        return '';
    }

    const minutos = Math.round((Date.now() - new Date(iso).getTime()) / 60000);
    const formato = new Intl.RelativeTimeFormat('es-CL', { numeric: 'auto' });

    if (minutos < 60) {
        return formato.format(-minutos, 'minute');
    }

    return minutos < 60 * 24
        ? formato.format(-Math.round(minutos / 60), 'hour')
        : formato.format(-Math.round(minutos / 60 / 24), 'day');
}

export default function RevisionesIndex({
    avisos,
}: {
    avisos: Paginado<AvisoPendiente>;
}) {
    const team = usePage().props.currentTeam?.slug ?? '';

    return (
        <>
            <Head title="Revisión de avisos" />

            <div className="mx-auto w-full max-w-5xl space-y-6 p-4 md:p-6">
                <Heading
                    title="Revisión de avisos"
                    description="Revisa cada aviso antes de que salga en la vitrina. El que lleva más tiempo esperando aparece primero."
                />

                {avisos.data.length === 0 ? (
                    <div className="flex flex-col items-center gap-3 rounded-xl border border-dashed p-12 text-center">
                        <ClipboardCheck className="size-10 text-muted-foreground" />
                        <p className="font-medium">
                            No hay avisos por revisar.
                        </p>
                        <p className="text-sm text-muted-foreground">
                            Cuando un corredor envíe uno, aparecerá aquí.
                        </p>
                    </div>
                ) : (
                    <ul className="divide-y rounded-xl border bg-card">
                        {avisos.data.map((a) => (
                            <li key={a.id}>
                                <Link
                                    href={show({
                                        current_team: team,
                                        publicacion: a.id,
                                    })}
                                    className="flex items-center gap-4 p-4 transition hover:bg-muted/50"
                                >
                                    <div className="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-muted">
                                        {a.portada ? (
                                            <img
                                                src={a.portada}
                                                alt=""
                                                className="size-full object-cover"
                                            />
                                        ) : (
                                            <Building2 className="size-6 text-muted-foreground" />
                                        )}
                                    </div>
                                    <div className="min-w-0 flex-1">
                                        <p className="text-xs font-medium text-muted-foreground uppercase">
                                            {a.tipo} ·{' '}
                                            {textoDe(
                                                TIPOS_OPERACION,
                                                a.operacion,
                                            )}{' '}
                                            · {a.comuna}
                                        </p>
                                        <p className="truncate font-semibold">
                                            {a.titulo}
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {precioLegible(a.precio, a.moneda)}
                                            {a.corredor && ` · ${a.corredor}`}
                                        </p>
                                    </div>
                                    <div className="hidden shrink-0 flex-col items-end gap-1 text-right text-xs text-muted-foreground sm:flex">
                                        {a.reenvio && (
                                            <Badge
                                                variant="outline"
                                                className="gap-1"
                                            >
                                                <RefreshCw className="size-3" />
                                                Reenviado
                                            </Badge>
                                        )}
                                        <span>
                                            Enviado {haceCuanto(a.enviado)}
                                        </span>
                                    </div>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}

                <Paginacion pagina={avisos} nombre="avisos" />
            </div>
        </>
    );
}

RevisionesIndex.layout = (props: {
    currentTeam?: { slug: string } | null;
}) => ({
    breadcrumbs: [
        {
            title: 'Revisión de avisos',
            href: props.currentTeam ? index(props.currentTeam.slug) : '#',
        },
    ],
});
