/**
 * Panel del corredor (Corredor y Corredor dependiente). Ruta común /{equipo}/dashboard:
 * DashboardController muestra esta página cuando el perfil activo es de corredor.
 * Por ahora, recuadros de ejemplo: aquí irán sus indicadores.
 */
import { Head } from '@inertiajs/react';
import {
    EncabezadoDashboard,
    InvitacionesPendientes,
    layoutDashboard,
} from '@/components/dashboard/comun';
import type { PropsDashboard } from '@/components/dashboard/comun';
import { PlaceholderPattern } from '@/components/ui/placeholder-pattern';

export default function DashboardCorredor(props: PropsDashboard) {
    return (
        <>
            <Head title="Dashboard" />
            <InvitacionesPendientes {...props} />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                <EncabezadoDashboard titulo="Panel de corredor" />

                <div className="grid auto-rows-min gap-4 md:grid-cols-3">
                    {[1, 2, 3].map((n) => (
                        <div
                            key={n}
                            className="relative aspect-video overflow-hidden rounded-xl border border-border"
                        >
                            <PlaceholderPattern className="absolute inset-0 size-full stroke-foreground/15" />
                        </div>
                    ))}
                </div>
                <div className="relative min-h-[100vh] flex-1 overflow-hidden rounded-xl border border-sidebar-border/70 md:min-h-min dark:border-sidebar-border">
                    <PlaceholderPattern className="absolute inset-0 size-full stroke-foreground/15" />
                </div>
            </div>
        </>
    );
}

DashboardCorredor.layout = layoutDashboard;
