/**
 * Tarjeta de una propiedad en "Ver inmuebles": portada, estado del aviso, precio, dirección y mandato.
 * Datos: PropiedadListadoService::fila() (solo lo que se muestra; nada confidencial).
 * "Editar" abre el formulario de 3 pasos con sus datos (PropiedadController@edit); "Dar de baja" abre
 * DialogoBaja. Una dada de baja muestra cuándo y por qué, y el botón "Reactivar".
 * Un aviso en borrador o rechazado (con el motivo del revisor) muestra "Enviar a revisión"
 * (PropiedadController@enviarRevision): sale en la vitrina cuando un Administrador lo aprueba.
 */
import { Link } from '@inertiajs/react';
import {
    Archive,
    Building2,
    CalendarClock,
    MapPin,
    Pencil,
    RotateCcw,
    Ruler,
    Send,
} from 'lucide-react';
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
    activa: boolean;
    fecha_baja: string | null;
    motivo_baja: string | null;
    motivo_rechazo: string | null;
};

/** Desde estos estados el corredor puede (re)enviar el aviso a revisión. */
const ENVIABLES = ['borrador', 'rechazada'];

/** Color de cada estado del aviso: publicada en verde, borrador en ámbar, el resto apagado. */
const COLOR_ESTADO: Record<string, string> = {
    activa: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200',
    borrador:
        'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200',
    en_revision: 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-200',
    rechazada: 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-200',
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
    onDarDeBaja,
    onReactivar,
    onEnviarRevision,
}: {
    p: FilaPropiedad;
    /** URL de "Editar inmueble" de esta propiedad. */
    editar: string;
    onDarDeBaja: () => void;
    onReactivar: () => void;
    onEnviarRevision: () => void;
}) {
    const estado = p.estado_publicacion ?? 'sin_aviso';

    return (
        <article
            className={cn(
                'flex flex-col overflow-hidden rounded-xl border bg-card shadow-xs',
                !p.activa && 'opacity-80',
            )}
        >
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
                        !p.activa
                            ? 'bg-destructive/90 text-white'
                            : (COLOR_ESTADO[estado] ??
                                  'bg-muted text-muted-foreground'),
                    )}
                >
                    {!p.activa
                        ? 'Dada de baja'
                        : p.estado_publicacion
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

                {p.activa && p.motivo_rechazo && (
                    <p className="mt-2 rounded-md bg-destructive/10 px-3 py-2 text-xs text-destructive">
                        <strong>Rechazado:</strong> {p.motivo_rechazo}
                    </p>
                )}
                {p.activa && p.estado_publicacion === 'en_revision' && (
                    <p className="mt-2 rounded-md bg-sky-50 px-3 py-2 text-xs text-sky-800 dark:bg-sky-900/30 dark:text-sky-200">
                        Esperando la aprobación de un administrador.
                    </p>
                )}
                {p.activa && ENVIABLES.includes(p.estado_publicacion ?? '') && (
                    <Button
                        type="button"
                        className="mt-3 w-full"
                        onClick={onEnviarRevision}
                    >
                        <Send className="size-4" />
                        {p.estado_publicacion === 'rechazada'
                            ? 'Reenviar a revisión'
                            : 'Enviar a revisión'}
                    </Button>
                )}

                {p.activa ? (
                    <div className="mt-2 flex gap-2">
                        <Button asChild variant="outline" className="flex-1">
                            <Link href={editar}>
                                <Pencil className="size-4" />
                                Editar
                            </Link>
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={onDarDeBaja}
                            className="text-muted-foreground hover:text-destructive"
                        >
                            <Archive className="size-4" />
                            Dar de baja
                        </Button>
                    </div>
                ) : (
                    <>
                        <p className="mt-2 rounded-md bg-muted px-3 py-2 text-xs text-muted-foreground">
                            Dada de baja
                            {p.fecha_baja && ` el ${fecha(p.fecha_baja)}`}
                            {p.motivo_baja && `: ${p.motivo_baja}`}
                        </p>
                        <Button
                            type="button"
                            variant="outline"
                            className="mt-2 w-full"
                            onClick={onReactivar}
                        >
                            <RotateCcw className="size-4" />
                            Reactivar
                        </Button>
                    </>
                )}
            </div>
        </article>
    );
}
