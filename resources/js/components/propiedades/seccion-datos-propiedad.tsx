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
import BuscadorPropietario from './buscador-propietario';
import { Campo, Seccion, Selector } from './campos';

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
