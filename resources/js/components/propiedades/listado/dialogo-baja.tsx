/**
 * Diálogo "Eliminar inmueble": confirma que se da de baja la propiedad y pide un motivo opcional.
 * No borra nada: la propiedad pasa a "Dadas de baja" y sus avisos se cancelan; se puede reactivar.
 *
 * Envía DELETE /{equipo}/corredor/propiedades/{id} (PropiedadController@destroy, valida
 * BajaPropiedadRequest; par en el front: lib/propiedades/reglas-baja.ts). Si la propiedad tiene un
 * contrato vigente o una mesa abierta, el servidor lo rechaza con un aviso.
 */
import { useForm } from '@inertiajs/react';
import { useId } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    MAX_MOTIVO_BAJA,
    MOTIVOS_BAJA,
    validarMotivoBaja,
} from '@/lib/propiedades';
import { cn } from '@/lib/utils';
import { destroy } from '@/routes/corredor/propiedades';

type Props = {
    team: string;
    /** La propiedad a dar de baja; null = diálogo cerrado. */
    propiedad: { id: number; nombre: string } | null;
    onCerrar: () => void;
};

export default function DialogoBaja({ team, propiedad, onCerrar }: Props) {
    const idMotivo = useId();
    const form = useForm({ motivo_baja: '' });

    const cerrar = () => {
        form.reset();
        form.clearErrors();
        onCerrar();
    };

    const confirmar = () => {
        if (!propiedad) {
            return;
        }

        const error = validarMotivoBaja(form.data.motivo_baja);

        if (error) {
            form.setError('motivo_baja', error);

            return;
        }

        form.delete(
            destroy.url({ current_team: team, propiedad: propiedad.id }),
            {
                preserveScroll: true,
                // Si el servidor no la deja dar de baja, avisa con un toast y el diálogo se cierra igual.
                onSuccess: cerrar,
            },
        );
    };

    return (
        <Dialog
            open={propiedad !== null}
            onOpenChange={(abierto) => !abierto && cerrar()}
        >
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>¿Dar de baja este inmueble?</DialogTitle>
                    <DialogDescription>
                        <strong>{propiedad?.nombre}</strong> dejará de verse en
                        tu lista y sus avisos se cancelarán. No se borra nada:
                        el mandato y el historial se conservan, y puedes
                        reactivarla desde «Dadas de baja».
                    </DialogDescription>
                </DialogHeader>

                <div className="grid gap-2">
                    <Label htmlFor={idMotivo}>
                        Motivo{' '}
                        <span className="font-normal text-muted-foreground">
                            (opcional)
                        </span>
                    </Label>
                    <div className="flex flex-wrap gap-2">
                        {MOTIVOS_BAJA.map((motivo) => (
                            <button
                                key={motivo}
                                type="button"
                                onClick={() => {
                                    form.setData('motivo_baja', motivo);
                                    form.clearErrors();
                                }}
                                className={cn(
                                    'rounded-full border px-3 py-1 text-xs transition',
                                    form.data.motivo_baja === motivo
                                        ? 'border-brand-amber bg-brand-amber/10 text-foreground'
                                        : 'text-muted-foreground hover:border-brand-amber/60',
                                )}
                            >
                                {motivo}
                            </button>
                        ))}
                    </div>
                    <Input
                        id={idMotivo}
                        value={form.data.motivo_baja}
                        maxLength={MAX_MOTIVO_BAJA}
                        placeholder="O escribe otro motivo"
                        onChange={(e) => {
                            form.setData('motivo_baja', e.target.value);

                            if (form.errors.motivo_baja) {
                                form.clearErrors();
                            }
                        }}
                        aria-invalid={!!form.errors.motivo_baja}
                    />
                    <InputError message={form.errors.motivo_baja} />
                </div>

                <DialogFooter className="gap-2">
                    <DialogClose asChild>
                        <Button variant="secondary">Cancelar</Button>
                    </DialogClose>
                    <Button
                        variant="destructive"
                        disabled={form.processing}
                        onClick={confirmar}
                    >
                        {form.processing && <Spinner />}
                        Dar de baja
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
