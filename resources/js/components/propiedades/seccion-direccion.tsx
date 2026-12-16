/**
 * Sección "Dirección": tabla direcciones.
 * La región no se guarda como columna: se elige para filtrar las comunas (comunas.id_region).
 */
import { useMemo } from 'react';
import { Input } from '@/components/ui/input';
import type { FormularioPropiedad } from '@/hooks/propiedades/use-formulario-propiedad';
import { LIMITES } from '@/lib/propiedades';
import type { OpcionesPropiedad } from '@/lib/propiedades';
import { Campo, Seccion, Selector } from './campos';

type Props = {
    formulario: FormularioPropiedad;
    regiones: OpcionesPropiedad['regiones'];
    comunas: OpcionesPropiedad['comunas'];
};

/** Campos de texto libre de la dirección: nombre, etiqueta, ancho y ejemplo. */
const TEXTOS = [
    {
        nombre: 'calle',
        label: 'Calle',
        ancho: 'md:col-span-4',
        ejemplo: 'Av. Apoquindo',
        requerido: true,
    },
    {
        nombre: 'numero',
        label: 'Número',
        ancho: 'md:col-span-2',
        ejemplo: '4700 o S/N',
        requerido: true,
    },
    {
        nombre: 'depto_casa_oficina',
        label: 'Depto / casa / oficina',
        ancho: 'md:col-span-2',
        ejemplo: 'Depto. 111',
    },
    {
        nombre: 'villa_condominio',
        label: 'Villa / condominio',
        ancho: 'md:col-span-2',
        ejemplo: '',
    },
] as const;

export default function SeccionDireccion({
    formulario,
    regiones,
    comunas,
}: Props) {
    const { campo, errors, data } = formulario;

    const comunasDeRegion = useMemo(
        () => comunas.filter((c) => String(c.id_region) === data.id_region),
        [comunas, data.id_region],
    );

    return (
        <Seccion titulo="Dirección">
            <div className="grid gap-4 md:grid-cols-6">
                <Campo
                    id="id_region"
                    label="Región"
                    error={errors.id_region}
                    className="md:col-span-3"
                >
                    <Selector
                        {...campo('id_region')}
                        aria-required
                        opciones={regiones}
                        placeholder="Selecciona una región"
                        sinOpciones="No hay regiones activas"
                        etiqueta={(r) => `${r.numero} · ${r.nombre}`}
                    />
                </Campo>

                <Campo
                    id="id_comuna"
                    label="Comuna"
                    error={errors.id_comuna}
                    className="md:col-span-3"
                >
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

                {TEXTOS.map((t) => (
                    <Campo
                        key={t.nombre}
                        id={t.nombre}
                        label={t.label}
                        error={errors[t.nombre]}
                        opcional={!('requerido' in t)}
                        largo={data[t.nombre].length}
                        limite={LIMITES[t.nombre]}
                        className={t.ancho}
                    >
                        <Input
                            {...campo(t.nombre)}
                            maxLength={LIMITES[t.nombre]}
                            aria-required={'requerido' in t}
                            placeholder={t.ejemplo}
                        />
                    </Campo>
                ))}

                <Campo
                    id="codigo_postal"
                    label="Código postal"
                    error={errors.codigo_postal}
                    opcional
                    className="md:col-span-2"
                >
                    <Input
                        {...campo('codigo_postal')}
                        inputMode="numeric"
                        maxLength={LIMITES.codigo_postal}
                        placeholder="7550000"
                    />
                </Campo>

                <Campo
                    id="referencia"
                    label="Referencia"
                    error={errors.referencia}
                    opcional
                    largo={data.referencia.length}
                    limite={LIMITES.referencia}
                    className="md:col-span-6"
                >
                    <Input
                        {...campo('referencia')}
                        maxLength={LIMITES.referencia}
                        placeholder="Frente al metro, esquina…"
                    />
                </Campo>

                <Campo
                    id="latitud"
                    label="Latitud"
                    error={errors.latitud}
                    opcional
                    className="md:col-span-3"
                >
                    <Input
                        {...campo('latitud')}
                        inputMode="decimal"
                        maxLength={13}
                        placeholder="-33.4489"
                    />
                </Campo>

                <Campo
                    id="longitud"
                    label="Longitud"
                    error={errors.longitud}
                    opcional
                    className="md:col-span-3"
                >
                    <Input
                        {...campo('longitud')}
                        inputMode="decimal"
                        maxLength={14}
                        placeholder="-70.6693"
                    />
                </Campo>
            </div>
        </Seccion>
    );
}
