/**
 * Propietario de la propiedad: se busca por documento exacto (RUT de persona o empresa, o
 * pasaporte) en vez de elegirlo de una lista, así el corredor no ve a todos los dueños.
 *
 * Envía POST /{equipo}/corredor/propietarios/buscar (Corredor/PropietarioController@buscar;
 * valida BuscarPropietarioRequest, par de lib/personas/documento.ts). Según la respuesta:
 *   encontrado → se elige el perfil (si hay uno, queda elegido);
 *   no_existe / sin_perfil → RegistroPropietario permite registrarlo sin salir del formulario;
 *   perfil_inactivo → solo un aviso.
 * El id elegido va al campo id_propietario del formulario. Al editar, `inicial` muestra al dueño
 * actual ya elegido; buscar otro documento lo reemplaza.
 */
import { useHttp } from '@inertiajs/react';
import { CheckCircle2, Circle, Search } from 'lucide-react';
import { useState } from 'react';
import type { KeyboardEvent } from 'react';
import InputError from '@/components/input-error';
import RutInput from '@/components/rut-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import {
    errorDocumento,
    mensajeErrorHttp,
    normalizarPasaporte,
    SIN_CONEXION,
} from '@/lib/personas/documento';
import type { PerfilDueno, TipoDocumento } from '@/lib/personas/documento';
import { cn } from '@/lib/utils';
import { buscar as buscarPropietario } from '@/routes/corredor/propietarios';
import RegistroPropietario from './registro-propietario';

type Estado = 'encontrado' | 'no_existe' | 'sin_perfil' | 'perfil_inactivo';

type Props = {
    team: string;
    /** id_persona_rol elegido ('' si todavía no hay). */
    valor: string;
    onElegir: (idPersonaRol: string) => void;
    /** Error de id_propietario (del front o del servidor). */
    error?: string;
    /** Dueño ya guardado (al editar). */
    inicial?: PerfilDueno | null;
};

export default function BuscadorPropietario({
    team,
    valor,
    onElegir,
    error,
    inicial,
}: Props) {
    const http = useHttp<
        { tipo_documento: TipoDocumento; documento: string },
        { estado: Estado; perfiles: PerfilDueno[] }
    >({ tipo_documento: 'rut', documento: '' });
    const [estado, setEstado] = useState<Estado | null>(
        inicial ? 'encontrado' : null,
    );
    const [resultados, setResultados] = useState<PerfilDueno[]>(
        inicial ? [inicial] : [],
    );
    const [errorBusqueda, setErrorBusqueda] = useState<string>();
    const { tipo_documento: tipo, documento } = http.data;

    // Cualquier cambio en el documento invalida el resultado anterior.
    const reiniciar = () => {
        setEstado(null);
        setResultados([]);
        setErrorBusqueda(undefined);
        onElegir('');
    };

    const mostrar = (perfiles: PerfilDueno[]) => {
        setEstado('encontrado');
        setResultados(perfiles);

        if (perfiles.length === 1) {
            onElegir(String(perfiles[0].id));
        }
    };

    const buscar = () => {
        const mensaje = errorDocumento(tipo, documento);
        reiniciar();

        if (mensaje) {
            setErrorBusqueda(mensaje);

            return;
        }

        http.post(buscarPropietario.url(team), {
            onSuccess: (r) =>
                r.estado === 'encontrado'
                    ? mostrar(r.perfiles)
                    : setEstado(r.estado),
            onError: (e) => setErrorBusqueda(e.documento ?? e.tipo_documento),
            onHttpException: (r) => {
                setErrorBusqueda(mensajeErrorHttp(r.status));

                return false;
            },
            onNetworkError: () => {
                setErrorBusqueda(SIN_CONEXION);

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
            <ToggleGroup
                type="single"
                variant="outline"
                size="sm"
                className="w-fit"
                value={tipo}
                onValueChange={(v) => {
                    if (v) {
                        http.setData({
                            tipo_documento: v as TipoDocumento,
                            documento: '',
                        });
                        reiniciar();
                    }
                }}
                aria-label="Tipo de documento"
            >
                <ToggleGroupItem value="rut">RUT</ToggleGroupItem>
                <ToggleGroupItem value="pasaporte">Pasaporte</ToggleGroupItem>
            </ToggleGroup>

            <div className="flex items-start gap-2">
                <div className="grid flex-1 gap-1">
                    {tipo === 'rut' ? (
                        <RutInput
                            id="rut_propietario"
                            placeholder="RUT del propietario (12.345.678-9)"
                            onValor={(rut) => {
                                http.setData('documento', rut);
                                reiniciar();
                            }}
                            onKeyDown={alPresionarTecla}
                            error={errorBusqueda}
                        />
                    ) : (
                        <>
                            <Input
                                id="rut_propietario"
                                placeholder="Pasaporte del propietario"
                                maxLength={20}
                                autoCapitalize="characters"
                                value={documento}
                                onChange={(e) => {
                                    http.setData(
                                        'documento',
                                        normalizarPasaporte(e.target.value),
                                    );
                                    reiniciar();
                                }}
                                onKeyDown={alPresionarTecla}
                                aria-invalid={!!errorBusqueda}
                            />
                            <InputError message={errorBusqueda} />
                        </>
                    )}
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

            {(estado === 'no_existe' || estado === 'sin_perfil') && (
                <RegistroPropietario
                    key={`${tipo}-${documento}`}
                    team={team}
                    tipo={tipo}
                    documento={documento}
                    existente={estado === 'sin_perfil'}
                    onRegistrado={(perfil) => mostrar([perfil])}
                />
            )}

            {estado === 'perfil_inactivo' && (
                <p className="text-sm text-muted-foreground">
                    El perfil de propietario de esta persona está desactivado.
                    Contacta al administrador de TuCorredor.
                </p>
            )}

            {resultados.length > 0 && (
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
