import { ImagePlus, Star, X } from 'lucide-react';
import { useEffect, useId, useMemo, useRef, useState } from 'react';
import type { DragEvent } from 'react';
import InputError from '@/components/input-error';
import { cn } from '@/lib/utils';
import { formatearMb, pesoNuevas, TIPOS_IMAGEN } from '@/lib/propiedades';
import type {
    ErroresPropiedad,
    Foto,
    LimitesImagenes,
} from '@/lib/propiedades';

type Props = {
    imagenes: Foto[];
    onChange: (imagenes: Foto[]) => void;
    limites: LimitesImagenes;
    errores: ErroresPropiedad;
};

/**
 * Espacios para las fotos de la propiedad. La primera es la portada;
 * cualquier foto se puede pasar a portada o quitar. Al editar, las fotos ya guardadas
 * (con URL) se mezclan con las nuevas (File) y se ordenan igual.
 */
export default function SelectorImagenes({
    imagenes,
    onChange,
    limites,
    errores,
}: Props) {
    const inputId = useId();
    const inputRef = useRef<HTMLInputElement>(null);
    const [arrastrando, setArrastrando] = useState(false);

    const vistas = useMemo(
        () =>
            imagenes.map((imagen) =>
                imagen instanceof File
                    ? URL.createObjectURL(imagen)
                    : imagen.url,
            ),
        [imagenes],
    );

    // Solo las vistas de archivos nuevos son "blob:" y hay que liberarlas.
    useEffect(
        () => () =>
            vistas
                .filter((url) => url.startsWith('blob:'))
                .forEach((url) => URL.revokeObjectURL(url)),
        [vistas],
    );

    const total = pesoNuevas(imagenes);
    const lleno = imagenes.length >= limites.maxImagenes;
    const vacios = Math.max(0, limites.maxImagenes - imagenes.length);

    const agregar = (archivos: FileList | null) => {
        if (!archivos?.length) {
            return;
        }

        // Se agregan todas: si sobran o alguna no sirve, la validación lo muestra.
        onChange([...imagenes, ...Array.from(archivos)]);
    };

    const quitar = (indice: number) =>
        onChange(imagenes.filter((_, i) => i !== indice));

    const hacerPortada = (indice: number) =>
        onChange([
            imagenes[indice],
            ...imagenes.filter((_, i) => i !== indice),
        ]);

    const soltar = (e: DragEvent) => {
        e.preventDefault();
        setArrastrando(false);
        agregar(e.dataTransfer.files);
    };

    return (
        <div className="space-y-3">
            <div
                onDragOver={(e) => {
                    e.preventDefault();
                    setArrastrando(true);
                }}
                onDragLeave={() => setArrastrando(false)}
                onDrop={soltar}
                className={cn(
                    'grid grid-cols-2 gap-3 rounded-lg transition-colors sm:grid-cols-3 md:grid-cols-5',
                    arrastrando && 'bg-accent ring-2 ring-ring',
                )}
            >
                {imagenes.map((imagen, i) => {
                    const error = errores[`imagenes.${i}`];

                    return (
                        <figure
                            key={
                                imagen instanceof File
                                    ? `${imagen.name}-${imagen.lastModified}-${i}`
                                    : `guardada-${imagen.id}`
                            }
                            className={cn(
                                'group relative aspect-[4/3] overflow-hidden rounded-lg border bg-muted',
                                i === 0 &&
                                    'col-span-2 row-span-2 aspect-auto sm:aspect-[4/3]',
                                error && 'border-2 border-destructive',
                            )}
                        >
                            <img
                                src={vistas[i]}
                                alt={`Imagen ${i + 1}`}
                                className="size-full object-cover"
                            />

                            {i === 0 && (
                                <span className="absolute top-2 left-2 rounded-md bg-brand-amber px-2 py-0.5 text-xs font-bold text-white">
                                    Portada
                                </span>
                            )}

                            <div className="absolute top-2 right-2 flex gap-1">
                                {i > 0 && (
                                    <button
                                        type="button"
                                        onClick={() => hacerPortada(i)}
                                        title="Usar como portada"
                                        aria-label={`Usar la imagen ${i + 1} como portada`}
                                        className="rounded-md bg-black/60 p-1 text-white hover:bg-black/80"
                                    >
                                        <Star className="size-4" />
                                    </button>
                                )}
                                <button
                                    type="button"
                                    onClick={() => quitar(i)}
                                    title="Quitar imagen"
                                    aria-label={`Quitar la imagen ${i + 1}`}
                                    className="rounded-md bg-black/60 p-1 text-white hover:bg-destructive"
                                >
                                    <X className="size-4" />
                                </button>
                            </div>

                            <figcaption className="absolute inset-x-0 bottom-0 truncate bg-black/60 px-2 py-1 text-xs text-white">
                                {error ??
                                    (imagen instanceof File
                                        ? `Foto ${i + 1} · ${formatearMb(imagen.size)}`
                                        : `Foto ${i + 1} · guardada`)}
                            </figcaption>
                        </figure>
                    );
                })}

                {Array.from({ length: vacios }, (_, i) => {
                    const primero = i === 0;
                    const esPortada = imagenes.length === 0 && primero;

                    return (
                        <label
                            key={`vacio-${i}`}
                            htmlFor={inputId}
                            className={cn(
                                'flex aspect-[4/3] cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border-2 border-dashed text-center text-xs text-muted-foreground transition-colors hover:border-brand-amber hover:text-brand-amber',
                                esPortada &&
                                    'col-span-2 row-span-2 aspect-auto sm:aspect-[4/3]',
                                primero && 'border-brand-amber/60',
                            )}
                        >
                            <ImagePlus
                                className={esPortada ? 'size-8' : 'size-5'}
                            />
                            {esPortada ? (
                                <>
                                    <span className="font-semibold">
                                        Foto de portada
                                    </span>
                                    <span>Haz clic o arrastra tus fotos</span>
                                </>
                            ) : (
                                <span>
                                    {primero
                                        ? 'Agregar fotos'
                                        : 'Espacio libre'}
                                </span>
                            )}
                        </label>
                    );
                })}
            </div>

            <input
                ref={inputRef}
                id={inputId}
                type="file"
                multiple
                accept={TIPOS_IMAGEN.join(',')}
                disabled={lleno}
                className="sr-only"
                onChange={(e) => {
                    agregar(e.target.files);
                    e.target.value = '';
                }}
            />

            <p className="text-xs text-muted-foreground">
                {imagenes.length}/{limites.maxImagenes} fotos ·{' '}
                {formatearMb(total)} de {formatearMb(limites.maxTotalBytes)} por
                envío · JPG, PNG o WebP de hasta{' '}
                {formatearMb(limites.maxImagenBytes)} cada una. La primera es la
                portada.
            </p>

            <InputError id="imagenes-error" message={errores.imagenes} />
        </div>
    );
}
