/**
 * Tarjeta "Lo esencial": lo mínimo para crear un inmueble rápido. Con esto ya se guarda como borrador;
 * lo demás va en las tarjetas plegables ("Más…") y se completa después. Para enviarlo a revisión
 * se piden además el título, la descripción y al menos una foto.
 *
 * Tablas: propiedades (propietario, tipo, rol de avalúo, superficie total), publicaciones_propiedad
 * (operación y precio) y direcciones (comuna, calle y número; la región solo filtra las comunas).
 * Reglas: lib/propiedades/reglas.ts ↔ StorePropiedadRequest.php.
 */
import { usePage } from '@inertiajs/react';
import { useMemo } from 'react';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { FormularioPropiedad } from '@/hooks/propiedades/use-formulario-propiedad';
import { LIMITES } from '@/lib/propiedades';
import type { OpcionesPropiedad } from '@/lib/propiedades';
import BuscadorPropietario from './buscador-propietario';
import { Campo, ConUnidad, hayErrorEn, Seccion, Selector } from './campos';
import CamposOferta from './campos-oferta';

/** Campos de esta tarjeta: si alguno tiene error, la tarjeta se abre. */
const CAMPOS = [
    'id_propietario',
    'id_tipo_propiedad',
    'rol_avaluo',
    'superficie_total_m2',
    'operacion',
    'tipo_moneda_precio',
    'precio',
    'id_region',
    'id_comuna',
    'calle',
    'numero',
];

type Props = {
    formulario: FormularioPropiedad;
    team: string;
    tiposPropiedad: OpcionesPropiedad['tiposPropiedad'];
    regiones: OpcionesPropiedad['regiones'];
    comunas: OpcionesPropiedad['comunas'];
};

export default function SeccionEsencial({
    formulario,
    team,
    tiposPropiedad,
    regiones,
    comunas,
}: Props) {
    const { campo, cambiar, data, errors } = formulario;
    const { auth, perfil } = usePage().props;

    const comunasDeRegion = useMemo(
        () => comunas.filter((c) => String(c.id_region) === data.id_region),
        [comunas, data.id_region],
    );

    return (
        <Seccion
            id="seccion-esencial"
            titulo="Lo esencial"
            descripcion="Con estos datos ya puedes crear el inmueble. Lo demás está en las tarjetas de abajo («Más») y lo puedes completar después."
            plegable
            conError={hayErrorEn(errors, CAMPOS)}
        >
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
                >
                    <Input
                        {...campo('rol_avaluo')}
                        inputMode="numeric"
                        maxLength={LIMITES.rol_avaluo}
                        aria-required
                        placeholder="107-074"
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

                <div className="hidden md:block" />

                <CamposOferta formulario={formulario} />

                <Campo id="id_region" label="Región" error={errors.id_region}>
                    <Selector
                        {...campo('id_region')}
                        aria-required
                        opciones={regiones}
                        placeholder="Selecciona una región"
                        sinOpciones="No hay regiones activas"
                    />
                </Campo>

                <Campo id="id_comuna" label="Comuna" error={errors.id_comuna}>
                    <Selector
                        {...campo('id_comuna')}
                        aria-required
                        disabled={!data.id_region}
                        opciones={comunasDeRegion}
                        placeholder={
                            data.id_region
                                ? 'Selecciona una comuna'
                                : 'Primero elige una región'
                        }
                        sinOpciones="No hay comunas registradas en esta región"
                    />
                </Campo>

                <Campo
                    id="calle"
                    label="Calle"
                    error={errors.calle}
                    largo={data.calle.length}
                    limite={LIMITES.calle}
                >
                    <Input
                        {...campo('calle')}
                        maxLength={LIMITES.calle}
                        aria-required
                        placeholder="Av. Apoquindo"
                    />
                </Campo>

                <Campo id="numero" label="Número" error={errors.numero}>
                    <Input
                        {...campo('numero')}
                        maxLength={LIMITES.numero}
                        aria-required
                        placeholder="4700 o S/N"
                    />
                </Campo>
            </div>
        </Seccion>
    );
}
