/**
 * Indicador de pasos de "Crear inmueble": 1 La propiedad · 2 Fotos · 3 Antecedentes legales.
 * Cada paso se ve como hecho (✓), actual (ámbar) o pendiente (gris). Se puede volver a un paso
 * anterior tocándolo; para avanzar se usa "Siguiente", que revisa el paso actual. Al editar (`libre`)
 * todos los pasos ya están completos, así que se puede ir a cualquiera.
 * Pasos en lib/propiedades/pasos.ts.
 */
import { Check } from 'lucide-react';
import { PASOS } from '@/lib/propiedades';
import type { NumeroPaso } from '@/lib/propiedades';
import { cn } from '@/lib/utils';

export default function PasosPropiedad({
    actual,
    onIrA,
    libre = false,
}: {
    actual: NumeroPaso;
    onIrA: (paso: NumeroPaso) => void;
    libre?: boolean;
}) {
    return (
        <nav aria-label="Pasos para crear el inmueble">
            <ol className="grid gap-3 rounded-xl border bg-card p-4 shadow-xs md:grid-cols-3">
                {PASOS.map((p) => {
                    const hecho =
                        p.numero < actual || (libre && p.numero !== actual);
                    const esActual = p.numero === actual;

                    return (
                        <li key={p.numero} className="relative">
                            <button
                                type="button"
                                disabled={!hecho}
                                onClick={() => onIrA(p.numero)}
                                aria-current={esActual ? 'step' : undefined}
                                className={cn(
                                    'flex w-full items-center gap-3 rounded-lg p-2 text-left transition',
                                    hecho && 'hover:bg-muted',
                                    !hecho && 'cursor-default',
                                )}
                            >
                                <span
                                    className={cn(
                                        'flex size-9 shrink-0 items-center justify-center rounded-full border-2 text-sm font-bold',
                                        esActual &&
                                            'border-brand-amber bg-brand-amber text-white',
                                        hecho &&
                                            'border-brand-amber text-brand-amber',
                                        !hecho &&
                                            !esActual &&
                                            'border-muted-foreground/30 text-muted-foreground',
                                    )}
                                >
                                    {hecho ? (
                                        <Check className="size-4" />
                                    ) : (
                                        p.numero
                                    )}
                                </span>
                                <span className="min-w-0">
                                    <span className="block text-xs text-muted-foreground">
                                        Paso {p.numero} de {PASOS.length}
                                    </span>
                                    <span
                                        className={cn(
                                            'block font-semibold',
                                            !hecho &&
                                                !esActual &&
                                                'text-muted-foreground',
                                        )}
                                    >
                                        {p.titulo}
                                    </span>
                                    <span className="block truncate text-xs text-muted-foreground">
                                        {p.descripcion}
                                    </span>
                                </span>
                            </button>
                        </li>
                    );
                })}
            </ol>
        </nav>
    );
}
