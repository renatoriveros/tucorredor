/**
 * Tarjeta plegable "Más datos de la dirección": tabla direcciones (depto, villa, código postal,
 * referencia y coordenadas). Todo opcional: región, comuna, calle y número están en "Lo esencial".
 */
import { Input } from '@/components/ui/input';
import type { FormularioPropiedad } from '@/hooks/propiedades/use-formulario-propiedad';
import { LIMITES } from '@/lib/propiedades';
import { Campo, hayErrorEn, Seccion } from './campos';

type Props = {
    formulario: FormularioPropiedad;
};

/** Campos de esta tarjeta: si alguno tiene error, la tarjeta se abre. */
const CAMPOS = [
    'depto_casa_oficina',
    'villa_condominio',
    'codigo_postal',
    'referencia',
    'latitud',
    'longitud',
];

/** Campos de texto libre de la dirección: nombre, etiqueta, ancho y ejemplo. */
const TEXTOS = [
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

export default function SeccionDireccion({ formulario }: Props) {
    const { campo, errors, data } = formulario;

    return (
        <Seccion
            titulo="Más datos de la dirección"
            descripcion="Depto, villa o condominio, código postal, referencia y coordenadas."
            plegable
            abierta={formulario.editando}
            conError={hayErrorEn(errors, CAMPOS)}
        >
            <div className="grid gap-4 md:grid-cols-6">
                {TEXTOS.map((t) => (
                    <Campo
                        key={t.nombre}
                        id={t.nombre}
                        label={t.label}
                        error={errors[t.nombre]}
                        opcional
                        largo={data[t.nombre].length}
                        limite={LIMITES[t.nombre]}
                        className={t.ancho}
                    >
                        <Input
                            {...campo(t.nombre)}
                            maxLength={LIMITES[t.nombre]}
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
