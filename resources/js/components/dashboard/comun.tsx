/**
 * Piezas que comparten los dashboards de todos los roles (pages/<rol>/dashboard.tsx):
 * el aviso de invitaciones a equipos, la bienvenida de los roles sin módulos todavía
 * y las migas de pan ("Dashboard") del encabezado. Controlador: DashboardController.
 */
import { usePage } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import PendingInvitationsModal from '@/components/pending-invitations-modal';
import IconoPerfil from '@/components/perfiles/icono-perfil';
import { dashboard } from '@/routes';
import type { DashboardInvitation } from '@/types';

/** Props que DashboardController envía a todos los dashboards. */
export type PropsDashboard = {
    pendingInvitations?: DashboardInvitation[];
};

/** Invitaciones a equipos (kit de Laravel): se abre sola si hay alguna pendiente. */
export function InvitacionesPendientes({
    pendingInvitations = [],
}: PropsDashboard) {
    const [abierto, setAbierto] = useState(pendingInvitations.length > 0);

    return (
        <PendingInvitationsModal
            invitations={pendingInvitations}
            open={pendingInvitations.length > 0 && abierto}
            onOpenChange={setAbierto}
        />
    );
}

/** Título del panel con el perfil activo. */
export function EncabezadoDashboard({ titulo }: { titulo: string }) {
    const { perfil } = usePage().props;

    return (
        <Heading
            title={titulo}
            description={
                perfil
                    ? `Estás trabajando como ${perfil.nombre}. Puedes cambiar de perfil en el menú.`
                    : undefined
            }
        />
    );
}

/** Para los roles cuyos módulos todavía no existen. */
export function BienvenidaPerfil() {
    const { perfil } = usePage().props;

    if (!perfil) {
        return null;
    }

    return (
        <div className="flex items-center gap-4 rounded-xl border border-border p-6">
            <IconoPerfil vista={perfil.vista} />
            <p className="text-sm text-muted-foreground">
                Muy pronto verás aquí tus herramientas como{' '}
                {perfil.nombre.toLowerCase()}.
            </p>
        </div>
    );
}

/** Migas de pan del encabezado: "Dashboard". */
export const layoutDashboard = (props: {
    currentTeam?: { slug: string } | null;
}) => ({
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: props.currentTeam ? dashboard(props.currentTeam.slug) : '/',
        },
    ],
});
