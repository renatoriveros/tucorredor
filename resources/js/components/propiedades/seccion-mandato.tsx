/**
 * Sección "Mandato" de "Crear propiedad": lo que el dueño acordó con el corredor que capta
 * (exclusivo o abierto, comisión, canje con otros corredores y vigencia). El exclusivo exige
 * fecha de término; hay atajos de plazo (lib/propiedades/plazo.ts).
 * Se guarda en mandatos_propiedad (PropiedadService::guardarMandato); reglas en
 * lib/propiedades/reglas.ts ↔ StorePropiedadRequest.
 */
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import type { FormularioPropiedad } from '@/hooks/propiedades/use-formulario-propiedad';
import { LIMITES } from '@/lib/propiedades';
import { describirPlazo, sumarMeses } from '@/lib/propiedades/plazo';
import { cn } from '@/lib/utils';
import { Campo, hayErrorEn, Seccion, selectClass, soloNumeros } from './campos';

/** Campos de esta tarjeta: si alguno tiene error, la tarjeta se abre. */
const CAMPOS = [
    'tipo_mandato',
    'comision_pactada_pct',
    'permite_canje',
    'split_canje_pct',
    'fecha_inicio',
    'fecha_termino',
    'codigo_interno_corredor',
    'notas_confidenciales_llaves',
];

const TIPOS = {
    abierto: 'El dueño puede trabajar también con otros corredores.',
    exclusivo:
        'Solo tú puedes vender o arrendar la propiedad hasta la fecha de término (obligatoria).',
} as const;

const ATAJOS = [
    { meses: 3, texto: '3 meses' },
    { meses: 6, texto: '6 meses' },
    { meses: 12, texto: '1 año' },
];

export default function SeccionMandato({
    formulario,
}: {
    formulario: FormularioPropiedad;
}) {
    const { campo, cambiar, data, errors } = formulario;
    const conCanje = data.permite_canje === '1';
    const exclusivo = data.tipo_mandato === 'exclusivo';
    const plazo = describirPlazo(data.fecha_inicio, data.fecha_termino);

    return (
        <Seccion
            id="seccion-mandato"
            titulo="Mandato"
            descripcion="Lo que acordaste con el dueño. Ya viene con valores por defecto: abierto, 2 % de comisión, canje al 50 % y desde hoy."
            plegable
            abierta={formulario.editando}
            conError={hayErrorEn(errors, CAMPOS)}
        >
            <div className="grid gap-4 md:grid-cols-2">
                <Campo
                    id="tipo_mandato"
                    label="Tipo de mandato"
                    error={errors.tipo_mandato}
                    className="md:col-span-2"
                >
                    <ToggleGroup
                        id="tipo_mandato"
                        type="single"
                        variant="outline"
                        className="w-fit"
                        value={data.tipo_mandato}
                        onValueChange={(v) => v && cambiar('tipo_mandato', v)}
                    >
                        <ToggleGroupItem value="abierto">
                            Abierto
                        </ToggleGroupItem>
                        <ToggleGroupItem value="exclusivo">
                            Exclusivo
                        </ToggleGroupItem>
                    </ToggleGroup>
                    <p className="text-sm text-muted-foreground">
                        {TIPOS[data.tipo_mandato]}
                    </p>
                </Campo>

                <Campo
                    id="comision_pactada_pct"
                    label="Comisión pactada (%)"
                    error={errors.comision_pactada_pct}
                >
                    {/* Selector de números: flechas de 0,5 en 0,5 y no deja escribir letras. */}
                    <Input
                        {...campo('comision_pactada_pct')}
                        type="number"
                        min={0}
                        max={100}
                        step={0.5}
                        onKeyDown={soloNumeros(true)}
                    />
                </Campo>

                <Campo
                    id="codigo_interno_corredor"
                    label="Código interno"
                    opcional
                    error={errors.codigo_interno_corredor}
                >
                    <Input
                        {...campo('codigo_interno_corredor')}
                        maxLength={LIMITES.codigo_interno_corredor}
                        inputMode="numeric"
                        placeholder="Solo números, ej. 1024"
                    />
                </Campo>

                <Campo
                    id="fecha_inicio"
                    label="Inicio del mandato"
                    error={errors.fecha_inicio}
                >
                    <Input {...campo('fecha_inicio')} type="date" />
                </Campo>

                <Campo
                    id="fecha_termino"
                    label="Término del mandato"
                    opcional={!exclusivo}
                    error={errors.fecha_termino}
                >
                    <Input
                        {...campo('fecha_termino')}
                        type="date"
                        min={data.fecha_inicio || undefined}
                        aria-required={exclusivo}
                    />
                    {/* Atajos: el plazo se cuenta desde la fecha de inicio. */}
                    <div className="flex flex-wrap items-center gap-2 text-sm">
                        {ATAJOS.map(({ meses, texto }) => (
                            <Button
                                key={meses}
                                type="button"
                                variant="outline"
                                size="sm"
                                disabled={data.fecha_inicio === ''}
                                onClick={() =>
                                    cambiar(
                                        'fecha_termino',
                                        sumarMeses(data.fecha_inicio, meses),
                                    )
                                }
                            >
                                {texto}
                            </Button>
                        ))}
                        {plazo && (
                            <span className="text-muted-foreground">
                                Plazo: <strong>{plazo}</strong>
                            </span>
                        )}
                    </div>
                </Campo>

                <div className="grid content-start gap-2">
                    <Label className="flex items-center gap-2 font-normal">
                        <Checkbox
                            id="permite_canje"
                            checked={conCanje}
                            onCheckedChange={(v) =>
                                cambiar('permite_canje', v === true ? '1' : '0')
                            }
                        />
                        Permite canje con otros corredores
                    </Label>
                    <p className="text-sm text-muted-foreground">
                        Otro corredor puede traer al cliente y compartir la
                        comisión.
                    </p>
                </div>

                {conCanje && (
                    <Campo
                        id="split_canje_pct"
                        label="Comisión para el otro corredor (%)"
                        error={errors.split_canje_pct}
                    >
                        <Input
                            {...campo('split_canje_pct')}
                            inputMode="decimal"
                        />
                    </Campo>
                )}

                <Campo
                    id="notas_confidenciales_llaves"
                    label="Notas confidenciales (llaves, accesos)"
                    opcional
                    error={errors.notas_confidenciales_llaves}
                    largo={data.notas_confidenciales_llaves.length}
                    limite={LIMITES.notas_confidenciales_llaves}
                    className="md:col-span-2"
                >
                    <textarea
                        {...campo('notas_confidenciales_llaves')}
                        className={cn(selectClass, 'h-auto min-h-20')}
                        maxLength={LIMITES.notas_confidenciales_llaves}
                        rows={3}
                        placeholder="Solo las verás tú. Ej.: llaves con el conserje, torre B. (sin % = !)"
                    />
                </Campo>
            </div>
        </Seccion>
    );
}
