/**
 * Menú del corredor (Corredor y Corredor dependiente): sus módulos en el orden del diseño de
 * tucorredor-frontend.vercel.app. Los ítems con disabled: true se ven pero todavía no navegan.
 * Rutas: routes/corredor.php · Páginas: resources/js/pages/corredor/
 */
import {
    Building2,
    CalendarDays,
    Handshake,
    Inbox,
    List,
    Pencil,
    PlusCircle,
    SquareKanban,
    Trash2,
    Users,
} from 'lucide-react';
import {
    create as crearPropiedad,
    index as verPropiedades,
} from '@/routes/corredor/propiedades';
import { index as verConsultas } from '@/routes/corredor/consultas';
import type { NavItem } from '@/types';

export function menuCorredor(team: string): NavItem[] {
    const crear = crearPropiedad(team);
    const ver = verPropiedades(team);

    return ([] = [
        {
            title: 'Propiedades',
            href: ver,
            icon: Building2,
            items: [
                {
                    title: 'Crear inmueble',
                    href: crear,
                    icon: PlusCircle,
                    badge: {
                        texto: 'Captar',
                        className: 'bg-brand-amber/25 text-amber-300',
                    },
                },
                {
                    title: 'Ver inmuebles',
                    href: ver,
                    icon: List,
                },
                {
                    title: 'Editar inmueble',
                    href: '#',
                    icon: Pencil,
                    disabled: true,
                },
                {
                    title: 'Eliminar inmueble',
                    href: '#',
                    icon: Trash2,
                    disabled: true,
                },
            ],
        },
        {
            // Lo que preguntan las visitas desde la ficha pública de sus avisos.
            title: 'Consultas',
            href: verConsultas(team),
            icon: Inbox,
        },
        {
            title: 'Mesa de Negociación (Deal Room)',
            href: '#',
            disabled: true,
            icon: Handshake,
            badge: { texto: 'En Vivo', className: 'bg-emerald-500 text-white' },
        },
        {
            title: 'Pipeline CRM (Kanban)',
            href: '#',
            disabled: true,
            icon: SquareKanban,
            badge: { texto: 'Pipeline', className: 'bg-violet-500 text-white' },
        },
        {
            title: 'Calendario de Visitas',
            href: '#',
            disabled: true,
            icon: CalendarDays,
            badge: { texto: 'Agenda', className: 'bg-blue-500 text-white' },
        },
        {
            title: 'Demandantes & Clientes',
            href: '#',
            disabled: true,
            icon: Users,
            badge: {
                texto: 'Compradores',
                className: 'bg-brand-amber text-white',
            },
        },
    ]);
}
