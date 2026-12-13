import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    /** Se muestra en el menú pero no navega ni hace nada (módulo aún no construido). */
    disabled?: boolean;
    icon?: LucideIcon | null;
    isActive?: boolean;
    /** Etiqueta de color a la derecha del ítem, como en el diseño de Vercel ("En Vivo", "Agenda"…). */
    badge?: { texto: string; className: string };
    /** Sub-ítems: si existen, el ítem se muestra como un submenú desplegable. */
    items?: NavItem[];
};
