/**
 * Galería de un aviso: la foto grande y las miniaturas para cambiarla. La primera es la portada.
 * La usan la ficha pública (pages/vitrina/show.tsx) y la vista previa del Administrador
 * (components/revisiones/vista-previa-aviso.tsx), para que el revisor vea lo mismo que el público.
 */
import { Building2, ChevronLeft, ChevronRight } from 'lucide-react';
import { useState } from 'react';
import { cn } from '@/lib/utils';

export default function GaleriaFotos({
    fotos,
    titulo,
}: {
    fotos: string[];
    titulo: string;
}) {
    const [actual, setActual] = useState(0);
    const mover = (paso: number) =>
        setActual((i) => (i + paso + fotos.length) % fotos.length);

    if (fotos.length === 0) {
        return (
            <div className="flex aspect-[16/9] items-center justify-center rounded-xl bg-muted">
                <Building2 className="size-12 text-muted-foreground" />
            </div>
        );
    }

    return (
        <div className="space-y-2">
            <div className="relative aspect-[16/9] overflow-hidden rounded-xl bg-muted">
                <img
                    src={fotos[actual]}
                    alt={`Foto ${actual + 1} de ${fotos.length}: ${titulo}`}
                    className="size-full object-cover"
                />
                {fotos.length > 1 && (
                    <>
                        <button
                            type="button"
                            onClick={() => mover(-1)}
                            aria-label="Foto anterior"
                            className="absolute top-1/2 left-3 -translate-y-1/2 rounded-full bg-white/85 p-2 text-gray-900 shadow transition hover:bg-white"
                        >
                            <ChevronLeft className="size-5" />
                        </button>
                        <button
                            type="button"
                            onClick={() => mover(1)}
                            aria-label="Foto siguiente"
                            className="absolute top-1/2 right-3 -translate-y-1/2 rounded-full bg-white/85 p-2 text-gray-900 shadow transition hover:bg-white"
                        >
                            <ChevronRight className="size-5" />
                        </button>
                        <span className="absolute right-3 bottom-3 rounded-full bg-black/60 px-2.5 py-0.5 text-xs text-white">
                            {actual + 1} / {fotos.length}
                        </span>
                    </>
                )}
            </div>
            {fotos.length > 1 && (
                <div className="flex gap-2 overflow-x-auto">
                    {fotos.map((url, i) => (
                        <button
                            key={url}
                            type="button"
                            onClick={() => setActual(i)}
                            aria-label={`Ver foto ${i + 1}`}
                            className={cn(
                                'size-16 shrink-0 overflow-hidden rounded-md border-2',
                                i === actual
                                    ? 'border-brand-amber'
                                    : 'border-transparent opacity-80 hover:opacity-100',
                            )}
                        >
                            <img
                                src={url}
                                alt=""
                                className="size-full object-cover"
                            />
                        </button>
                    ))}
                </div>
            )}
        </div>
    );
}
