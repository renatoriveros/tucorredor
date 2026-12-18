/**
 * Filtros de "Ver inmuebles": buscar (título, calle, comuna o rol), tipo, operación y estado del aviso.
 * Cambian la URL (?buscar=&tipo=…) y la lista se recarga desde PropiedadListadoService, que ignora
 * cualquier valor que no esté en sus listas.
 */
import { router } from '@inertiajs/react';
import { Search, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { ESTADOS_PUBLICACION, TIPOS_OPERACION } from '@/lib/propiedades';
import { cn } from '@/lib/utils';
import { selectClass } from '../campos';

export type Filtros = {
    buscar: string;
    tipo: string;
    operacion: string;
    estado: string;
};

/** Espera a que dejen de escribir antes de buscar, para no recargar en cada tecla. */
const ESPERA_BUSQUEDA_MS = 400;

export default function FiltrosPropiedades({
    url,
    filtros,
    tipos,
}: {
    url: string;
    filtros: Filtros;
    tipos: { id: number; nombre: string }[];
}) {
    const [buscar, setBuscar] = useState(filtros.buscar);

    const aplicar = (cambios: Partial<Filtros>) => {
        // Solo los filtros con valor van en la URL; cambiar un filtro vuelve a la página 1.
        const nuevos = Object.fromEntries(
            Object.entries({ ...filtros, ...cambios }).filter(
                ([, v]) => v !== '',
            ),
        );

        router.get(url, nuevos, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    useEffect(() => {
        if (buscar === filtros.buscar) {
            return;
        }

        const espera = setTimeout(
            () => aplicar({ buscar }),
            ESPERA_BUSQUEDA_MS,
        );

        return () => clearTimeout(espera);
        // Solo reacciona a lo que se escribe; aplicar usa los filtros del momento.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [buscar]);

    const hayFiltros =
        Object.values(filtros).some((v) => v !== '') || buscar !== '';

    const select = (
        campo: 'tipo' | 'operacion' | 'estado',
        todos: string,
        opciones: readonly { valor: string; texto: string }[],
    ) => (
        <select
            aria-label={todos}
            value={filtros[campo]}
            onChange={(e) => aplicar({ [campo]: e.target.value })}
            className={cn(selectClass, 'md:w-48')}
        >
            <option value="">{todos}</option>
            {opciones.map((o) => (
                <option key={o.valor} value={o.valor}>
                    {o.texto}
                </option>
            ))}
        </select>
    );

    return (
        <div className="flex flex-col gap-3 rounded-xl border bg-card p-4 md:flex-row md:items-center">
            <div className="relative flex-1">
                <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                <Input
                    type="search"
                    aria-label="Buscar propiedades"
                    placeholder="Buscar por título, calle, comuna o rol"
                    value={buscar}
                    maxLength={100}
                    onChange={(e) => setBuscar(e.target.value)}
                    className="pl-9"
                />
            </div>
            {select(
                'tipo',
                'Todos los tipos',
                tipos.map((t) => ({ valor: String(t.id), texto: t.nombre })),
            )}
            {select('operacion', 'Todas las operaciones', TIPOS_OPERACION)}
            {select('estado', 'Todos los estados', ESTADOS_PUBLICACION)}
            {hayFiltros && (
                <Button
                    type="button"
                    variant="ghost"
                    onClick={() => {
                        setBuscar('');
                        router.get(
                            url,
                            {},
                            { preserveState: true, replace: true },
                        );
                    }}
                >
                    <X className="size-4" />
                    Limpiar
                </Button>
            )}
        </div>
    );
}
