/**
 * Filas de seguros o servicios básicos del paso 3 de "Crear inmueble": agregar, quitar y cambiar
 * un campo de una fila. Se validan como el resto: al salir del campo y mientras se corrige uno con
 * error (reglas en lib/propiedades/reglas-legal.ts ↔ Requests/Concerns/ReglasLegal.php).
 * Lo usa use-formulario-propiedad.ts.
 */
import type { InertiaFormProps } from '@inertiajs/react';
import { SEGURO_VACIO, SERVICIO_VACIO, validarLegal } from '@/lib/propiedades';
import type {
    CampoPropiedad,
    ErroresPropiedad,
    PropiedadForm,
    SeguroForm,
    ServicioForm,
} from '@/lib/propiedades';

type Lista = 'seguros' | 'servicios';
type FilaDe<L extends Lista> = L extends 'seguros' ? SeguroForm : ServicioForm;

const FILA_VACIA = { seguros: SEGURO_VACIO, servicios: SERVICIO_VACIO };

export function filasLegales<L extends Lista>(
    form: InertiaFormProps<PropiedadForm>,
    lista: L,
    ponerError: (clave: string, error: string | undefined) => void,
) {
    const { data } = form;
    const errors = form.errors as ErroresPropiedad;
    const revalidar = (datos: PropiedadForm, clave: string) =>
        ponerError(clave, validarLegal(datos.seguros, datos.servicios)[clave]);

    return {
        filas: data[lista] as FilaDe<L>[],
        agregar: () =>
            form.setData((previo) => ({
                ...previo,
                [lista]: [...previo[lista], { ...FILA_VACIA[lista] }],
            })),
        quitar: (i: number) => {
            form.setData((previo) => ({
                ...previo,
                [lista]: previo[lista].filter((_, j) => j !== i),
            }));
            // Al quitar una fila las siguientes cambian de número: sus errores ya no calzan.
            form.clearErrors(
                ...(Object.keys(errors).filter((c) =>
                    c.startsWith(`${lista}.`),
                ) as CampoPropiedad[]),
            );
        },
        cambiar: (i: number, campo: keyof FilaDe<L>, valor: string) => {
            const nuevos = {
                ...data,
                [lista]: data[lista].map((f, j) =>
                    j === i ? { ...f, [campo]: valor } : f,
                ),
            };
            form.setData(nuevos);

            const clave = `${lista}.${i}.${String(campo)}`;

            if (errors[clave]) {
                revalidar(nuevos, clave);
            }
        },
        validar: (i: number, campo: keyof FilaDe<L>) =>
            revalidar(data, `${lista}.${i}.${String(campo)}`),
        /** Error de un campo de una fila ("seguros.0.moneda"). */
        error: (i: number, campo: keyof FilaDe<L>) =>
            errors[`${lista}.${i}.${String(campo)}`],
    };
}

export type FilasLegales<L extends Lista> = ReturnType<typeof filasLegales<L>>;
