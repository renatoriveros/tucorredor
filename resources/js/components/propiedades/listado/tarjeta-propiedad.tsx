/**
 * Tarjeta de una propiedad en "Ver inmuebles": portada, estado del aviso, precio, dirección y mandato.
 * Datos: PropiedadListadoService::fila() (solo lo que se muestra; nada confidencial).
 * "Editar" abre el formulario de 3 pasos con sus datos (PropiedadController@edit).
 */
import { Link } from '@inertiajs/react';
import { Building2, CalendarClock, MapPin, Pencil, Ruler } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    ESTADOS_PUBLICACION,
    precioLegible,
    textoDe,
    TIPOS_OPERACION,
} from '@/lib/propiedades';
import { cn } from '@/lib/utils';

export type FilaPropiedad = {
    id: number;
    tipo: string;
    titulo: string | null;
    direccion: string;
    comuna: string;
    superficie_total_m2: string;
    operacion: string | null;
    precio: string | null;
    moneda: string | null;
    estado_publicacion: string | null;
    tipo_mandato: string | null;
    mandato_vence: string | null;
    portada: string | null;
    creada: string;
};

/** Color de cada estado del aviso: publicada en verde, borrador en ámbar, el resto apagado. */
const COLOR_ESTADO: Record<string, string> = {
    activa: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200',
    borrador:
        'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200',
    cerrada_exito:
        'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-200',
};

/** "2027-06-01" → "1 jun 2027". */
const fecha = (iso: string) =>
    new Date(`${iso}T12:00:00`).toLocaleDateString('es-CL', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });

export default function TarjetaPropiedad({
    p,
    editar,
}: {
    p: FilaPropiedad;
    /** URL de "Editar inmueble" de esta propiedad. */
    editar: string;
}) {
    const estado = p.estado_publicacion ?? 'sin_aviso';

    return (
        <article className="flex flex-col overflow-hidden rounded-xl border bg-card shadow-xs">
            <div className="relative aspect-[16/10] bg-muted">
                {p.portada ? (
                    <img
                        src={p.portada}
                        alt={p.titulo ?? `${p.tipo} en ${p.comuna}`}
                        loading="lazy"
                        className="size-full object-cover"
                    />
                ) : (
                    <div className="flex size-full items-center justify-center text-muted-foreground">
                        <Building2 className="size-10" />
                    </div>
                )}
                <Badge
                    className={cn(
                        'absolute top-3 left-3 border-transparent',
                        COLOR_ESTADO[estado] ??
                            'bg-muted text-muted-foreground',
                    )}
                >
                    {p.estado_publicacion
                        ? textoDe(ESTADOS_PUBLICACION, p.estado_publicacion)
                        : 'Sin aviso'}
                </Badge>
            </div>

            <div className="flex flex-1 flex-col gap-2 p-4">
                <p className="text-xs font-medium text-muted-foreground uppercase">
                    {p.tipo}
                    {p.operacion &&
                        ` · ${textoDe(TIPOS_OPERACION, p.operacion)}`}
                </p>
                <h3 className="line-clamp-2 leading-snug font-semibold">
                    {p.titulo ?? `${p.tipo} en ${p.comuna}`}
                </h3>
                {p.precio && p.moneda && (
                    <p className="text-lg font-bold text-brand-amber">
                        {precioLegible(p.precio, p.moneda)}
                    </p>
                )}

                <ul className="mt-auto space-y-1 pt-2 text-sm text-muted-foreground">
                    <li className="flex items-center gap-2">
                        <MapPin className="size-4 shrink-0" />
                        <span className="truncate">
                            {p.direccion}, {p.comuna}
                        </span>
                    </li>
                    <li className="flex items-center gap-2">
                        <Ruler className="size-4 shrink-0" />
                        {Number(p.superficie_total_m2).toLocaleString(
                            'es-CL',
                        )}{' '}
                        m² totales
                    </li>
                    {p.tipo_mandato && (
                        <li className="flex items-center gap-2">
                            <CalendarClock className="size-4 shrink-0" />
                            Mandato {p.tipo_mandato}
                            {p.mandato_vence &&
                                ` · vence el ${fecha(p.mandato_vence)}`}
                        </li>
                    )}
                </ul>

                <Button asChild variant="outline" className="mt-3 w-full">
                    <Link href={editar}>
                        <Pencil className="size-4" />
                        Editar
                    </Link>
                </Button>
            </div>
        </article>
    );
}
