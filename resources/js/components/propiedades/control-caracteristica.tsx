/**
 * El control de una característica según su tipo_dato: número con flechas (entero/decimal),
 * botones Sí / No (booleano), botones con cada opción (opciones) o texto.
 * Lo usa seccion-caracteristicas.tsx; validación en lib/propiedades/validar-caracteristica.ts ↔
 * StorePropiedadRequest::reglasCaracteristicas().
 */
import { Input } from '@/components/ui/input';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import type { FormularioPropiedad } from '@/hooks/propiedades/use-formulario-propiedad';
import { LIMITES } from '@/lib/propiedades';
import type { Caracteristica } from '@/lib/propiedades';
import { cn } from '@/lib/utils';
import { soloNumeros } from './campos';

/** Cómo se acomoda cada característica en la sección. */
export type Forma = 'numero' | 'botones' | 'chips' | 'texto';

/** Hasta 3 opciones caben como botones pegados (Sí / No / Semiamoblado); más, como chips. */
const MAXIMO_BOTONES = 3;

const SI_NO = [
    { valor: 'si', texto: 'Sí' },
    { valor: 'no', texto: 'No' },
];

/** Números con flechas: enteros de 1 en 1 (0 a 99), decimales de 0,01 en 0,01. */
const NUMERO_POR_TIPO = {
    entero: { min: 0, max: 99, step: 1, placeholder: '0' },
    decimal: { min: 0, max: 999999.99, step: 0.01, placeholder: '0.0' },
} as const;

const opcionesDe = (c: Caracteristica) =>
    c.tipo_dato === 'booleano'
        ? SI_NO
        : (c.opciones ?? []).map((o) => ({ valor: o, texto: o }));

export function formaDe(c: Caracteristica): Forma {
    switch (c.tipo_dato) {
        case 'entero':
        case 'decimal':
            return 'numero';
        case 'texto':
            return 'texto';
        default:
            return opcionesDe(c).length > MAXIMO_BOTONES ? 'chips' : 'botones';
    }
}

/** Estilo del botón elegido: el ámbar de TuCorredor. */
const ELEGIDO =
    'data-[state=on]:border-brand-amber data-[state=on]:bg-brand-amber data-[state=on]:text-white';

export default function ControlCaracteristica({
    c,
    formulario,
}: {
    c: Caracteristica;
    formulario: FormularioPropiedad;
}) {
    const { elegir, ...props } = formulario.caracteristica(c);
    const forma = formaDe(c);

    if (forma === 'numero') {
        const tipo = c.tipo_dato === 'decimal' ? 'decimal' : 'entero';

        return (
            <Input
                {...props}
                {...NUMERO_POR_TIPO[tipo]}
                type="number"
                className="w-24"
                onKeyDown={soloNumeros(tipo === 'decimal')}
            />
        );
    }

    if (forma === 'texto') {
        return <Input {...props} maxLength={LIMITES.caracteristica_texto} />;
    }

    // Botones: tocar el elegido otra vez lo quita (queda "sin especificar" y no se guarda).
    const chips = forma === 'chips';

    return (
        <ToggleGroup
            id={props.id}
            type="single"
            variant={chips ? 'default' : 'outline'}
            size="sm"
            className={cn(chips ? 'flex-wrap gap-2' : 'w-fit')}
            value={props.value}
            onValueChange={elegir}
            aria-label={c.nombre}
            aria-invalid={props['aria-invalid']}
            aria-describedby={props['aria-describedby']}
        >
            {opcionesDe(c).map((o) => (
                <ToggleGroupItem
                    key={o.valor}
                    value={o.valor}
                    className={cn(
                        'px-3',
                        ELEGIDO,
                        chips &&
                            'rounded-full border border-input first:rounded-full last:rounded-full hover:border-brand-amber/60',
                    )}
                >
                    {o.texto}
                </ToggleGroupItem>
            ))}
        </ToggleGroup>
    );
}
