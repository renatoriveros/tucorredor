/**
 * Panel del perfil Propietario (Ofertante). Ruta común /{equipo}/dashboard: DashboardController
 * muestra esta página cuando el perfil activo es de este rol. Sus módulos llegarán más adelante.
 */
import { Head } from '@inertiajs/react';
import {
    BienvenidaPerfil,
    EncabezadoDashboard,
    InvitacionesPendientes,
    layoutDashboard,
} from '@/components/dashboard/comun';
import type { PropsDashboard } from '@/components/dashboard/comun';

export default function DashboardPropietario(props: PropsDashboard) {
    return (
        <>
            <Head title="Dashboard" />
            <InvitacionesPendientes {...props} />
            <div className="flex h-full flex-1 flex-col gap-4 rounded-xl p-4">
                <EncabezadoDashboard titulo="Panel de propietario" />
                <BienvenidaPerfil />
            </div>
        </>
    );
}

DashboardPropietario.layout = layoutDashboard;
