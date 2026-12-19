/**
 * "Contactar al corredor" en la ficha pública: nombre, correo, teléfono (opcional), mensaje y
 * la aceptación de compartir los datos. No pide cuenta. Valida igual que StoreConsultaAvisoRequest
 * (lib/vitrina/reglas-consulta.ts) y envía a VitrinaController@consultar.
 * Al enviarse muestra la confirmación en lugar del formulario.
 */
import { useForm } from '@inertiajs/react';
import { CircleCheck, Send } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    limpiarEmail,
    limpiarNombre,
    limpiarTelefono,
} from '@/lib/personas/reglas-propietario';
import {
    consultaInicial,
    MAX_CORREO,
    MAX_MENSAJE,
    MAX_NOMBRE,
    validarConsulta,
} from '@/lib/vitrina/reglas-consulta';
import type { DatosConsulta } from '@/lib/vitrina/reglas-consulta';
import { consultar } from '@/routes/vitrina';

export default function FormularioConsulta({
    slug,
    titulo,
}: {
    slug: string;
    titulo: string;
}) {
    const form = useForm<DatosConsulta>(consultaInicial(titulo));
    const [enviada, setEnviada] = useState(false);

    const cambiar = <K extends keyof DatosConsulta>(
        campo: K,
        valor: DatosConsulta[K],
    ) => {
        form.setData((datos) => ({ ...datos, [campo]: valor }));
        form.clearErrors(campo);
    };

    const enviar = (e: React.FormEvent) => {
        e.preventDefault();
        const errores = validarConsulta(form.data);

        if (Object.keys(errores).length > 0) {
            form.setError(errores);

            return;
        }

        form.post(consultar.url(slug), {
            preserveScroll: true,
            onSuccess: () => setEnviada(true),
        });
    };

    if (enviada) {
        return (
            <div className="flex flex-col items-center gap-2 rounded-xl border bg-card p-6 text-center">
                <CircleCheck className="size-10 text-emerald-600" />
                <p className="font-semibold">¡Consulta enviada!</p>
                <p className="text-sm text-muted-foreground">
                    El corredor te responderá a {form.data.correo}.
                </p>
            </div>
        );
    }

    return (
        <form
            onSubmit={enviar}
            noValidate
            className="space-y-3 rounded-xl border bg-card p-5"
        >
            <div>
                <p className="font-semibold">Contactar al corredor</p>
                <p className="text-sm text-muted-foreground">
                    Déjale tus datos y te responderá a la brevedad.
                </p>
            </div>

            <div className="grid gap-1.5">
                <Label htmlFor="nombre">Nombre</Label>
                <Input
                    id="nombre"
                    value={form.data.nombre}
                    maxLength={MAX_NOMBRE}
                    autoComplete="name"
                    onChange={(e) =>
                        cambiar('nombre', limpiarNombre(e.target.value, false))
                    }
                    aria-invalid={!!form.errors.nombre}
                />
                <InputError message={form.errors.nombre} />
            </div>

            <div className="grid gap-1.5">
                <Label htmlFor="correo">Correo</Label>
                <Input
                    id="correo"
                    type="email"
                    value={form.data.correo}
                    maxLength={MAX_CORREO}
                    autoComplete="email"
                    placeholder="nombre@correo.cl"
                    onChange={(e) =>
                        cambiar('correo', limpiarEmail(e.target.value))
                    }
                    aria-invalid={!!form.errors.correo}
                />
                <InputError message={form.errors.correo} />
            </div>

            <div className="grid gap-1.5">
                <Label htmlFor="telefono">
                    Teléfono{' '}
                    <span className="font-normal text-muted-foreground">
                        (opcional)
                    </span>
                </Label>
                <Input
                    id="telefono"
                    type="tel"
                    value={form.data.telefono}
                    autoComplete="tel"
                    placeholder="+56912345678"
                    onChange={(e) =>
                        cambiar('telefono', limpiarTelefono(e.target.value))
                    }
                    aria-invalid={!!form.errors.telefono}
                />
                <InputError message={form.errors.telefono} />
            </div>

            <div className="grid gap-1.5">
                <Label htmlFor="mensaje">Mensaje</Label>
                <textarea
                    id="mensaje"
                    rows={4}
                    value={form.data.mensaje}
                    maxLength={MAX_MENSAJE}
                    onChange={(e) => cambiar('mensaje', e.target.value)}
                    aria-invalid={!!form.errors.mensaje}
                    className="rounded-md border bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-2 focus-visible:ring-ring aria-invalid:border-destructive"
                />
                <InputError message={form.errors.mensaje} />
            </div>

            <div className="grid gap-1">
                <Label className="flex items-start gap-2 text-sm font-normal">
                    <Checkbox
                        checked={form.data.acepta}
                        onCheckedChange={(v) => cambiar('acepta', v === true)}
                        className="mt-0.5"
                    />
                    Acepto compartir mis datos con el corredor para que me
                    contacte por esta propiedad.
                </Label>
                <InputError message={form.errors.acepta} />
            </div>

            <Button type="submit" className="w-full" disabled={form.processing}>
                {form.processing ? <Spinner /> : <Send className="size-4" />}
                Enviar consulta
            </Button>
        </form>
    );
}
