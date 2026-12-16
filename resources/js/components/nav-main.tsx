/**
 * Lista de módulos del menú lateral. Un módulo con "items" se muestra como submenú desplegable;
 * los marcados con disabled aparecen pero no navegan ("Próximamente").
 */
import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { cn } from '@/lib/utils';
import type { NavItem } from '@/types';

/** Etiqueta de color a la derecha del ítem. Se oculta cuando el sidebar está colapsado. */
function Etiqueta({ badge }: { badge: NonNullable<NavItem['badge']> }) {
    return (
        <span
            className={cn(
                'ml-auto shrink-0 rounded-full px-2 py-0.5 text-[10px] leading-none font-bold group-data-[collapsible=icon]:hidden',
                badge.className,
            )}
        >
            {badge.texto}
        </span>
    );
}

/** Contenido de un ítem: ícono, título y etiqueta. */
function Contenido({ item }: { item: NavItem }) {
    return (
        <>
            {item.icon && <item.icon />}
            <span className="truncate">{item.title}</span>
            {item.badge && <Etiqueta badge={item.badge} />}
        </>
    );
}

const PROXIMAMENTE = 'Próximamente';

export function NavMain({ items }: { items: NavItem[] }) {
    const { isCurrentUrl } = useCurrentUrl();
    const activo = (item: NavItem) => !item.disabled && isCurrentUrl(item.href);

    return (
        <SidebarGroup className="px-2 py-0">
            <SidebarGroupLabel>Módulos operativos</SidebarGroupLabel>
            <SidebarMenu>
                {items.map((item) =>
                    item.items?.length ? (
                        <Collapsible
                            key={item.title}
                            asChild
                            defaultOpen
                            className="group/collapsible"
                        >
                            <SidebarMenuItem>
                                <CollapsibleTrigger asChild>
                                    <SidebarMenuButton
                                        tooltip={{ children: item.title }}
                                        isActive={item.items.some(activo)}
                                    >
                                        <Contenido item={item} />
                                        <ChevronRight className="ml-1 transition-transform duration-200 group-data-[state=open]/collapsible:rotate-90" />
                                    </SidebarMenuButton>
                                </CollapsibleTrigger>
                                <CollapsibleContent>
                                    <SidebarMenuSub>
                                        {item.items.map((sub) => (
                                            <SidebarMenuSubItem key={sub.title}>
                                                <SidebarMenuSubButton
                                                    asChild
                                                    isActive={activo(sub)}
                                                >
                                                    {!sub.disabled ? (
                                                        <Link
                                                            href={sub.href}
                                                            prefetch
                                                        >
                                                            <Contenido
                                                                item={sub}
                                                            />
                                                        </Link>
                                                    ) : (
                                                        // Deshabilitado: no navega ni hace nada.
                                                        <span
                                                            aria-disabled
                                                            title={PROXIMAMENTE}
                                                            className="cursor-default"
                                                        >
                                                            <Contenido
                                                                item={sub}
                                                            />
                                                        </span>
                                                    )}
                                                </SidebarMenuSubButton>
                                            </SidebarMenuSubItem>
                                        ))}
                                    </SidebarMenuSub>
                                </CollapsibleContent>
                            </SidebarMenuItem>
                        </Collapsible>
                    ) : (
                        <SidebarMenuItem key={item.title}>
                            {!item.disabled ? (
                                <SidebarMenuButton
                                    asChild
                                    isActive={activo(item)}
                                    tooltip={{ children: item.title }}
                                >
                                    <Link href={item.href} prefetch>
                                        <Contenido item={item} />
                                    </Link>
                                </SidebarMenuButton>
                            ) : (
                                // Deshabilitado: se ve como el resto del menú, pero no navega ni hace nada.
                                <SidebarMenuButton
                                    type="button"
                                    aria-disabled
                                    tooltip={{
                                        children: `${item.title} · ${PROXIMAMENTE}`,
                                    }}
                                    className="cursor-default"
                                >
                                    <Contenido item={item} />
                                </SidebarMenuButton>
                            )}
                        </SidebarMenuItem>
                    ),
                )}
            </SidebarMenu>
        </SidebarGroup>
    );
}
