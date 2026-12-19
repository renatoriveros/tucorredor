/**
 * Tarjeta de un aviso en la vitrina pública: foto de portada, tipo y operación, título, precio,
 * comuna (y la calle solo si el corredor lo autorizó) y superficie.
 * Toda la tarjeta abre la ficha del aviso (/propiedades/{slug}).
 * Datos: VitrinaService::tarjeta. La usa pages/vitrina/index.tsx.
 */
import { Link } from '@inertiajs/react';
import { Building2, MapPin, Ruler } from 'lucide-react';
import { precioLegible, textoDe, TIPOS_OPERACION } from '@/lib/propiedades';
import { show } from '@/routes/vitrina';

export type AvisoVitrina = {
    slug: string;
    titulo: string;
    operacion: string;
    precio: string;
    moneda: string;
    gastos_comunes: string;
    tipo: string;
    comuna: string;
    calle: string | null;
    superficie_total_m2: string;
    portada: string | null;
};

export default function TarjetaAviso({ aviso }: { aviso: AvisoVitrina }) {
    const gastos = Number(aviso.gastos_comunes);

    return (
        <Link
            href={show.url(aviso.slug)}
            className="block overflow-hidden rounded-xl border bg-card transition hover:shadow-md focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
        >
            <div className="flex aspect-[4/3] items-center justify-center bg-muted">
                {aviso.portada ? (
                    <img
                        src={aviso.portada}
                        alt={aviso.titulo}
                        loading="lazy"
                        className="size-full object-cover"
                    />
                ) : (
                    <Building2 className="size-10 text-muted-foreground" />
                )}
            </div>

            <div className="space-y-1.5 p-4">
                <p className="text-xs font-medium text-muted-foreground uppercase">
                    {aviso.tipo} · {textoDe(TIPOS_OPERACION, aviso.operacion)}
                </p>
                <h2 className="line-clamp-2 font-semibold">{aviso.titulo}</h2>
                <p className="text-lg font-bold text-brand-amber">
                    {precioLegible(aviso.precio, aviso.moneda)}
                    {aviso.operacion !== 'venta' && (
                        <span className="text-sm font-normal text-muted-foreground">
                            {' '}
                            / mes
                        </span>
                    )}
                </p>
                {gastos > 0 && (
                    <p className="text-xs text-muted-foreground">
                        + ${gastos.toLocaleString('es-CL')} gastos comunes
                    </p>
                )}
                <ul className="space-y-1 pt-1 text-sm text-muted-foreground">
                    <li className="flex items-center gap-2">
                        <MapPin className="size-4 shrink-0" />
                        {aviso.calle ? `${aviso.calle}, ` : ''}
                        {aviso.comuna}
                    </li>
                    <li className="flex items-center gap-2">
                        <Ruler className="size-4 shrink-0" />
                        {Number(aviso.superficie_total_m2).toLocaleString(
                            'es-CL',
                        )}{' '}
                        m² totales
                    </li>
                </ul>
            </div>
        </Link>
    );
}
