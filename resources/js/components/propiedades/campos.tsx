/**
 * Piezas compartidas por todas las secciones del formulario "Crear propiedad":
 * la tarjeta de cada sección, el contenedor de cada campo y el selector de opciones de la base.
 */
import type { ComponentProps, KeyboardEvent, ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

/** Botón elegido de un ToggleGroup: el ámbar de TuCorredor (operación, moneda, características…). */
export const ELEGIDO =
    'px-3 data-[state=on]:border-brand-amber data-[state=on]:bg-brand-amber data-[state=on]:text-white';

export const selectClass =
    'flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-base shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 aria-invalid:border-destructive aria-invalid:ring-destructive/20 md:text-sm';

/**
 * Para inputs type="number": el navegador deja escribir e, +, - (notación científica) y, en enteros,
 * no tiene sentido el separador decimal. Se bloquean esas teclas.
 */
export function soloNumeros(conDecimales: boolean) {
    const bloqueadas = conDecimales
        ? ['e', 'E', '+', '-']
        : ['e', 'E', '+', '-', '.', ','];

    return (e: KeyboardEvent<HTMLInputElement>) => {
        if (bloqueadas.includes(e.key)) {
            e.preventDefault();
        }
    };
}

/** Tarjeta blanca con título: una por categoría del formulario. */
export function Seccion({
    id,
    titulo,
    descripcion,
    children,
}: {
    id?: string;
    titulo: string;
    descripcion?: string;
    children: ReactNode;
}) {
    return (
        <section
            id={id}
            tabIndex={id ? -1 : undefined}
            aria-labelledby={id ? `${id}-titulo` : undefined}
            className="space-y-4 rounded-xl border bg-card p-6 shadow-xs outline-none"
        >
            <div>
                <h3
                    id={id ? `${id}-titulo` : undefined}
                    className="font-semibold"
                >
                    {titulo}
                </h3>
                {descripcion && (
                    <p className="text-sm text-muted-foreground">
                        {descripcion}
                    </p>
                )}
            </div>
            {children}
        </section>
    );
}

/** Etiqueta + control + mensaje de error. Opcionalmente muestra un contador de caracteres. */
export function Campo({
    id,
    label,
    error,
    opcional = false,
    largo,
    limite,
    className,
    children,
}: {
    id: string;
    label: string;
    error?: string;
    opcional?: boolean;
    largo?: number;
    limite?: number;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={cn('grid content-start gap-2', className)}>
            <div className="flex items-baseline justify-between gap-2">
                <Label htmlFor={id}>
                    {label}
                    {opcional && (
                        <span className="font-normal text-muted-foreground">
                            {' '}
                            (opcional)
                        </span>
                    )}
                </Label>
                {limite !== undefined && (
                    <span
                        className={cn(
                            'text-xs tabular-nums',
                            (largo ?? 0) >= limite
                                ? 'text-destructive'
                                : 'text-muted-foreground',
                        )}
                    >
                        {largo ?? 0}/{limite}
                    </span>
                )}
            </div>
            {children}
            <InputError id={`${id}-error`} message={error} />
        </div>
    );
}

/** Input con la unidad escrita adentro, a la derecha (ej. "m²"). El input necesita className="pr-10". */
export function ConUnidad({
    unidad,
    children,
}: {
    unidad: string;
    children: ReactNode;
}) {
    return (
        <div className="relative">
            {children}
            <span className="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-muted-foreground">
                {unidad}
            </span>
        </div>
    );
}

type OpcionSelector = { id: number; nombre: string };

/**
 * Lista desplegable con opciones que vienen de la base de datos.
 * Si no hay opciones, lo dice en vez de mostrar una lista vacía.
 */
export function Selector<T extends OpcionSelector>({
    opciones,
    placeholder,
    sinOpciones = 'No hay opciones disponibles',
    etiqueta = (o) => o.nombre,
    className,
    disabled,
    ...props
}: Omit<ComponentProps<'select'>, 'children'> & {
    opciones: T[];
    placeholder: string;
    sinOpciones?: string;
    etiqueta?: (opcion: T) => string;
}) {
    const vacio = opciones.length === 0;

    return (
        <select
            {...props}
            disabled={disabled || vacio}
            className={cn(selectClass, className)}
        >
            <option value="" disabled>
                {vacio && !disabled ? sinOpciones : placeholder}
            </option>
            {opciones.map((o) => (
                <option key={o.id} value={o.id}>
                    {etiqueta(o)}
                </option>
            ))}
        </select>
    );
}
