/**
 * Operación (venta o arriendo) y precio con su moneda: la oferta mínima de la tarjeta "Lo esencial".
 * Se guardan en publicaciones_propiedad (PropiedadService::guardarPublicacion).
 * Reglas: lib/propiedades/reglas-publicacion.ts ↔ Requests/Concerns/ReglasPublicacion.php.
 */
import { Input } from '@/components/ui/input';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import type { FormularioPropiedad } from '@/hooks/propiedades/use-formulario-propiedad';
import { montoChileno, TIPOS_OPERACION } from '@/lib/propiedades';
import { Campo, ELEGIDO } from './campos';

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

export default function CamposOferta({
    formulario,
}: {
    formulario: FormularioPropiedad;
}) {
    const { campo, cambiar, data, errors } = formulario;
    const legible = precioLegible(data.precio, data.tipo_moneda_precio);

    return (
        <>
            <Campo id="operacion" label="Operación" error={errors.operacion}>
                <ToggleGroup
                    id="operacion"
                    type="single"
                    variant="outline"
                    className="w-fit flex-wrap"
                    value={data.operacion}
                    onValueChange={(v) => v && cambiar('operacion', v)}
                    aria-invalid={!!errors.operacion}
                >
                    {TIPOS_OPERACION.map((o) => (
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
        </>
    );
}
