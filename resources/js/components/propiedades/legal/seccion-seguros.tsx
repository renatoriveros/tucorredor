/**
 * Paso 3 · "Seguros": las pólizas de la propiedad (tabla seguros_propiedad), hasta 5. Opcional.
 * El estado (vigente o vencido) no se pide: lo calcula PropiedadService con las fechas.
 * Reglas: reglas-legal.ts ↔ ReglasLegal.php. Filas: hooks/propiedades/filas-legales.ts.
 */
import { Input } from '@/components/ui/input';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import type { FormularioPropiedad } from '@/hooks/propiedades/use-formulario-propiedad';
import {
    filtrarMonto,
    MAX_SEGUROS,
    montoChileno,
    TIPOS_SEGURO,
} from '@/lib/propiedades';
import type { SeguroForm } from '@/lib/propiedades';
import { Campo, ELEGIDO, hayErrorEn, Seccion } from '../campos';
import { BotonAgregar, FilaLegal, ListaOpciones } from './fila-legal';

export default function SeccionSeguros({
    formulario,
}: {
    formulario: FormularioPropiedad;
}) {
    const { filas, agregar, quitar, cambiar, validar, error } =
        formulario.seguros;

    /** Props comunes de un campo de la fila i: id igual a la clave de error de Laravel. */
    const props = (i: number, campo: keyof SeguroForm) => {
        const id = `seguros.${i}.${campo}`;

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
            titulo="Seguros"
            descripcion="Incendio y sismo, arriendo garantizado o responsabilidad civil. El estado (vigente o vencido) se calcula con las fechas."
            plegable
            abierta={formulario.editando}
            conError={hayErrorEn(formulario.errors, ['seguros'])}
        >
            {filas.map((s, i) => (
                <FilaLegal
                    key={i}
                    titulo={`Seguro ${i + 1}`}
                    onQuitar={() => quitar(i)}
                >
                    <Campo
                        id={`seguros.${i}.tipo_seguro`}
                        label="Tipo de seguro"
                        error={error(i, 'tipo_seguro')}
                    >
                        <ListaOpciones
                            {...props(i, 'tipo_seguro')}
                            opciones={TIPOS_SEGURO}
                            placeholder="Selecciona el tipo"
                            onChange={(e) =>
                                cambiar(i, 'tipo_seguro', e.target.value)
                            }
                        />
                    </Campo>
                    <Campo
                        id={`seguros.${i}.compania_aseguradora`}
                        label="Compañía"
                        error={error(i, 'compania_aseguradora')}
                    >
                        <Input
                            {...props(i, 'compania_aseguradora')}
                            maxLength={100}
                            placeholder="BCI Seguros"
                            onChange={(e) =>
                                cambiar(
                                    i,
                                    'compania_aseguradora',
                                    e.target.value,
                                )
                            }
                        />
                    </Campo>
                    <Campo
                        id={`seguros.${i}.numero_poliza`}
                        label="N° de póliza"
                        error={error(i, 'numero_poliza')}
                    >
                        <Input
                            {...props(i, 'numero_poliza')}
                            maxLength={100}
                            placeholder="POL-INC-889012"
                            onChange={(e) =>
                                cambiar(i, 'numero_poliza', e.target.value)
                            }
                        />
                    </Campo>
                    <Campo
                        id={`seguros.${i}.monto_cobertura`}
                        label="Cobertura"
                        error={error(i, 'monto_cobertura')}
                    >
                        <div className="flex gap-2">
                            <ToggleGroup
                                type="single"
                                variant="outline"
                                aria-label="Moneda de la cobertura"
                                value={s.moneda}
                                onValueChange={(v) =>
                                    v && cambiar(i, 'moneda', v)
                                }
                            >
                                <ToggleGroupItem value="UF" className={ELEGIDO}>
                                    UF
                                </ToggleGroupItem>
                                <ToggleGroupItem
                                    value="CLP"
                                    className={ELEGIDO}
                                >
                                    $
                                </ToggleGroupItem>
                            </ToggleGroup>
                            <Input
                                {...props(i, 'monto_cobertura')}
                                value={montoChileno(s.monto_cobertura)}
                                inputMode="decimal"
                                placeholder={
                                    s.moneda === 'UF' ? '4.500' : '650.000'
                                }
                                onChange={(e) =>
                                    cambiar(
                                        i,
                                        'monto_cobertura',
                                        filtrarMonto(e.target.value, s.moneda),
                                    )
                                }
                            />
                        </div>
                    </Campo>
                    <Campo
                        id={`seguros.${i}.fecha_inicio`}
                        label="Vigente desde"
                        error={error(i, 'fecha_inicio')}
                    >
                        <Input
                            {...props(i, 'fecha_inicio')}
                            type="date"
                            onChange={(e) =>
                                cambiar(i, 'fecha_inicio', e.target.value)
                            }
                        />
                    </Campo>
                    <Campo
                        id={`seguros.${i}.fecha_vencimiento`}
                        label="Vence el"
                        error={error(i, 'fecha_vencimiento')}
                    >
                        <Input
                            {...props(i, 'fecha_vencimiento')}
                            type="date"
                            onChange={(e) =>
                                cambiar(i, 'fecha_vencimiento', e.target.value)
                            }
                        />
                    </Campo>
                </FilaLegal>
            ))}

            <BotonAgregar
                texto="Agregar seguro"
                cantidad={filas.length}
                maximo={MAX_SEGUROS}
                onAgregar={agregar}
            />
        </Seccion>
    );
}
