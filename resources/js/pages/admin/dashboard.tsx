/**
 * Panel del Administrador (equipo TuCorredor). Ruta común /{equipo}/dashboard: DashboardController
 * muestra esta página cuando el perfil activo es Administrador. Su tarea principal: revisar avisos.
 */
import { Head, Link, usePage } from '@inertiajs/react';
import { ClipboardCheck } from 'lucide-react';
import {
    EncabezadoDashboard,
    InvitacionesPendientes,
    layoutDashboard,
} from '@/components/dashboard/comun';
import type { PropsDashboard } from '@/components/dashboard/comun';
import { Button } from '@/components/ui/button';
import { index as revisiones } from '@/routes/admin/revisiones';

export default function DashboardAdmin(props: PropsDashboard) {
    const team = usePage().props.currentTeam?.slug ?? '';

    return (
        <>
            <Head title="Dashboard" />
            <InvitacionesPendientes {...props} />
            <div className="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
                <EncabezadoDashboard titulo="Panel de administración" />

                <div className="flex flex-col gap-4 rounded-xl border p-6 sm:flex-row sm:items-center">
                    <ClipboardCheck className="size-10 shrink-0 text-brand-amber" />
                    <div className="flex-1">
                        <p className="font-semibold">Revisión de avisos</p>
                        <p className="text-sm text-muted-foreground">
                            Los avisos que envían los corredores esperan tu
                            aprobación antes de salir en la vitrina.
                        </p>
                    </div>
                    <Button asChild>
                        <Link href={revisiones(team)}>
                            Ver avisos por revisar
                        </Link>
                    </Button>
                </div>
            </div>
        </>
    );
}

DashboardAdmin.layout = layoutDashboard;
