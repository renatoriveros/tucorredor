/**
 * Menú lateral de la aplicación: marca TuCorredor, selector de perfil, módulos y usuario.
 * Los módulos dependen del perfil activo: el corredor ve los suyos (modulosCorredor); los demás
 * perfiles, por ahora, solo su inicio. Con disabled: true un ítem se muestra sin navegar.
 * Los equipos del kit siguen existiendo en las URLs, pero su selector se reemplazó por el de perfil.
 */
import { Link, usePage } from '@inertiajs/react';
import {
    Building2,
    CalendarDays,
    Handshake,
    LayoutGrid,
    List,
    Pencil,
    PlusCircle,
    SquareKanban,
    Trash2,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { SelectorPerfil } from '@/components/perfiles/selector-perfil';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { create as crearPropiedad } from '@/routes/propiedades';
import type { NavItem } from '@/types';

export function AppSidebar() {
    const page = usePage();
    const dashboardUrl = page.props.currentTeam
        ? dashboard(page.props.currentTeam.slug)
        : '/';

    const crearPropiedadUrl = page.props.currentTeam
        ? crearPropiedad(page.props.currentTeam.slug)
        : '/';

    // Módulos del corredor (diseño de tucorredor-frontend.vercel.app).
    // Los ítems con disabled: true se ven en el menú pero todavía no hacen nada.
    const modulosCorredor: NavItem[] = [
        {
            title: 'Propiedades',
            href: crearPropiedadUrl,
            icon: Building2,
            items: [
                {
                    title: 'Crear inmueble',
                    href: crearPropiedadUrl,
                    icon: PlusCircle,
                    badge: {
                        texto: 'Captar',
                        className: 'bg-brand-amber/25 text-amber-300',
                    },
                },
                {
                    title: 'Ver inmuebles',
                    href: '#',
                    icon: List,
                    disabled: true,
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
    ];

    // Propietario, comprador y proveedor: sus módulos se construirán más adelante.
    const modulosOtros: NavItem[] = [
        { title: 'Inicio', href: dashboardUrl, icon: LayoutGrid },
    ];

    const mainNavItems =
        page.props.perfil?.vista === 'corredor'
            ? modulosCorredor
            : modulosOtros;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboardUrl} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SelectorPerfil />
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
