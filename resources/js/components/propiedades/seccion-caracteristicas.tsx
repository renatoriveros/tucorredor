/**
 * Sección "Características": una entrada por cada fila activa de catalogo_caracteristicas.
 * Se agrupan por categoría (una tarjeta cada una) y dentro se ordenan por forma: primero los
 * números, luego las de Sí / No en filas y al final las de varias opciones como chips.
 * Se guardan en propiedad_caracteristicas solo las que se completan.
 * Control de cada una: control-caracteristica.tsx.
 */
import {
    BedDouble,
    Building2,
    ScrollText,
    ShieldCheck,
    Sparkles,
    type LucideIcon,
} from 'lucide-react';
import { useMemo } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import type { FormularioPropiedad } from '@/hooks/propiedades/use-formulario-propiedad';
import type { Caracteristica } from '@/lib/propiedades';
import { cn } from '@/lib/utils';
import { hayErrorEn, Seccion } from './campos';
import ControlCaracteristica, { formaDe } from './control-caracteristica';

type Props = {
    formulario: FormularioPropiedad;
    caracteristicas: Caracteristica[];
};

const CATEGORIAS: Record<string, { nombre: string; icono: LucideIcon }> = {
    distribucion: { nombre: 'Distribución', icono: BedDouble },
    equipamiento: { nombre: 'Equipamiento', icono: Sparkles },
    seguridad: { nombre: 'Seguridad', icono: ShieldCheck },
    edificio: { nombre: 'Edificio o condominio', icono: Building2 },
    reglas: { nombre: 'Reglas', icono: ScrollText },
};

/** "Dormitorios (unidades)" no aporta: la unidad solo se muestra si dice algo (ej. m²). */
const etiqueta = (c: Caracteristica) =>
    c.unidad_medida && c.unidad_medida !== 'unidades'
        ? `${c.nombre} (${c.unidad_medida})`
        : c.nombre;

/** Etiqueta, control y error de una característica; `enFila` pone la etiqueta a la izquierda. */
function Item({
    c,
    formulario,
    enFila = false,
}: {
    c: Caracteristica;
    formulario: FormularioPropiedad;
    enFila?: boolean;
}) {
    const id = `caracteristica-${c.id}`;

    return (
        <div
            className={cn(
                'grid content-start gap-2',
                enFila && 'gap-1 rounded-md border bg-card px-3 py-2',
            )}
        >
            <div
                className={cn(
                    'grid gap-2',
                    enFila && 'flex items-center justify-between gap-3',
                )}
            >
                <Label htmlFor={id} className={cn(enFila && 'font-normal')}>
                    {etiqueta(c)}
                </Label>
                <ControlCaracteristica c={c} formulario={formulario} />
            </div>
            <InputError
                id={`${id}-error`}
                message={formulario.errors[`caracteristicas.${c.id}`]}
            />
        </div>
    );
}

function Categoria({
    categoria,
    lista,
    formulario,
}: {
    categoria: string;
    lista: Caracteristica[];
    formulario: FormularioPropiedad;
}) {
    const { nombre, icono: Icono } = CATEGORIAS[categoria] ?? {
        nombre: categoria,
        icono: Sparkles,
    };
    const de = (...formas: string[]) =>
        lista.filter((c) => formas.includes(formaDe(c)));
    const numeros = de('numero', 'texto');
    const botones = de('botones');

    return (
        <div className="space-y-4 rounded-lg border bg-muted/30 p-4">
            <h4 className="flex items-center gap-2 text-sm font-semibold">
                <span className="flex size-7 items-center justify-center rounded-md bg-brand-amber/10 text-brand-amber">
                    <Icono className="size-4" />
                </span>
                {nombre}
            </h4>

            {numeros.length > 0 && (
                <div className="flex flex-wrap gap-x-6 gap-y-4">
                    {numeros.map((c) => (
                        <Item key={c.id} c={c} formulario={formulario} />
                    ))}
                </div>
            )}

            {botones.length > 0 && (
                <div className="grid gap-2 sm:grid-cols-2">
                    {botones.map((c) => (
                        <Item key={c.id} c={c} formulario={formulario} enFila />
                    ))}
                </div>
            )}

            {de('chips').map((c) => (
                <Item key={c.id} c={c} formulario={formulario} />
            ))}
        </div>
    );
}

export default function SeccionCaracteristicas({
    formulario,
    caracteristicas,
}: Props) {
    const porCategoria = useMemo(() => {
        const grupos = new Map<string, Caracteristica[]>();

        caracteristicas.forEach((c) =>
            grupos.set(c.categoria, [...(grupos.get(c.categoria) ?? []), c]),
        );

        // En el orden de CATEGORIAS; una categoría nueva del catálogo va al final.
        const orden = Object.keys(CATEGORIAS);
        const posicion = (k: string) =>
            orden.includes(k) ? orden.indexOf(k) : orden.length;

        return [...grupos.entries()].sort(
            ([a], [b]) => posicion(a) - posicion(b),
        );
    }, [caracteristicas]);

    return (
        <Seccion
            titulo="Características"
            descripcion="Completa solo las que apliquen: las vacías no se guardan. Para quitar una respuesta, vuelve a tocarla."
            plegable
            abierta={formulario.editando}
            conError={hayErrorEn(formulario.errors, ['caracteristicas'])}
        >
            {porCategoria.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    No hay características activas en el catálogo.
                </p>
            )}

            <div className="space-y-4">
                {porCategoria.map(([categoria, lista]) => (
                    <Categoria
                        key={categoria}
                        categoria={categoria}
                        lista={lista}
                        formulario={formulario}
                    />
                ))}
            </div>
        </Seccion>
    );
}
