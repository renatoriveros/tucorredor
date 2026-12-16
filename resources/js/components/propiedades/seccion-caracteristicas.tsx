/**
 * Sección "Características": una entrada por cada fila activa de catalogo_caracteristicas,
 * agrupadas por categoría. Se guardan en propiedad_caracteristicas solo las que se completan.
 */
import { useMemo } from 'react';
import { Input } from '@/components/ui/input';
import type { FormularioPropiedad } from '@/hooks/propiedades/use-formulario-propiedad';
import { LIMITES } from '@/lib/propiedades';
import type { Caracteristica } from '@/lib/propiedades';
import { Campo, Seccion, selectClass } from './campos';

type Props = {
    formulario: FormularioPropiedad;
    caracteristicas: Caracteristica[];
};

const NOMBRES_CATEGORIA: Record<string, string> = {
    distribucion: 'Distribución',
    equipamiento: 'Equipamiento',
    seguridad: 'Seguridad',
    reglas: 'Reglas',
};

/** Cómo se escribe cada tipo de dato: teclado en el celular, largo máximo y ejemplo. */
const ENTRADA_POR_TIPO = {
    entero: { inputMode: 'numeric', maxLength: 2, placeholder: '0' },
    decimal: { inputMode: 'decimal', maxLength: 10, placeholder: '0.0' },
    texto: {
        inputMode: 'text',
        maxLength: LIMITES.caracteristica_texto,
        placeholder: '',
    },
} as const;

function Control({
    c,
    formulario,
}: {
    c: Caracteristica;
    formulario: FormularioPropiedad;
}) {
    const props = formulario.caracteristica(c);

    if (c.tipo_dato === 'booleano') {
        return (
            <select {...props} className={selectClass}>
                <option value="">Sin especificar</option>
                <option value="si">Sí</option>
                <option value="no">No</option>
            </select>
        );
    }

    return <Input {...props} {...ENTRADA_POR_TIPO[c.tipo_dato]} />;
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

        return [...grupos.entries()];
    }, [caracteristicas]);

    return (
        <Seccion
            titulo="Características"
            descripcion="Completa solo las que apliquen: las vacías no se guardan."
        >
            {porCategoria.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    No hay características activas en el catálogo.
                </p>
            )}

            <div className="space-y-5">
                {porCategoria.map(([categoria, lista]) => (
                    <div key={categoria} className="space-y-3">
                        <h4 className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                            {NOMBRES_CATEGORIA[categoria] ?? categoria}
                        </h4>
                        <div className="grid gap-4 sm:grid-cols-2 md:grid-cols-4">
                            {lista.map((c) => (
                                <Campo
                                    key={c.id}
                                    id={`caracteristica-${c.id}`}
                                    label={
                                        c.unidad_medida
                                            ? `${c.nombre} (${c.unidad_medida})`
                                            : c.nombre
                                    }
                                    error={
                                        formulario.errors[
                                            `caracteristicas.${c.id}`
                                        ]
                                    }
                                >
                                    <Control c={c} formulario={formulario} />
                                </Campo>
                            ))}
                        </div>
                    </div>
                ))}
            </div>
        </Seccion>
    );
}
