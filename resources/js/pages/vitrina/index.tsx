/**
 * Portada pública "/" (VitrinaController): barra simple, un filtro (operación, tipo y comuna)
 * y los avisos aprobados en tarjetas. Los filtros viajan en la URL (?operacion=arriendo&comuna=13),
 * así un enlace a una búsqueda se puede compartir. Datos: VitrinaService::buscar.
 */
import { Head, router } from '@inertiajs/react';
import { SearchX, X } from 'lucide-react';
import Paginacion, { type Paginado } from '@/components/paginacion';
import { Button } from '@/components/ui/button';
import BarraVitrina from '@/components/vitrina/barra-vitrina';
import TarjetaAviso from '@/components/vitrina/tarjeta-aviso';
import type { AvisoVitrina } from '@/components/vitrina/tarjeta-aviso';
import { TIPOS_OPERACION } from '@/lib/propiedades';
import { home } from '@/routes';

type Filtros = { operacion: string; tipo: string; comuna: string };
type Opcion = { id: number; nombre: string };

const select =
    'h-10 w-full rounded-md border bg-background px-3 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring';

export default function Vitrina({
    avisos,
    filtros,
    opciones,
}: {
    avisos: Paginado<AvisoVitrina>;
    filtros: Filtros;
    opciones: { tipos: Opcion[]; comunas: Opcion[] };
}) {
    /** Cada cambio busca al tiro y vuelve a la página 1; los vacíos no se ponen en la URL. */
    const filtrar = (cambio: Partial<Filtros>) => {
        const nuevos = Object.fromEntries(
            Object.entries({ ...filtros, ...cambio }).filter(
                ([, v]) => v !== '',
            ),
        );

        router.get(home.url(), nuevos, {
            preserveScroll: true,
            preserveState: true,
        });
    };

    const hayFiltros = Object.values(filtros).some((v) => v !== '');

    return (
        <>
            <Head title="Propiedades en venta y arriendo" />
            <BarraVitrina />

            <main className="mx-auto max-w-6xl space-y-6 px-4 py-8">
                <div>
                    <h1 className="text-2xl font-bold md:text-3xl">
                        Propiedades en venta y arriendo
                    </h1>
                    <p className="text-muted-foreground">
                        Avisos revisados y publicados por corredores.
                    </p>
                </div>

                <div className="grid gap-3 rounded-xl border bg-card p-4 sm:grid-cols-[1fr_1fr_1fr_auto]">
                    <select
                        aria-label="Operación"
                        className={select}
                        value={filtros.operacion}
                        onChange={(e) => filtrar({ operacion: e.target.value })}
                    >
                        <option value="">Venta y arriendo</option>
                        {TIPOS_OPERACION.map((o) => (
                            <option key={o.valor} value={o.valor}>
                                {o.texto}
                            </option>
                        ))}
                    </select>
                    <select
                        aria-label="Tipo de propiedad"
                        className={select}
                        value={filtros.tipo}
                        onChange={(e) => filtrar({ tipo: e.target.value })}
                    >
                        <option value="">Todos los tipos</option>
                        {opciones.tipos.map((t) => (
                            <option key={t.id} value={t.id}>
                                {t.nombre}
                            </option>
                        ))}
                    </select>
                    <select
                        aria-label="Comuna"
                        className={select}
                        value={filtros.comuna}
                        onChange={(e) => filtrar({ comuna: e.target.value })}
                    >
                        <option value="">Todas las comunas</option>
                        {opciones.comunas.map((c) => (
                            <option key={c.id} value={c.id}>
                                {c.nombre}
                            </option>
                        ))}
                    </select>
                    {hayFiltros && (
                        <Button
                            variant="ghost"
                            onClick={() =>
                                filtrar({ operacion: '', tipo: '', comuna: '' })
                            }
                        >
                            <X className="size-4" />
                            Limpiar
                        </Button>
                    )}
                </div>

                <p className="text-sm text-muted-foreground">
                    {avisos.total === 1
                        ? '1 propiedad'
                        : `${avisos.total.toLocaleString('es-CL')} propiedades`}
                </p>

                {avisos.data.length === 0 ? (
                    <div className="flex flex-col items-center gap-3 rounded-xl border border-dashed p-12 text-center">
                        <SearchX className="size-10 text-muted-foreground" />
                        <p className="font-medium">
                            No hay propiedades con estos filtros.
                        </p>
                        <p className="text-sm text-muted-foreground">
                            Prueba con otra comuna u operación.
                        </p>
                    </div>
                ) : (
                    <div className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {avisos.data.map((a) => (
                            <TarjetaAviso key={a.slug ?? a.titulo} aviso={a} />
                        ))}
                    </div>
                )}

                <Paginacion pagina={avisos} nombre="propiedades" />
            </main>
        </>
    );
}
