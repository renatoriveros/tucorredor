/**
 * Sección "Operación y precio" de "Crear propiedad": la oferta (venta o arriendo, precio y aviso).
 * Se guarda en publicaciones_propiedad, en la misma transacción que la propiedad, como borrador
 * o en revisión si se marca "Enviar a revisión" (PropiedadService / PropiedadEdicionService).
 * Nunca se publica directo: sale en la vitrina cuando un Administrador lo aprueba. Al editar
 * explica qué pasará según el estado del aviso (aviso.estado).
 * Reglas: lib/propiedades/reglas-publicacion.ts ↔ Requests/Concerns/ReglasPublicacion.php.
 */
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import type {
    EstadoAviso,
    FormularioPropiedad,
} from '@/hooks/propiedades/use-formulario-propiedad';
import {
    LIMITES_PUBLICACION,
    montoChileno,
    TIPOS_OPERACION,
} from '@/lib/propiedades';
import type { CampoPropiedad } from '@/lib/propiedades';
import { cn } from '@/lib/utils';
import { Campo, ConUnidad, ELEGIDO, Seccion, selectClass } from './campos';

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
    aviso,
}: {
    formulario: FormularioPropiedad;
    /** Solo al editar. */
    aviso?: EstadoAviso;
}) {
    const { campo, cambiar, data, errors } = formulario;
    const legible = precioLegible(data.precio, data.tipo_moneda_precio);
    const enviar = data.enviar_revision === '1';
    const estado = aviso?.estado ?? 'borrador';
    // Desde estos estados el corredor decide si lo envía; los demás se explican con un texto.
    const decide = ['borrador', 'rechazada', 'en_revision'].includes(estado);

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
            descripcion="La oferta de la propiedad. Puedes dejarla como borrador y enviarla a revisión después."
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

                {aviso?.motivo_rechazo && (
                    <p className="rounded-lg bg-destructive/10 p-3 text-sm text-destructive">
                        <strong>El administrador rechazó el aviso:</strong>{' '}
                        {aviso.motivo_rechazo}
                    </p>
                )}

                {decide ? (
                    <div
                        className={cn(
                            'rounded-lg border p-3 transition-colors',
                            enviar && 'border-brand-amber bg-brand-amber/10',
                        )}
                    >
                        {casilla(
                            'enviar_revision',
                            'Enviar a revisión al guardar',
                            enviar
                                ? 'Un administrador lo revisará y, si lo aprueba, saldrá en la vitrina. Necesita al menos una foto.'
                                : 'Quedará como borrador: podrás enviarlo a revisión después.',
                        )}
                    </div>
                ) : (
                    <p className="rounded-lg border p-3 text-sm text-muted-foreground">
                        {estado === 'activa'
                            ? 'El aviso está publicado. El precio y los gastos comunes se actualizan al guardar; si cambias el título, la descripción o las fotos, vuelve a revisión y sale de la vitrina hasta que lo aprueben.'
                            : 'El aviso está cerrado o pausado: estos cambios no lo vuelven a publicar.'}
                    </p>
                )}
            </div>
        </Seccion>
    );
}
