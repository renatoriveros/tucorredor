/**
 * Paso 3 · "Servicios básicos": agua, luz, gas, gasto común, contribuciones y aseo, con el número
 * de cliente y si tienen deuda (tabla servicios_basicos_propiedad), uno por servicio. Opcional.
 * Reglas: reglas-legal.ts ↔ ReglasLegal.php. Filas: hooks/propiedades/filas-legales.ts.
 */
import { Input } from '@/components/ui/input';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import type { FormularioPropiedad } from '@/hooks/propiedades/use-formulario-propiedad';
import {
    ESTADOS_DEUDA,
    filtrarMonto,
    MAX_SERVICIOS,
    montoChileno,
    TIPOS_SERVICIO,
} from '@/lib/propiedades';
import type { ServicioForm } from '@/lib/propiedades';
import { Campo, ConUnidad, ELEGIDO, hayErrorEn, Seccion } from '../campos';
import { BotonAgregar, FilaLegal, ListaOpciones } from './fila-legal';

export default function SeccionServicios({
    formulario,
}: {
    formulario: FormularioPropiedad;
}) {
    const { filas, agregar, quitar, cambiar, validar, error } =
        formulario.servicios;

    const props = (i: number, campo: keyof ServicioForm) => {
        const id = `servicios.${i}.${campo}`;

        return {
            id,
            value: filas[i][campo],
            onBlur: () => validar(i, campo),
            'aria-invalid': !!error(i, campo),
            'aria-describedby': error(i, campo) ? `${id}-error` : undefined,
        };
    };

    return (
        <Seccion
            titulo="Servicios básicos"
            descripcion="Sirve para mostrarle al comprador o arrendatario que la propiedad no tiene deudas."
            plegable
            abierta={formulario.editando}
            conError={hayErrorEn(formulario.errors, ['servicios'])}
        >
            {filas.map((s, i) => {
                const conDeuda =
                    s.estado_deuda === 'pendiente' ||
                    s.estado_deuda === 'en_mora';

                return (
                    <FilaLegal
                        key={i}
                        titulo={`Servicio ${i + 1}`}
                        onQuitar={() => quitar(i)}
                    >
                        <Campo
                            id={`servicios.${i}.tipo_servicio`}
                            label="Servicio"
                            error={error(i, 'tipo_servicio')}
                        >
                            <ListaOpciones
                                {...props(i, 'tipo_servicio')}
                                opciones={TIPOS_SERVICIO}
                                placeholder="Selecciona el servicio"
                                onChange={(e) =>
                                    cambiar(i, 'tipo_servicio', e.target.value)
                                }
                            />
                        </Campo>
                        <Campo
                            id={`servicios.${i}.proveedor_nombre`}
                            label="Empresa o institución"
                            error={error(i, 'proveedor_nombre')}
                        >
                            <Input
                                {...props(i, 'proveedor_nombre')}
                                maxLength={100}
                                placeholder="Aguas Andinas"
                                onChange={(e) =>
                                    cambiar(
                                        i,
                                        'proveedor_nombre',
                                        e.target.value,
                                    )
                                }
                            />
                        </Campo>
                        <Campo
                            id={`servicios.${i}.identificador_cliente`}
                            label="N° de cliente"
                            error={error(i, 'identificador_cliente')}
                        >
                            <Input
                                {...props(i, 'identificador_cliente')}
                                maxLength={100}
                                placeholder="Cuenta 5581290-4"
                                onChange={(e) =>
                                    cambiar(
                                        i,
                                        'identificador_cliente',
                                        e.target.value,
                                    )
                                }
                            />
                        </Campo>
                        <Campo
                            id={`servicios.${i}.estado_deuda`}
                            label="Estado"
                            error={error(i, 'estado_deuda')}
                        >
                            <ToggleGroup
                                id={`servicios.${i}.estado_deuda`}
                                type="single"
                                variant="outline"
                                className="w-fit"
                                value={s.estado_deuda}
                                onValueChange={(v) =>
                                    v && cambiar(i, 'estado_deuda', v)
                                }
                                aria-invalid={!!error(i, 'estado_deuda')}
                            >
                                {ESTADOS_DEUDA.map((o) => (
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
                        {conDeuda && (
                            <Campo
                                id={`servicios.${i}.monto_deuda`}
                                label="Monto de la deuda"
                                error={error(i, 'monto_deuda')}
                            >
                                <ConUnidad unidad="CLP">
                                    <Input
                                        {...props(i, 'monto_deuda')}
                                        value={montoChileno(s.monto_deuda)}
                                        inputMode="numeric"
                                        placeholder="34.500"
                                        className="pr-12"
                                        onChange={(e) =>
                                            cambiar(
                                                i,
                                                'monto_deuda',
                                                filtrarMonto(
                                                    e.target.value,
                                                    'CLP',
                                                ),
                                            )
                                        }
                                    />
                                </ConUnidad>
                            </Campo>
                        )}
                        <Campo
                            id={`servicios.${i}.fecha_vencimiento`}
                            label="Próximo vencimiento"
                            error={error(i, 'fecha_vencimiento')}
                            opcional
                        >
                            <Input
                                {...props(i, 'fecha_vencimiento')}
                                type="date"
                                onChange={(e) =>
                                    cambiar(
                                        i,
                                        'fecha_vencimiento',
                                        e.target.value,
                                    )
                                }
                            />
                        </Campo>
                    </FilaLegal>
                );
            })}

            <BotonAgregar
                texto="Agregar servicio"
                cantidad={filas.length}
                maximo={MAX_SERVICIOS}
                onAgregar={agregar}
            />
        </Seccion>
    );
}
