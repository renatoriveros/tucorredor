/**
 * Sección "Datos de la propiedad": tabla propiedades
 * (propietario, tipo, rol de avalúo, año de construcción y superficies).
 *
 * El propietario se busca por RUT (buscador-propietario.tsx). El representante no se elige:
 * es el corredor conectado, con su perfil activo (lo asigna PropiedadController al guardar).
 */
import { usePage } from '@inertiajs/react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { FormularioPropiedad } from '@/hooks/propiedades/use-formulario-propiedad';
import { ANIO_MINIMO, anioMaximo, LIMITES } from '@/lib/propiedades';
import type { OpcionesPropiedad } from '@/lib/propiedades';
import SelectorAnio from '@/components/selector-anio';
import BuscadorPropietario from './buscador-propietario';
import { Campo, ConUnidad, Seccion, Selector } from './campos';

type Props = {
    formulario: FormularioPropiedad;
    team: string;
    tiposPropiedad: OpcionesPropiedad['tiposPropiedad'];
};

export default function SeccionDatosPropiedad({
    formulario,
    team,
    tiposPropiedad,
}: Props) {
    const { campo, cambiar, data, errors } = formulario;
    const { auth, perfil } = usePage().props;

    return (
        <Seccion titulo="Datos de la propiedad">
            <div className="grid gap-4 md:grid-cols-2">
                <div className="grid gap-2 md:col-span-2">
                    <Label htmlFor="rut_propietario">Propietario</Label>
                    <BuscadorPropietario
                        team={team}
                        valor={data.id_propietario}
                        onElegir={(id) => cambiar('id_propietario', id)}
                        error={errors.id_propietario}
                    />
                    <p className="text-sm text-muted-foreground">
                        Representante: <strong>{auth.user.name}</strong>
                        {perfil && ` (${perfil.nombre.toLowerCase()})`}. Las
                        propiedades que captas quedan a tu nombre.
                    </p>
                </div>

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
                        inputMode="numeric"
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
                    id="superficie_total_m2"
                    label="Superficie total"
                    error={errors.superficie_total_m2}
                >
                    <ConUnidad unidad="m²">
                        <Input
                            {...campo('superficie_total_m2')}
                            inputMode="decimal"
                            maxLength={9}
                            aria-required
                            placeholder="75.50"
                            className="pr-10"
                        />
                    </ConUnidad>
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
            </div>
        </Seccion>
    );
}
