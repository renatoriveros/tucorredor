/**
 * Menú del Administrador (equipo TuCorredor): su inicio y la revisión de avisos antes de la vitrina.
 * Rutas: routes/admin.php · Páginas: resources/js/pages/admin/
 */
import { ClipboardCheck, LayoutGrid } from 'lucide-react';
import { dashboard } from '@/routes';
import { index as revisiones } from '@/routes/admin/revisiones';
import type { NavItem } from '@/types';

export function menuAdmin(team: string): NavItem[] {
    return [
        { title: 'Inicio', href: dashboard(team), icon: LayoutGrid },
        {
            title: 'Revisión de avisos',
            href: revisiones(team),
            icon: ClipboardCheck,
        },
    ];
}
