/**
 * Ícono de cada tipo de perfil, en un cuadro ámbar como la marca TuCorredor.
 * Se usa en las tarjetas de "¿Con qué perfil quieres entrar?" y en el selector del menú.
 */
import { Briefcase, Home, Search, ShieldCheck, Wrench } from 'lucide-react';
import { cn } from '@/lib/utils';
import type { VistaPerfil } from '@/types';

const ICONOS = {
    corredor: Briefcase,
    propietario: Home,
    demandante: Search,
    proveedor: Wrench,
    admin: ShieldCheck,
} satisfies Record<VistaPerfil, unknown>;

export default function IconoPerfil({
    vista,
    className,
}: {
    vista: VistaPerfil;
    className?: string;
}) {
    const Icono = ICONOS[vista];

    return (
        <span
            className={cn(
                'flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-amber text-white',
                className,
            )}
        >
            <Icono className="size-1/2" />
        </span>
    );
}
