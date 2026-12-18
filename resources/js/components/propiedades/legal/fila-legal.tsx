/**
 * Piezas comunes de las listas del paso 3 (seguros y servicios): la tarjeta de cada fila con su
 * título y botón "Quitar", el botón "Agregar" y una lista de opciones simple.
 */
import { Plus, Trash2 } from 'lucide-react';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { selectClass } from '../campos';

export function FilaLegal({
    titulo,
    onQuitar,
    children,
}: {
    titulo: string;
    onQuitar: () => void;
    children: ReactNode;
}) {
    return (
        <div className="space-y-4 rounded-lg border bg-muted/30 p-4">
            <div className="flex items-center justify-between">
                <h4 className="text-sm font-semibold">{titulo}</h4>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={onQuitar}
                    className="text-muted-foreground hover:text-destructive"
                >
                    <Trash2 className="size-4" />
                    Quitar
                </Button>
            </div>
            <div className="grid gap-4 md:grid-cols-2">{children}</div>
        </div>
    );
}

/** "Agregar seguro (2 de 5)": se deshabilita al llegar al máximo. */
export function BotonAgregar({
    texto,
    cantidad,
    maximo,
    onAgregar,
}: {
    texto: string;
    cantidad: number;
    maximo: number;
    onAgregar: () => void;
}) {
    return (
        <Button
            type="button"
            variant="outline"
            onClick={onAgregar}
            disabled={cantidad >= maximo}
            className="border-dashed"
        >
            <Plus className="size-4" />
            {texto}
            <span className="text-muted-foreground">
                ({cantidad} de {maximo})
            </span>
        </Button>
    );
}

export function ListaOpciones({
    opciones,
    placeholder,
    className,
    ...props
}: Omit<React.ComponentProps<'select'>, 'children'> & {
    opciones: readonly { valor: string; texto: string }[];
    placeholder: string;
}) {
    return (
        <select {...props} className={cn(selectClass, className)}>
            <option value="">{placeholder}</option>
            {opciones.map((o) => (
                <option key={o.valor} value={o.valor}>
                    {o.texto}
                </option>
            ))}
        </select>
    );
}
