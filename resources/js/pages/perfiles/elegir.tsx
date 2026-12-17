/**
 * "¿Con qué perfil quieres entrar?": aparece después del login, con una tarjeta por cada perfil
 * activo de la persona. Al hacer clic se envía POST /elegir-perfil (PerfilController@activar)
 * y se entra al dashboard de ese perfil. Usa el mismo diseño del login (AuthLayout, ver app.tsx).
 *
 * Con un solo perfil esta pantalla no se muestra: PerfilController lo deja pasar directo.
 *
 * Botón "Volver": sin perfil elegido cierra la sesión y vuelve al login (ir a /login con la sesión
 * abierta traería de vuelta aquí); si ya había un perfil activo, vuelve al panel sin cerrar sesión.
 */
import { Head, Link, router, usePage } from '@inertiajs/react';
import { ArrowLeft, ChevronRight } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import IconoPerfil from '@/components/perfiles/icono-perfil';
import { Spinner } from '@/components/ui/spinner';
import { dashboard, logout } from '@/routes';
import { activar } from '@/routes/perfiles';
import type { Perfil } from '@/types';

export default function ElegirPerfil({ perfiles }: { perfiles: Perfil[] }) {
    const { errors, perfil } = usePage().props;
    const [eligiendo, setEligiendo] = useState<number | null>(null);

    const elegir = (perfil: Perfil) => {
        router.post(
            activar.url(),
            { id_persona_rol: perfil.id },
            {
                onStart: () => setEligiendo(perfil.id),
                onFinish: () => setEligiendo(null),
            },
        );
    };

    if (perfiles.length === 0) {
        return (
            <>
                <Head title="Sin perfiles activos" />
                <p className="text-center text-sm text-muted-foreground">
                    Tu cuenta no tiene perfiles activos. Contacta al
                    administrador de TuCorredor para que te asigne uno.
                </p>
                <BotonVolver conPerfil={false} />
            </>
        );
    }

    return (
        <>
            <Head title="Elegir perfil" />

            <div className="grid gap-3">
                {perfiles.map((perfil) => (
                    <button
                        key={perfil.id}
                        type="button"
                        onClick={() => elegir(perfil)}
                        disabled={eligiendo !== null}
                        className="group flex w-full items-center gap-4 rounded-xl border border-border bg-background p-4 text-left transition hover:border-brand-amber hover:shadow-sm focus-visible:ring-2 focus-visible:ring-brand-amber focus-visible:outline-none disabled:opacity-60"
                    >
                        <IconoPerfil vista={perfil.vista} />
                        <span className="grid flex-1 gap-0.5">
                            <span className="font-semibold">
                                {perfil.nombre}
                            </span>
                            <span className="text-sm text-muted-foreground">
                                {perfil.descripcion}
                            </span>
                        </span>
                        {eligiendo === perfil.id ? (
                            <Spinner />
                        ) : (
                            <ChevronRight className="size-5 text-muted-foreground transition group-hover:translate-x-0.5 group-hover:text-brand-amber" />
                        )}
                    </button>
                ))}
            </div>

            <InputError
                message={errors.id_persona_rol}
                className="text-center"
            />

            <BotonVolver conPerfil={perfil !== null} />
        </>
    );
}

function BotonVolver({ conPerfil }: { conPerfil: boolean }) {
    const { currentTeam } = usePage().props;
    const clases =
        'mx-auto inline-flex items-center gap-1.5 text-sm text-muted-foreground transition hover:text-foreground';

    return conPerfil && currentTeam ? (
        <Link href={dashboard(currentTeam.slug)} className={clases}>
            <ArrowLeft className="size-4" />
            Volver al panel
        </Link>
    ) : (
        <Link href={logout()} as="button" className={clases}>
            <ArrowLeft className="size-4" />
            Volver al inicio de sesión
        </Link>
    );
}

ElegirPerfil.layout = {
    title: '¿Con qué perfil quieres entrar?',
    description:
        'Elige con qué rol vas a trabajar en esta sesión. Puedes cambiarlo después desde el menú.',
};
