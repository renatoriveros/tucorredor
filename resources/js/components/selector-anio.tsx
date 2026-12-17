/**
 * Selector de año, al estilo del calendario del campo de fecha: un botón que abre una grilla de
 * 12 años con flechas para ir a los anteriores o siguientes. Solo deja elegir años entre
 * `minimo` y `maximo`, así que no se puede escribir un año inválido.
 * Lo usa "Año de construcción" (components/propiedades/seccion-datos-propiedad.tsx).
 */
import { CalendarDays, ChevronLeft, ChevronRight } from 'lucide-react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

const POR_PAGINA = 12;

type Props = {
    id: string;
    /** Año elegido como texto ('' = ninguno), igual que el resto del formulario. */
    valor: string;
    onCambiar: (anio: string) => void;
    minimo: number;
    maximo: number;
    placeholder?: string;
    /** Muestra "Quitar año" para dejar el campo vacío. */
    opcional?: boolean;
    'aria-invalid'?: boolean;
    'aria-describedby'?: string;
};

export default function SelectorAnio({
    id,
    valor,
    onCambiar,
    minimo,
    maximo,
    placeholder = 'Elige el año',
    opcional = false,
    ...aria
}: Props) {
    const anioActual = new Date().getFullYear();

    // Las páginas se cuentan desde el máximo hacia atrás, así la primera termina en el último año válido.
    const inicioDePagina = (anio: number) =>
        maximo -
        (Math.floor((maximo - anio) / POR_PAGINA) + 1) * POR_PAGINA +
        1;
    const referencia =
        valor !== '' ? Number(valor) : Math.min(anioActual, maximo);
    const [inicio, setInicio] = useState(() => inicioDePagina(referencia));

    const anios = Array.from({ length: POR_PAGINA }, (_, i) => inicio + i);
    const desde = Math.max(inicio, minimo);
    const hasta = Math.min(inicio + POR_PAGINA - 1, maximo);

    return (
        <DropdownMenu
            // Al abrir, se muestra la página del año elegido (o del actual).
            onOpenChange={(abierto) =>
                abierto && setInicio(inicioDePagina(referencia))
            }
        >
            <DropdownMenuTrigger asChild>
                <Button
                    id={id}
                    type="button"
                    variant="outline"
                    className={cn(
                        'w-full justify-between px-3 font-normal aria-invalid:border-destructive',
                        valor === '' && 'text-muted-foreground',
                    )}
                    {...aria}
                >
                    {valor !== '' ? valor : placeholder}
                    <CalendarDays className="text-muted-foreground" />
                </Button>
            </DropdownMenuTrigger>

            <DropdownMenuContent align="start" className="w-64 p-2">
                <div className="mb-2 flex items-center justify-between">
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        aria-label="Años anteriores"
                        disabled={inicio <= minimo}
                        onClick={() => setInicio(inicio - POR_PAGINA)}
                    >
                        <ChevronLeft />
                    </Button>
                    <span className="text-sm font-medium tabular-nums">
                        {desde} – {hasta}
                    </span>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        aria-label="Años siguientes"
                        disabled={inicio + POR_PAGINA > maximo}
                        onClick={() => setInicio(inicio + POR_PAGINA)}
                    >
                        <ChevronRight />
                    </Button>
                </div>

                <div className="grid grid-cols-4 gap-1">
                    {anios.map((anio) =>
                        anio < minimo || anio > maximo ? (
                            <span key={anio} />
                        ) : (
                            <DropdownMenuItem
                                key={anio}
                                onSelect={() => onCambiar(String(anio))}
                                className={cn(
                                    'justify-center tabular-nums',
                                    String(anio) === valor &&
                                        'bg-brand-amber font-semibold text-white focus:bg-brand-amber focus:text-white',
                                    anio === anioActual &&
                                        String(anio) !== valor &&
                                        'ring-1 ring-brand-amber/60',
                                )}
                            >
                                {anio}
                            </DropdownMenuItem>
                        ),
                    )}
                </div>

                {opcional && valor !== '' && (
                    <>
                        <DropdownMenuSeparator />
                        <DropdownMenuItem
                            onSelect={() => onCambiar('')}
                            className="justify-center text-muted-foreground"
                        >
                            Quitar año
                        </DropdownMenuItem>
                    </>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
