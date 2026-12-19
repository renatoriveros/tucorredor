/**
 * Barra superior de la vitrina pública: logo, el enlace "Propiedades" y, a la derecha,
 * "Iniciar sesión" (visitas) o "Ir a mi panel" (quien ya inició sesión).
 * La usa pages/vitrina/index.tsx.
 */
import { Link, usePage } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { dashboard, home, login } from '@/routes';
import { elegir } from '@/routes/perfiles';

export default function BarraVitrina() {
    const { auth, currentTeam } = usePage().props;

    return (
        <header className="sticky top-0 z-20 border-b bg-background/95 backdrop-blur">
            <nav className="mx-auto flex h-16 max-w-6xl items-center gap-6 px-4">
                <Link href={home()} className="flex items-center gap-2">
                    <span className="flex size-8 items-center justify-center rounded-md bg-brand-amber text-sm font-bold text-white">
                        TC
                    </span>
                    <span className="font-bold">TuCorredor</span>
                </Link>

                <Link
                    href={home()}
                    className="text-sm font-medium text-muted-foreground transition hover:text-foreground"
                >
                    Propiedades
                </Link>

                <div className="ml-auto">
                    {auth.user ? (
                        <Button asChild variant="outline" size="sm">
                            <Link
                                href={
                                    currentTeam
                                        ? dashboard(currentTeam.slug)
                                        : elegir()
                                }
                            >
                                Ir a mi panel
                            </Link>
                        </Button>
                    ) : (
                        <Button asChild size="sm">
                            <Link href={login()}>Iniciar sesión</Link>
                        </Button>
                    )}
                </div>
            </nav>
        </header>
    );
}
