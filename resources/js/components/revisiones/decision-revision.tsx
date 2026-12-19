/**
 * Aprobar o rechazar un aviso (Admin/RevisionController@aprobar y @rechazar). Rechazar pide un
 * motivo que el corredor verá para corregir; valida igual que RechazarPublicacionRequest
 * (lib/revisiones/reglas.ts). También muestra el historial de revisiones anteriores del aviso.
 */
import { router, useForm } from '@inertiajs/react';
import { Check, X } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    MAX_MOTIVO_RECHAZO,
    MOTIVOS_RECHAZO,
    validarMotivoRechazo,
} from '@/lib/revisiones/reglas';
import { cn } from '@/lib/utils';
import { aprobar, rechazar } from '@/routes/admin/revisiones';
import type { DetalleAviso } from './vista-previa-aviso';

const fecha = (iso: string) =>
    new Date(iso).toLocaleString('es-CL', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });

export default function DecisionRevision({
    team,
    aviso,
}: {
    team: string;
    aviso: DetalleAviso;
}) {
    const [rechazando, setRechazando] = useState(false);
    const [aprobando, setAprobando] = useState(false);
    const form = useForm({ motivo: '' });
    const ruta = { current_team: team, publicacion: aviso.id };
    const enRevision = aviso.estado === 'en_revision';

    const aprobarAviso = () =>
        router.post(
            aprobar.url(ruta),
            {},
            {
                onStart: () => setAprobando(true),
                onFinish: () => setAprobando(false),
            },
        );

    const rechazarAviso = () => {
        const error = validarMotivoRechazo(form.data.motivo);

        if (error) {
            form.setError('motivo', error);

            return;
        }

        form.post(rechazar.url(ruta));
    };

    return (
        <div className="space-y-4">
            <div className="space-y-3 rounded-xl border bg-card p-4">
                <p className="font-semibold">Tu decisión</p>

                {!enRevision ? (
                    <p className="text-sm text-muted-foreground">
                        Este aviso ya no está en revisión.
                    </p>
                ) : !rechazando ? (
                    <div className="grid gap-2">
                        <Button onClick={aprobarAviso} disabled={aprobando}>
                            {aprobando ? (
                                <Spinner />
                            ) : (
                                <Check className="size-4" />
                            )}
                            Aprobar y publicar
                        </Button>
                        <Button
                            variant="outline"
                            onClick={() => setRechazando(true)}
                        >
                            <X className="size-4" />
                            Rechazar
                        </Button>
                    </div>
                ) : (
                    <div className="grid gap-2">
                        <Label htmlFor="motivo">Motivo del rechazo</Label>
                        <div className="flex flex-wrap gap-1.5">
                            {MOTIVOS_RECHAZO.map((m) => (
                                <button
                                    key={m}
                                    type="button"
                                    onClick={() => {
                                        form.setData('motivo', m);
                                        form.clearErrors();
                                    }}
                                    className={cn(
                                        'rounded-full border px-2.5 py-1 text-left text-xs transition',
                                        form.data.motivo === m
                                            ? 'border-brand-amber bg-brand-amber/10'
                                            : 'text-muted-foreground hover:border-brand-amber/60',
                                    )}
                                >
                                    {m}
                                </button>
                            ))}
                        </div>
                        <textarea
                            id="motivo"
                            rows={4}
                            maxLength={MAX_MOTIVO_RECHAZO}
                            value={form.data.motivo}
                            onChange={(e) => {
                                form.setData('motivo', e.target.value);
                                form.clearErrors();
                            }}
                            placeholder="Qué debe corregir el corredor"
                            aria-invalid={!!form.errors.motivo}
                            className="rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring aria-invalid:border-destructive"
                        />
                        <InputError message={form.errors.motivo} />
                        <div className="flex gap-2">
                            <Button
                                variant="ghost"
                                onClick={() => {
                                    setRechazando(false);
                                    form.reset();
                                    form.clearErrors();
                                }}
                            >
                                Cancelar
                            </Button>
                            <Button
                                variant="destructive"
                                className="flex-1"
                                onClick={rechazarAviso}
                                disabled={form.processing}
                            >
                                {form.processing && <Spinner />}
                                Rechazar aviso
                            </Button>
                        </div>
                    </div>
                )}
            </div>

            {aviso.historial.length > 0 && (
                <div className="space-y-2 rounded-xl border p-4 text-sm">
                    <p className="font-semibold">Revisiones anteriores</p>
                    <ul className="space-y-2">
                        {aviso.historial.map((h) => (
                            <li key={h.fecha + h.resultado}>
                                <span
                                    className={cn(
                                        'font-medium',
                                        h.resultado === 'aprobada'
                                            ? 'text-emerald-700 dark:text-emerald-400'
                                            : 'text-destructive',
                                    )}
                                >
                                    {h.resultado === 'aprobada'
                                        ? 'Aprobado'
                                        : 'Rechazado'}
                                </span>{' '}
                                por {h.revisor} · {fecha(h.fecha)}
                                {h.motivo && (
                                    <span className="block text-muted-foreground">
                                        «{h.motivo}»
                                    </span>
                                )}
                            </li>
                        ))}
                    </ul>
                </div>
            )}
        </div>
    );
}
