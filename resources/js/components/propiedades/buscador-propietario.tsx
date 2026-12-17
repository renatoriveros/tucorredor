/**
 * Propietario de la propiedad: se busca por RUT exacto (persona o empresa) en vez de elegirlo
 * de una lista, así el corredor no ve a todos los propietarios de la plataforma.
 *
 * Envía POST /{equipo}/propiedades/buscar-propietario (PropiedadController@buscarPropietario;
 * valida BuscarPropietarioRequest, mismo mensaje que lib/rut.ts). Si la persona tiene varios
 * perfiles (ej. Corredor y Propietario) se elige cuál es el dueño; si tiene uno, queda elegido.
 * El id elegido va al campo id_propietario del formulario.
 */
import { useHttp } from '@inertiajs/react';
import { CheckCircle2, Circle, Search } from 'lucide-react';
import { useState } from 'react';
import type { KeyboardEvent } from 'react';
import InputError from '@/components/input-error';
import RutInput from '@/components/rut-input';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { rutValido } from '@/lib/rut';
import { cn } from '@/lib/utils';
import { buscarPropietario } from '@/routes/corredor/propiedades';

type Encontrado = { id: number; nombre: string; rol: string };

const RUT_INVALIDO =
    'El RUT ingresado no es válido. Revisa el número y el dígito verificador.';

type Props = {
    team: string;
    /** id_persona_rol elegido ('' si todavía no hay). */
    valor: string;
    onElegir: (idPersonaRol: string) => void;
    /** Error de id_propietario (del front o del servidor). */
    error?: string;
};

export default function BuscadorPropietario({
    team,
    valor,
    onElegir,
    error,
}: Props) {
    const http = useHttp<{ rut: string }, { perfiles: Encontrado[] }>({
        rut: '',
    });
    const [resultados, setResultados] = useState<Encontrado[] | null>(null);
    const [errorBusqueda, setErrorBusqueda] = useState<string>();

    const buscar = () => {
        if (!rutValido(http.data.rut)) {
            setErrorBusqueda(RUT_INVALIDO);

            return;
        }

        setErrorBusqueda(undefined);
        setResultados(null);
        onElegir('');

        http.post(buscarPropietario.url(team), {
            onSuccess: ({ perfiles }) => {
                setResultados(perfiles);

                if (perfiles.length === 1) {
                    onElegir(String(perfiles[0].id));
                }
            },
            onError: (errores) => setErrorBusqueda(errores.rut),
            onHttpException: (respuesta) => {
                setErrorBusqueda(
                    respuesta.status === 429
                        ? 'Hiciste muchas búsquedas seguidas. Espera un minuto e inténtalo de nuevo.'
                        : 'No se pudo buscar el propietario. Inténtalo de nuevo.',
                );

                return false;
            },
            onNetworkError: () => {
                setErrorBusqueda(
                    'No hay conexión con el servidor. Revisa tu internet e inténtalo de nuevo.',
                );

                return false;
            },
        }).catch(() => {}); // los errores ya se muestran con los callbacks de arriba
    };

    // Enter busca, en vez de enviar el formulario completo de la propiedad.
    const alPresionarTecla = (e: KeyboardEvent<HTMLInputElement>) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            buscar();
        }
    };

    return (
        <div className="grid gap-3">
            <div className="flex items-start gap-2">
                <div className="grid flex-1 gap-1">
                    <RutInput
                        id="rut_propietario"
                        placeholder="RUT del propietario (12.345.678-9)"
                        onValor={(rut) => {
                            http.setData('rut', rut);
                            setErrorBusqueda(undefined);
                        }}
                        onKeyDown={alPresionarTecla}
                        error={errorBusqueda}
                    />
                </div>
                <Button
                    type="button"
                    variant="outline"
                    onClick={buscar}
                    disabled={http.processing}
                >
                    {http.processing ? <Spinner /> : <Search />}
                    Buscar
                </Button>
            </div>

            {resultados?.length === 0 && (
                <p className="text-sm text-muted-foreground">
                    No encontramos un propietario activo con ese RUT. Pronto
                    podrás registrarlo desde aquí.
                </p>
            )}

            {resultados && resultados.length > 0 && (
                <div
                    className="grid gap-2"
                    role="radiogroup"
                    aria-label="Propietario"
                >
                    {resultados.map((r) => {
                        const elegido = valor === String(r.id);
                        const Icono = elegido ? CheckCircle2 : Circle;

                        return (
                            <button
                                key={r.id}
                                type="button"
                                role="radio"
                                aria-checked={elegido}
                                onClick={() => onElegir(String(r.id))}
                                className={cn(
                                    'flex items-center gap-3 rounded-lg border p-3 text-left text-sm transition',
                                    elegido
                                        ? 'border-brand-amber bg-brand-amber/10'
                                        : 'border-border hover:border-brand-amber/60',
                                )}
                            >
                                <Icono
                                    className={cn(
                                        'size-5 shrink-0',
                                        elegido
                                            ? 'text-brand-amber'
                                            : 'text-muted-foreground',
                                    )}
                                />
                                <span className="font-medium">{r.nombre}</span>
                                <span className="text-muted-foreground">
                                    · {r.rol}
                                </span>
                            </button>
                        );
                    })}
                </div>
            )}

            <InputError id="id_propietario-error" message={error} />
        </div>
    );
}
