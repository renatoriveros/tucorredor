/**
 * Selector de perfil del menú lateral: muestra con qué perfil está trabajando la persona y
 * permite cambiar a otro sin volver a escribir la contraseña (POST /elegir-perfil,
 * PerfilController@activar). Al cambiar, se parte desde el dashboard del nuevo perfil.
 */
import { router, usePage } from '@inertiajs/react';
import { Check, ChevronsUpDown } from 'lucide-react';
import IconoPerfil from '@/components/perfiles/icono-perfil';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useIsMobile } from '@/hooks/use-mobile';
import { activar } from '@/routes/perfiles';
import type { Perfil } from '@/types';

export function SelectorPerfil() {
    const { perfil, perfiles } = usePage().props;
    const isMobile = useIsMobile();

    if (!perfil) {
        return null;
    }

    const cambiar = (nuevo: Perfil) => {
        if (nuevo.id !== perfil.id) {
            router.post(activar.url(), { id_persona_rol: nuevo.id });
        }
    };

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    variant="ghost"
                    className="h-auto w-full justify-start gap-2 px-2 py-1.5 has-[>svg]:px-2 data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground"
                >
                    <IconoPerfil vista={perfil.vista} className="size-8" />
                    <span className="grid flex-1 text-left leading-tight group-data-[collapsible=icon]:hidden">
                        <span className="text-xs opacity-70">
                            Perfil activo
                        </span>
                        <span className="truncate text-sm font-semibold">
                            {perfil.nombre}
                        </span>
                    </span>
                    {perfiles.length > 1 && (
                        <ChevronsUpDown className="ml-auto group-data-[collapsible=icon]:hidden" />
                    )}
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent
                className="w-(--radix-dropdown-menu-trigger-width) min-w-56 rounded-lg"
                side={isMobile ? 'bottom' : 'right'}
                align="start"
                sideOffset={4}
            >
                <DropdownMenuLabel className="text-xs text-muted-foreground">
                    Cambiar de perfil
                </DropdownMenuLabel>
                {perfiles.map((opcion) => (
                    <DropdownMenuItem
                        key={opcion.id}
                        className="cursor-pointer gap-2 p-2"
                        onSelect={() => cambiar(opcion)}
                    >
                        <IconoPerfil vista={opcion.vista} className="size-7" />
                        {opcion.nombre}
                        {opcion.id === perfil.id && (
                            <Check className="ml-auto size-4" />
                        )}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
