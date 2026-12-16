/**
 * Sección "Datos de la propiedad": tabla propiedades
 * (propietario, tipo, rol de avalúo, año de construcción y superficies).
 */
import { Input } from '@/components/ui/input';
import type { FormularioPropiedad } from '@/hooks/propiedades/use-formulario-propiedad';
import { ANIO_MINIMO, anioMaximo, LIMITES } from '@/lib/propiedades';
import type { OpcionesPropiedad } from '@/lib/propiedades';
import { Campo, Seccion, Selector } from './campos';

type Props = {
    formulario: FormularioPropiedad;
    propietarios: OpcionesPropiedad['propietarios'];
    tiposPropiedad: OpcionesPropiedad['tiposPropiedad'];
};

export default function SeccionDatosPropiedad({
    formulario,
    propietarios,
    tiposPropiedad,
}: Props) {
    const { campo, errors } = formulario;

    return (
        <Seccion titulo="Datos de la propiedad">
            <div className="grid gap-4 md:grid-cols-2">
                <Campo
                    id="id_propietario"
                    label="Propietario"
                    error={errors.id_propietario}
                >
                    <Selector
                        {...campo('id_propietario')}
                        aria-required
                        opciones={propietarios}
                        placeholder="Selecciona un propietario"
                        sinOpciones="No hay propietarios registrados"
                        etiqueta={(p) =>
                            p.documento
                                ? `${p.nombre} · ${p.documento}`
                                : p.nombre
                        }
                    />
                </Campo>

                <Campo
                    id="id_tipo_propiedad"
                    label="Tipo de propiedad"
                    error={errors.id_tipo_propiedad}
                >
                    <Selector
                        {...campo('id_tipo_propiedad')}
                        aria-required
                        opciones={tiposPropiedad}
                        placeholder="Selecciona un tipo"
                        sinOpciones="No hay tipos de propiedad activos"
                    />
                </Campo>

                <Campo
                    id="rol_avaluo"
                    label="Rol de avalúo (SII)"
                    error={errors.rol_avaluo}
                    opcional
                >
                    <Input
                        {...campo('rol_avaluo')}
                        maxLength={LIMITES.rol_avaluo}
                        placeholder="107-074"
                    />
                </Campo>

                <Campo
                    id="anio_construccion"
                    label="Año de construcción"
                    error={errors.anio_construccion}
                    opcional
                >
                    <Input
                        {...campo('anio_construccion')}
                        inputMode="numeric"
                        maxLength={4}
                        placeholder={`Entre ${ANIO_MINIMO} y ${anioMaximo()}`}
                    />
                </Campo>

                <Campo
                    id="superficie_total_m2"
                    label="Superficie total (m²)"
                    error={errors.superficie_total_m2}
                >
                    <Input
                        {...campo('superficie_total_m2')}
                        inputMode="decimal"
                        maxLength={9}
                        aria-required
                        placeholder="75.50"
                    />
                </Campo>

                <Campo
                    id="superficie_util_m2"
                    label="Superficie útil (m²)"
                    error={errors.superficie_util_m2}
                    opcional
                >
                    <Input
                        {...campo('superficie_util_m2')}
                        inputMode="decimal"
                        maxLength={9}
                        placeholder="68"
                    />
                </Campo>
            </div>
        </Seccion>
    );
}
