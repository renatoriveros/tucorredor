/**
 * Tarjeta plegable "Más datos de la propiedad": tabla propiedades (año de construcción, superficie
 * útil y estado: conservación y ocupación). Todo opcional. El propietario, el tipo, el rol y la
 * superficie total están en "Lo esencial" (seccion-esencial.tsx).
 */
import { Input } from '@/components/ui/input';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import type { FormularioPropiedad } from '@/hooks/propiedades/use-formulario-propiedad';
import {
    ANIO_MINIMO,
    anioMaximo,
    ESTADOS_CONSERVACION,
    OCUPACIONES,
} from '@/lib/propiedades';
import type { CampoPropiedad } from '@/lib/propiedades';
import SelectorAnio from '@/components/selector-anio';
import { Campo, ConUnidad, ELEGIDO, hayErrorEn, Seccion } from './campos';

type Props = {
    formulario: FormularioPropiedad;
};

/** Campos de esta tarjeta: si alguno tiene error, la tarjeta se abre. */
const CAMPOS = [
    'anio_construccion',
    'superficie_util_m2',
    'estado_conservacion',
    'estado_ocupacion',
];

/** Botones de una opción opcional: tocar la elegida otra vez la quita (queda "sin informar"). */
function Estado({
    formulario,
    campo,
    label,
    opciones,
}: {
    formulario: FormularioPropiedad;
    campo: Extract<CampoPropiedad, 'estado_conservacion' | 'estado_ocupacion'>;
    label: string;
    opciones: readonly { valor: string; texto: string }[];
}) {
    const { data, errors, cambiar } = formulario;

    return (
        <Campo id={campo} label={label} error={errors[campo]} opcional>
            <ToggleGroup
                id={campo}
                type="single"
                variant="outline"
                className="w-fit flex-wrap"
                value={data[campo]}
                onValueChange={(v) => cambiar(campo, v)}
                aria-invalid={!!errors[campo]}
            >
                {opciones.map((o) => (
                    <ToggleGroupItem
                        key={o.valor}
                        value={o.valor}
                        className={ELEGIDO}
                    >
                        {o.texto}
                    </ToggleGroupItem>
                ))}
            </ToggleGroup>
        </Campo>
    );
}

export default function SeccionDatosPropiedad({ formulario }: Props) {
    const { campo, cambiar, data, errors } = formulario;

    return (
        <Seccion
            titulo="Más datos de la propiedad"
            descripcion="Año de construcción, superficie útil, estado y ocupación."
            plegable
            abierta={formulario.editando}
            conError={hayErrorEn(errors, CAMPOS)}
        >
            <div className="grid gap-4 md:grid-cols-2">
                <Campo
                    id="anio_construccion"
                    label="Año de construcción"
                    error={errors.anio_construccion}
                    opcional
                >
                    <SelectorAnio
                        id="anio_construccion"
                        valor={data.anio_construccion}
                        onCambiar={(anio) => cambiar('anio_construccion', anio)}
                        minimo={ANIO_MINIMO}
                        maximo={anioMaximo()}
                        opcional
                        aria-invalid={!!errors.anio_construccion}
                        aria-describedby={
                            errors.anio_construccion
                                ? 'anio_construccion-error'
                                : undefined
                        }
                    />
                </Campo>

                <Campo
                    id="superficie_util_m2"
                    label="Superficie útil"
                    error={errors.superficie_util_m2}
                    opcional
                >
                    <ConUnidad unidad="m²">
                        <Input
                            {...campo('superficie_util_m2')}
                            inputMode="decimal"
                            maxLength={9}
                            placeholder="68"
                            className="pr-10"
                        />
                    </ConUnidad>
                </Campo>

                <Estado
                    formulario={formulario}
                    campo="estado_conservacion"
                    label="Estado de conservación"
                    opciones={ESTADOS_CONSERVACION}
                />

                <Estado
                    formulario={formulario}
                    campo="estado_ocupacion"
                    label="Ocupación actual"
                    opciones={OCUPACIONES}
                />
            </div>
        </Seccion>
    );
}
