/**
 * Paginación de una lista que viene de Laravel (->paginate()): "Mostrando 1–12 de 30" y botones
 * Anterior / números / Siguiente. Los enlaces ya traen los filtros (->withQueryString()).
 * La usa pages/corredor/propiedades/index.tsx; sirve para cualquier lista paginada.
 */
import { Link } from '@inertiajs/react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { cn } from '@/lib/utils';

/** Lo que envía Laravel al pasar un paginador a Inertia. */
export type Paginado<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    /** Incluye "Anterior" (primero) y "Siguiente" (último); entre ellos, números y "...". */
    links: { url: string | null; label: string; active: boolean }[];
};

const boton =
    'inline-flex h-9 min-w-9 items-center justify-center gap-1 rounded-md border px-3 text-sm transition';

function Paso({
    href,
    children,
    activo = false,
    etiqueta,
}: {
    href: string | null;
    children: React.ReactNode;
    activo?: boolean;
    etiqueta?: string;
}) {
    if (href === null) {
        return (
            <span
                aria-disabled
                className={cn(
                    boton,
                    'cursor-not-allowed text-muted-foreground opacity-50',
                )}
            >
                {children}
            </span>
        );
    }

    return (
        <Link
            href={href}
            preserveScroll
            aria-label={etiqueta}
            aria-current={activo ? 'page' : undefined}
            className={cn(
                boton,
                activo
                    ? 'border-brand-amber bg-brand-amber font-semibold text-white'
                    : 'bg-background hover:border-brand-amber/60',
            )}
        >
            {children}
        </Link>
    );
}

export default function Paginacion<T>({
    pagina,
    nombre = 'resultados',
}: {
    pagina: Paginado<T>;
    /** Qué se cuenta: "Mostrando 1–12 de 30 propiedades". */
    nombre?: string;
}) {
    if (pagina.total === 0) {
        return null;
    }

    const numeros = pagina.links.slice(1, -1);

    return (
        <nav
            aria-label="Paginación"
            className="flex flex-col items-center justify-between gap-3 sm:flex-row"
        >
            <p className="text-sm text-muted-foreground">
                Mostrando {pagina.from}–{pagina.to} de {pagina.total} {nombre}
            </p>

            {pagina.last_page > 1 && (
                <div className="flex flex-wrap items-center gap-1">
                    <Paso
                        href={pagina.prev_page_url}
                        etiqueta="Página anterior"
                    >
                        <ChevronLeft className="size-4" />
                        Anterior
                    </Paso>
                    {numeros.map((l, i) =>
                        l.url === null ? (
                            <span
                                key={`puntos-${i}`}
                                className="px-2 text-muted-foreground"
                            >
                                …
                            </span>
                        ) : (
                            <Paso
                                key={l.label}
                                href={l.url}
                                activo={l.active}
                                etiqueta={`Página ${l.label}`}
                            >
                                {l.label}
                            </Paso>
                        ),
                    )}
                    <Paso
                        href={pagina.next_page_url}
                        etiqueta="Página siguiente"
                    >
                        Siguiente
                        <ChevronRight className="size-4" />
                    </Paso>
                </div>
            )}
        </nav>
    );
}
