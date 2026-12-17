/**
 * Plazo del mandato: sumar meses a la fecha de inicio (atajos "3 meses", "6 meses", "1 año") y
 * describir el plazo entre dos fechas ("6 meses y 3 días"). Las fechas van como AAAA-MM-DD,
 * igual que el input de fecha. Lo usa components/propiedades/seccion-mandato.tsx.
 */
const leer = (fecha: string): [number, number, number] =>
    fecha.split('-').map(Number) as [number, number, number];

const diasDelMes = (anio: number, mes: number): number =>
    new Date(anio, mes, 0).getDate();

const escribir = (anio: number, mes: number, dia: number): string =>
    [anio, String(mes).padStart(2, '0'), String(dia).padStart(2, '0')].join(
        '-',
    );

/** "2026-01-31" + 1 mes → "2026-02-28" (si el mes no tiene ese día, queda en el último). */
export function sumarMeses(fecha: string, meses: number): string {
    const [anio, mes, dia] = leer(fecha);
    const total = anio * 12 + (mes - 1) + meses;
    const nuevoAnio = Math.floor(total / 12);
    const nuevoMes = (total % 12) + 1;

    return escribir(
        nuevoAnio,
        nuevoMes,
        Math.min(dia, diasDelMes(nuevoAnio, nuevoMes)),
    );
}

const DIA_MS = 24 * 60 * 60 * 1000;

const plural = (n: number, uno: string, varios: string) =>
    `${n} ${n === 1 ? uno : varios}`;

/** "1 año y 2 meses", "6 meses y 3 días", "20 días". Vacío si las fechas no sirven. */
export function describirPlazo(inicio: string, termino: string): string {
    if (
        !/^\d{4}-\d{2}-\d{2}$/.test(inicio) ||
        !/^\d{4}-\d{2}-\d{2}$/.test(termino) ||
        termino <= inicio
    ) {
        return '';
    }

    const [a1, m1, d1] = leer(inicio);
    const [a2, m2, d2] = leer(termino);
    let meses = (a2 - a1) * 12 + (m2 - m1) - (d2 < d1 ? 1 : 0);

    // Fin de mes: 31-01 → 28-02 es "1 mes", porque es lo que da el atajo de 1 mes.
    if (sumarMeses(inicio, meses + 1) <= termino) {
        meses += 1;
    }

    const [aa, mm, dd] = leer(sumarMeses(inicio, meses));
    const dias = Math.round(
        (Date.UTC(a2, m2 - 1, d2) - Date.UTC(aa, mm - 1, dd)) / DIA_MS,
    );
    const anios = Math.floor(meses / 12);
    meses %= 12;

    const partes = [
        anios > 0 && plural(anios, 'año', 'años'),
        meses > 0 && plural(meses, 'mes', 'meses'),
        dias > 0 && plural(dias, 'día', 'días'),
    ].filter(Boolean);

    return partes.length > 1
        ? `${partes.slice(0, -1).join(', ')} y ${partes.at(-1)}`
        : String(partes[0]);
}
