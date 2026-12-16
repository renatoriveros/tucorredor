/**
 * Marca TuCorredor (cuadro ámbar "TC" + nombre + subtítulo). Se usa en el login y en el sidebar.
 */
import { cn } from '@/lib/utils';

type Props = {
    /** 'light' para fondos claros (login), 'dark' para el sidebar azul marino. */
    tone?: 'light' | 'dark';
    className?: string;
};

/**
 * Logo de TuCorredor, igual al de tucorredor-frontend.vercel.app:
 * cuadro ámbar con "TC", nombre y bajada.
 */
export default function BrandMark({ tone = 'light', className }: Props) {
    return (
        <div className={cn('flex items-center gap-3', className)}>
            <div className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-brand-amber text-base font-bold text-white">
                TC
            </div>
            <div className="grid text-left leading-tight">
                <span
                    className={cn(
                        'truncate text-lg font-bold',
                        tone === 'light'
                            ? 'text-brand-navy dark:text-white'
                            : 'text-white',
                    )}
                >
                    TuCorredor
                </span>
                <span
                    className={cn(
                        'truncate text-xs',
                        tone === 'light'
                            ? 'text-muted-foreground'
                            : 'text-white/70',
                    )}
                >
                    Gestión Inmobiliaria Integral
                </span>
            </div>
        </div>
    );
}
