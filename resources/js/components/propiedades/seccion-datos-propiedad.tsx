/**
 * Sección "Datos de la propiedad": tabla propiedades
 * (propietario, tipo, rol de avalúo, año de construcción, superficies y estado: conservación y ocupación).
 *
 * El propietario se busca por RUT (buscador-propietario.tsx). El representante no se elige:
 * es el corredor conectado, con su perfil activo (lo asigna PropiedadController al guardar).
 */
import { usePage } from '@inertiajs/react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import type { FormularioPropiedad } from '@/hooks/propiedades/use-formulario-propiedad';
import {
    ANIO_MINIMO,
    anioMaximo,
    ESTADOS_CONSERVACION,
    LIMITES,
    OCUPACIONES,
} from '@/lib/propiedades';
import type { CampoPropiedad, OpcionesPropiedad } from '@/lib/propiedades';
import SelectorAnio from '@/components/selector-anio';
import BuscadorPropietario from './buscador-propietario';
import { Campo, ConUnidad, ELEGIDO, Seccion, Selector } from './campos';

type Props = {
    formulario: FormularioPropiedad;
    team: string;
    tiposPropiedad: OpcionesPropiedad['tiposPropiedad'];
};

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
                        inicial={formulario.propietarioInicial}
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
