/**
 * Revisar un aviso (Admin/RevisionController@show): a la izquierda el aviso como se verá en la vitrina,
 * a la derecha aprobar o rechazar. Datos: RevisionPublicacionService::detalle.
 */
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import DecisionRevision from '@/components/revisiones/decision-revision';
import VistaPreviaAviso from '@/components/revisiones/vista-previa-aviso';
import type { DetalleAviso } from '@/components/revisiones/vista-previa-aviso';
import { Button } from '@/components/ui/button';
import { index, show } from '@/routes/admin/revisiones';

export default function RevisionShow({ aviso }: { aviso: DetalleAviso }) {
    const team = usePage().props.currentTeam?.slug ?? '';

    return (
        <>
            <Head title={`Revisar: ${aviso.titulo}`} />

            <div className="mx-auto w-full max-w-6xl space-y-4 p-4 md:p-6">
                <Button asChild variant="ghost" size="sm">
                    <Link href={index(team)}>
                        <ArrowLeft className="size-4" />
                        Volver a la lista
                    </Link>
                </Button>

                <div className="grid gap-6 lg:grid-cols-[1fr_320px]">
                    <VistaPreviaAviso aviso={aviso} />
                    <aside className="lg:sticky lg:top-4 lg:self-start">
                        <DecisionRevision team={team} aviso={aviso} />
                    </aside>
                </div>
            </div>
        </>
    );
}

RevisionShow.layout = (props: {
    currentTeam?: { slug: string } | null;
    aviso: DetalleAviso;
}) => {
    const team = props.currentTeam?.slug;

    return {
        breadcrumbs: [
            { title: 'Revisión de avisos', href: team ? index(team) : '#' },
            {
                title: 'Revisar aviso',
                href: team
                    ? show({ current_team: team, publicacion: props.aviso.id })
                    : '#',
            },
        ],
    };
};
