/**
 * El aviso como se verá en la vitrina, para que el Administrador lo revise: fotos, precio, datos,
 * características y descripción. Muestra además lo que el público no ve (dirección exacta si el
 * corredor no la autorizó, y quién es el corredor), marcado como tal.
 * La galería y las características son las mismas de la ficha pública (components/vitrina/).
 * Datos: RevisionPublicacionService::detalle. Página: pages/admin/revisiones/show.tsx.
 */
import { EyeOff, MapPin, Ruler, UserRound } from 'lucide-react';
import { precioLegible, textoDe, TIPOS_OPERACION } from '@/lib/propiedades';
import CaracteristicasAviso from '@/components/vitrina/caracteristicas-aviso';
import type { Caracteristica } from '@/components/vitrina/caracteristicas-aviso';
import GaleriaFotos from '@/components/vitrina/galeria-fotos';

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
    caracteristicas: Caracteristica[];
    historial: {
        resultado: string;
        motivo: string | null;
        revisor: string;
        fecha: string;
    }[];
};

export default function VistaPreviaAviso({ aviso }: { aviso: DetalleAviso }) {
    const gastos = Number(aviso.gastos_comunes);

    return (
        <article className="space-y-6">
            <GaleriaFotos fotos={aviso.fotos} titulo={aviso.titulo} />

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

            <CaracteristicasAviso caracteristicas={aviso.caracteristicas} />

            <section className="space-y-2">
                <h3 className="font-semibold">Descripción</h3>
                <p className="text-sm whitespace-pre-line">
                    {aviso.descripcion}
                </p>
            </section>
        </article>
    );
}
