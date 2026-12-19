/**
 * El aviso como se verá en la vitrina, para que el Administrador lo revise: fotos, precio, datos,
 * características y descripción. Muestra además lo que el público no ve (dirección exacta si el
 * corredor no la autorizó, y quién es el corredor), marcado como tal.
 * Datos: RevisionPublicacionService::detalle. Página: pages/admin/revisiones/show.tsx.
 */
import { EyeOff, MapPin, Ruler, UserRound } from 'lucide-react';
import { useState } from 'react';
import { precioLegible, textoDe, TIPOS_OPERACION } from '@/lib/propiedades';
import { cn } from '@/lib/utils';

export type DetalleAviso = {
    id: number;
    estado: string;
    titulo: string;
    descripcion: string;
    operacion: string;
    precio: string;
    moneda: string;
    gastos_comunes: string;
    mostrar_direccion_exacta: boolean;
    tipo: string;
    superficie_total_m2: string;
    superficie_util_m2: string | null;
    direccion: string;
    comuna: string;
    region: string;
    corredor: string | null;
    fotos: string[];
    caracteristicas: {
        categoria: string;
        nombre: string;
        valor: string;
        unidad: string | null;
    }[];
    historial: {
        resultado: string;
        motivo: string | null;
        revisor: string;
        fecha: string;
    }[];
};

/** "si"/"no" del catálogo se leen como Sí / No; el resto con su unidad. */
const valorLegible = (c: DetalleAviso['caracteristicas'][number]) =>
    c.valor === 'si'
        ? 'Sí'
        : c.valor === 'no'
          ? 'No'
          : `${c.valor}${c.unidad ? ` ${c.unidad}` : ''}`;

export default function VistaPreviaAviso({ aviso }: { aviso: DetalleAviso }) {
    const [foto, setFoto] = useState(0);
    const gastos = Number(aviso.gastos_comunes);
    const porCategoria = Object.groupBy(
        aviso.caracteristicas,
        (c) => c.categoria,
    );

    return (
        <article className="space-y-6">
            <div className="space-y-2">
                <div className="aspect-[16/9] overflow-hidden rounded-xl bg-muted">
                    {aviso.fotos[foto] && (
                        <img
                            src={aviso.fotos[foto]}
                            alt={`Foto ${foto + 1} de ${aviso.titulo}`}
                            className="size-full object-cover"
                        />
                    )}
                </div>
                <div className="flex gap-2 overflow-x-auto">
                    {aviso.fotos.map((url, i) => (
                        <button
                            key={url}
                            type="button"
                            onClick={() => setFoto(i)}
                            aria-label={`Ver foto ${i + 1}`}
                            className={cn(
                                'size-16 shrink-0 overflow-hidden rounded-md border-2',
                                i === foto
                                    ? 'border-brand-amber'
                                    : 'border-transparent',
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
            </div>

            <div className="space-y-2">
                <p className="text-sm font-medium text-muted-foreground uppercase">
                    {aviso.tipo} · {textoDe(TIPOS_OPERACION, aviso.operacion)}
                </p>
                <h2 className="text-2xl font-bold">{aviso.titulo}</h2>
                <p className="text-2xl font-bold text-brand-amber">
                    {precioLegible(aviso.precio, aviso.moneda)}
                    {aviso.operacion !== 'venta' && (
                        <span className="text-base font-normal text-muted-foreground">
                            {' '}
                            / mes
                        </span>
                    )}
                </p>
                {gastos > 0 && (
                    <p className="text-sm text-muted-foreground">
                        Gastos comunes aprox. ${gastos.toLocaleString('es-CL')}
                    </p>
                )}
                <ul className="flex flex-wrap gap-x-6 gap-y-1 pt-1 text-sm text-muted-foreground">
                    <li className="flex items-center gap-1.5">
                        <MapPin className="size-4" />
                        {aviso.comuna}, {aviso.region}
                    </li>
                    <li className="flex items-center gap-1.5">
                        <Ruler className="size-4" />
                        {Number(aviso.superficie_total_m2).toLocaleString(
                            'es-CL',
                        )}{' '}
                        m² totales
                        {aviso.superficie_util_m2 &&
                            ` · ${Number(aviso.superficie_util_m2).toLocaleString('es-CL')} m² útiles`}
                    </li>
                </ul>
            </div>

            {/* Lo que solo ve el revisor. */}
            <div className="space-y-1 rounded-lg border border-dashed p-3 text-sm">
                <p className="flex items-center gap-1.5 font-medium text-muted-foreground">
                    <EyeOff className="size-4" /> Solo lo ves tú (no sale en la
                    vitrina)
                </p>
                <p>
                    Dirección: {aviso.direccion}
                    {aviso.mostrar_direccion_exacta
                        ? ' (el corredor autorizó mostrarla)'
                        : ' (en la vitrina se verá solo la comuna)'}
                </p>
                {aviso.corredor && (
                    <p className="flex items-center gap-1.5">
                        <UserRound className="size-4" /> Corredor:{' '}
                        {aviso.corredor}
                    </p>
                )}
            </div>

            {aviso.caracteristicas.length > 0 && (
                <section className="space-y-3">
                    <h3 className="font-semibold">Características</h3>
                    {Object.entries(porCategoria).map(([categoria, lista]) => (
                        <div key={categoria}>
                            <p className="mb-1 text-xs font-medium text-muted-foreground uppercase">
                                {categoria}
                            </p>
                            <ul className="grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2 lg:grid-cols-3">
                                {lista?.map((c) => (
                                    <li key={c.nombre}>
                                        {c.nombre}:{' '}
                                        <strong>{valorLegible(c)}</strong>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ))}
                </section>
            )}

            <section className="space-y-2">
                <h3 className="font-semibold">Descripción</h3>
                <p className="text-sm whitespace-pre-line">
                    {aviso.descripcion}
                </p>
            </section>
        </article>
    );
}
