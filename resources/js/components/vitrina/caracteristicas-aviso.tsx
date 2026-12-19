/**
 * Características de un aviso agrupadas por categoría (Distribución, Equipamiento, Seguridad…).
 * La usan la ficha pública (pages/vitrina/show.tsx) y la vista previa del Administrador.
 * Datos: VitrinaService::ficha (catalogo_caracteristicas + propiedad_caracteristicas).
 */
export type Caracteristica = {
    categoria: string;
    nombre: string;
    valor: string;
    unidad: string | null;
};

/** "si"/"no" del catálogo se leen como Sí / No; el resto con su unidad. */
const valorLegible = (c: Caracteristica) =>
    c.valor === 'si'
        ? 'Sí'
        : c.valor === 'no'
          ? 'No'
          : `${c.valor}${c.unidad ? ` ${c.unidad}` : ''}`;

export default function CaracteristicasAviso({
    caracteristicas,
}: {
    caracteristicas: Caracteristica[];
}) {
    if (caracteristicas.length === 0) {
        return null;
    }

    const porCategoria = Object.groupBy(caracteristicas, (c) => c.categoria);

    return (
        <section className="space-y-3">
            <h2 className="text-lg font-semibold">Características</h2>
            {Object.entries(porCategoria).map(([categoria, lista]) => (
                <div key={categoria}>
                    <p className="mb-1 text-xs font-medium text-muted-foreground uppercase">
                        {categoria}
                    </p>
                    <ul className="grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2 lg:grid-cols-3">
                        {lista?.map((c) => (
                            <li key={c.nombre}>
                                {c.nombre}: <strong>{valorLegible(c)}</strong>
                            </li>
                        ))}
                    </ul>
                </div>
            ))}
        </section>
    );
}
