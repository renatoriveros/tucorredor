/**
 * Dashboard: primera página después de elegir el perfil (ruta /{equipo}/dashboard).
 * Muestra el panel del perfil activo: el del corredor (por ahora recuadros de ejemplo) o una
 * bienvenida para propietario, comprador y proveedor, cuyos módulos llegarán más adelante.
 * Controlador: app/Http/Controllers/DashboardController.php.
 */
import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import PendingInvitationsModal from '@/components/pending-invitations-modal';
import IconoPerfil from '@/components/perfiles/icono-perfil';
import { PlaceholderPattern } from '@/components/ui/placeholder-pattern';
import { dashboard } from '@/routes';
import type { DashboardInvitation, VistaPerfil } from '@/types';

type Props = {
    pendingInvitations?: DashboardInvitation[];
};

const TITULOS: Record<VistaPerfil, string> = {
    corredor: 'Panel de corredor',
    propietario: 'Panel de propietario',
    demandante: 'Panel de búsqueda',
    proveedor: 'Panel de proveedor',
};

export default function Dashboard({ pendingInvitations = [] }: Props) {
    const { perfil } = usePage().props;
    const [showInvitations, setShowInvitations] = useState(
        pendingInvitations.length > 0,
    );

    return (
        <>
            <Head title="Dashboard" />
            <PendingInvitationsModal
                invitations={pendingInvitations}
                open={pendingInvitations.length > 0 && showInvitations}
                onOpenChange={setShowInvitations}
            />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4">
                {perfil && (
                    <Heading
                        title={TITULOS[perfil.vista]}
                        description={`Estás trabajando como ${perfil.nombre}. Puedes cambiar de perfil en el menú.`}
                    />
                )}

                {perfil?.vista === 'corredor' ? (
                    <PanelCorredor />
                ) : (
                    perfil && (
                        <div className="flex items-center gap-4 rounded-xl border border-border p-6">
                            <IconoPerfil vista={perfil.vista} />
                            <p className="text-sm text-muted-foreground">
                                Muy pronto verás aquí tus herramientas como{' '}
                                {perfil.nombre.toLowerCase()}.
                            </p>
                        </div>
                    )
                )}
            </div>
        </>
    );
}

/** Recuadros de ejemplo: aquí irán los indicadores del corredor. */
function PanelCorredor() {
    return (
        <>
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
        </>
    );
}

Dashboard.layout = (props: { currentTeam?: { slug: string } | null }) => ({
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: props.currentTeam ? dashboard(props.currentTeam.slug) : '/',
        },
    ],
});
