/**
 * Sección "Operación y precio" de "Crear propiedad": la oferta (venta o arriendo, precio y aviso).
 * Se guarda en publicaciones_propiedad, en la misma transacción que la propiedad, como borrador
 * o activa si se marca "Publicar ahora" (PropiedadService::guardarPublicacion).
 * Reglas: lib/propiedades/reglas-publicacion.ts ↔ Requests/Concerns/ReglasPublicacion.php.
 */
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import type { FormularioPropiedad } from '@/hooks/propiedades/use-formulario-propiedad';
import { LIMITES_PUBLICACION, montoChileno } from '@/lib/propiedades';
import type { CampoPropiedad } from '@/lib/propiedades';
import { cn } from '@/lib/utils';
import { Campo, ConUnidad, Seccion, selectClass } from './campos';

const OPERACIONES = [
    { valor: 'venta', texto: 'Venta' },
    { valor: 'arriendo', texto: 'Arriendo' },
    {
        valor: 'arriendo_con_opcion_compra',
        texto: 'Arriendo con opción de compra',
    },
];

const ELEGIDO =
    'px-3 data-[state=on]:border-brand-amber data-[state=on]:bg-brand-amber data-[state=on]:text-white';

/** Cómo se verá el precio en el aviso: "$ 650.000" o "UF 5.250,5". */
function precioLegible(precio: string, moneda: 'CLP' | 'UF'): string | null {
    const numero = Number(precio);

    if (precio === '' || !Number.isFinite(numero) || numero <= 0) {
        return null;
    }

    // Si tiene decimales se muestran los dos (UF 5.250,50, no 5.250,5).
    const decimales = Number.isInteger(numero) ? 0 : 2;
    const texto = numero.toLocaleString('es-CL', {
        minimumFractionDigits: decimales,
        maximumFractionDigits: decimales,
    });

    return moneda === 'CLP' ? `$ ${texto}` : `UF ${texto}`;
}

export default function SeccionPublicacion({
    formulario,
}: {
    formulario: FormularioPropiedad;
}) {
    const { campo, cambiar, data, errors } = formulario;
    const legible = precioLegible(data.precio, data.tipo_moneda_precio);
    const publicar = data.publicar_ahora === '1';

    /** Casilla Sí/No guardada como '1' / '0'. */
    const casilla = (nombre: CampoPropiedad, texto: string, ayuda: string) => (
        <div className="grid content-start gap-1">
            <Label className="flex items-center gap-2 font-normal">
                <Checkbox
                    id={nombre}
                    checked={data[nombre] === '1'}
                    onCheckedChange={(v) =>
                        cambiar(nombre, v === true ? '1' : '0')
                    }
                />
                {texto}
            </Label>
            <p className="pl-6 text-sm text-muted-foreground">{ayuda}</p>
        </div>
    );

    return (
        <Seccion
            id="seccion-publicacion"
            titulo="Operación y precio"
            descripcion="La oferta de la propiedad. Puedes dejarla como borrador y publicarla después."
        >
            <div className="grid gap-4 md:grid-cols-2">
                <Campo
                    id="operacion"
                    label="Operación"
                    error={errors.operacion}
                    className="md:col-span-2"
                >
                    <ToggleGroup
                        id="operacion"
                        type="single"
                        variant="outline"
                        className="w-fit flex-wrap"
                        value={data.operacion}
                        onValueChange={(v) => v && cambiar('operacion', v)}
                        aria-invalid={!!errors.operacion}
                    >
                        {OPERACIONES.map((o) => (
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

                <Campo id="precio" label="Precio" error={errors.precio}>
                    <div className="flex gap-2">
                        <ToggleGroup
                            type="single"
                            variant="outline"
                            value={data.tipo_moneda_precio}
                            onValueChange={(v) =>
                                v && cambiar('tipo_moneda_precio', v)
                            }
                            aria-label="Moneda del precio"
                        >
                            <ToggleGroupItem value="UF" className={ELEGIDO}>
                                UF
                            </ToggleGroupItem>
                            <ToggleGroupItem value="CLP" className={ELEGIDO}>
                                $
                            </ToggleGroupItem>
                        </ToggleGroup>
                        <Input
                            {...campo('precio')}
                            value={montoChileno(data.precio)}
                            inputMode="decimal"
                            aria-required
                            placeholder={
                                data.tipo_moneda_precio === 'CLP'
                                    ? '650.000'
                                    : '5.250,50'
                            }
                        />
                    </div>
                    <p className="text-sm text-muted-foreground">
                        {legible
                            ? `Se verá como ${legible}`
                            : data.tipo_moneda_precio === 'CLP'
                              ? 'En pesos, sin decimales.'
                              : 'En UF, hasta 2 decimales (con coma).'}
                    </p>
                </Campo>

                <Campo
                    id="gastos_comunes_referenciales"
                    label="Gastos comunes"
                    opcional
                    error={errors.gastos_comunes_referenciales}
                >
                    <ConUnidad unidad="CLP">
                        <Input
                            {...campo('gastos_comunes_referenciales')}
                            value={montoChileno(
                                data.gastos_comunes_referenciales,
                            )}
                            inputMode="numeric"
                            className="pr-12"
                            placeholder="95.000"
                        />
                    </ConUnidad>
                </Campo>

                <Campo
                    id="titulo"
                    label="Título del aviso"
                    error={errors.titulo}
                    largo={data.titulo.length}
                    limite={LIMITES_PUBLICACION.titulo}
                    className="md:col-span-2"
                >
                    <Input
                        {...campo('titulo')}
                        maxLength={LIMITES_PUBLICACION.titulo}
                        aria-required
                        placeholder="Ej.: Depto 2D2B con terraza a pasos del metro"
                    />
                </Campo>

                <Campo
                    id="descripcion"
                    label="Descripción"
                    error={errors.descripcion}
                    largo={data.descripcion.length}
                    limite={LIMITES_PUBLICACION.descripcion}
                    className="md:col-span-2"
                >
                    <textarea
                        {...campo('descripcion')}
                        className={cn(selectClass, 'h-auto min-h-28')}
                        maxLength={LIMITES_PUBLICACION.descripcion}
                        rows={5}
                        aria-required
                        placeholder="Lo que hace especial a la propiedad: luz, vista, barrio, transporte… (mínimo 30 caracteres)"
                    />
                </Campo>

                {casilla(
                    'mostrar_direccion_exacta',
                    'Mostrar la dirección exacta en el aviso',
                    'Si no la marcas, el aviso muestra solo la comuna.',
                )}

                <div
                    className={cn(
                        'rounded-lg border p-3 transition-colors',
                        publicar && 'border-brand-amber bg-brand-amber/10',
                    )}
                >
                    {casilla(
                        'publicar_ahora',
                        'Publicar ahora',
                        publicar
                            ? 'Quedará publicada al guardar.'
                            : 'Quedará como borrador: podrás publicarla después.',
                    )}
                </div>
            </div>
        </Seccion>
    );
}
