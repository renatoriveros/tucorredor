/**
 * Registrar al dueño desde "Crear propiedad", cuando la búsqueda no encontró un perfil de dueño:
 *   - nadie tiene ese documento → formulario corto (nombre o razón social, teléfono, correo);
 *   - la persona existe pero no es dueña → solo se confirma; su nombre no se muestra (privacidad).
 * Envía POST /{equipo}/corredor/propietarios (Corredor/PropietarioController@store, valida
 * RegistrarPropietarioRequest). Reglas del front: lib/personas/reglas-propietario.ts.
 * Tablas (en el servidor): personas, persona_roles (perfil Ofertante) y contactos.
 */
import { useHttp } from '@inertiajs/react';
import { UserPlus } from 'lucide-react';
import { useState } from 'react';
import type { KeyboardEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    mensajeErrorHttp,
    pareceEmpresa,
    SIN_CONEXION,
} from '@/lib/personas/documento';
import type { PerfilDueno, TipoDocumento } from '@/lib/personas/documento';
import {
    LARGO_MAXIMO,
    limpiarEmail,
    limpiarNombre,
    limpiarTelefono,
    PROPIETARIO_VACIO,
    validarPropietarioNuevo,
} from '@/lib/personas/reglas-propietario';
import type { DatosPropietarioNuevo } from '@/lib/personas/reglas-propietario';
import { store } from '@/routes/corredor/propietarios';
import { Campo } from './campos';

type Props = {
    team: string;
    tipo: TipoDocumento;
    documento: string;
    /** true: la persona ya existe y solo se le agrega el perfil de propietario. */
    existente: boolean;
    onRegistrado: (perfil: PerfilDueno) => void;
};

type CampoTexto = 'nombres' | 'apellidos' | 'telefono' | 'email';

type Errores = Partial<
    Record<keyof DatosPropietarioNuevo | 'documento', string>
>;

export default function RegistroPropietario({
    team,
    tipo,
    documento,
    existente,
    onRegistrado,
}: Props) {
    const http = useHttp<
        DatosPropietarioNuevo & { tipo_documento: string; documento: string },
        { perfil: PerfilDueno }
    >({
        ...PROPIETARIO_VACIO,
        es_empresa: tipo === 'rut' && pareceEmpresa(documento),
        tipo_documento: tipo,
        documento,
    });
    const [errores, setErrores] = useState<Errores>({});
    const [errorGeneral, setErrorGeneral] = useState<string>();
    const { data } = http;

    const cambiar = (
        campo: keyof DatosPropietarioNuevo,
        valor: string | boolean,
    ) => {
        http.setData(campo, valor as never);
        setErrores((e) => ({ ...e, [campo]: undefined }));
    };

    const registrar = () => {
        const locales = existente ? {} : validarPropietarioNuevo(data);
        setErrores(locales);
        setErrorGeneral(undefined);

        if (Object.keys(locales).length > 0) {
            return;
        }

        http.post(store.url(team), {
            onSuccess: ({ perfil }) => onRegistrado(perfil),
            onError: (e) => {
                setErrores(e);
                setErrorGeneral(e.documento ?? e.tipo_documento);
            },
            onHttpException: (r) => {
                setErrorGeneral(mensajeErrorHttp(r.status));

                return false;
            },
            onNetworkError: () => {
                setErrorGeneral(SIN_CONEXION);

                return false;
            },
        }).catch(() => {}); // los errores ya se muestran con los callbacks de arriba
    };

    // Enter registra, en vez de enviar el formulario completo de la propiedad.
    const alPresionarTecla = (e: KeyboardEvent<HTMLDivElement>) => {
        if (e.key === 'Enter' && e.target instanceof HTMLInputElement) {
            e.preventDefault();
            registrar();
        }
    };

    const boton = (
        <Button type="button" onClick={registrar} disabled={http.processing}>
            {http.processing ? <Spinner /> : <UserPlus />}
            Registrar como propietario
        </Button>
    );

    if (existente) {
        return (
            <div className="grid gap-3 rounded-lg border border-dashed p-4 text-sm">
                <p>
                    Esta persona ya está registrada en TuCorredor, pero todavía
                    no es propietaria. Si te confirmó que es la dueña, puedes
                    agregarle el perfil de propietario.
                </p>
                <div>{boton}</div>
                <InputError message={errorGeneral} />
            </div>
        );
    }

    // Cada campo de texto pasa por su filtro: lo no permitido ni siquiera se alcanza a escribir.
    const FILTROS: Record<CampoTexto, (v: string) => string> = {
        nombres: (v) => limpiarNombre(v, data.es_empresa),
        apellidos: (v) => limpiarNombre(v, false),
        telefono: limpiarTelefono,
        email: limpiarEmail,
    };

    const input = (campo: CampoTexto, props = {}) => (
        <Input
            id={`propietario_${campo}`}
            value={data[campo]}
            onChange={(e) => cambiar(campo, FILTROS[campo](e.target.value))}
            aria-invalid={!!errores[campo]}
            {...props}
        />
    );

    // Props de Campo para mostrar el contador "12/50".
    const contador = (campo: CampoTexto) => ({
        largo: data[campo].length,
        limite: LARGO_MAXIMO,
    });

    return (
        <div
            className="grid gap-4 rounded-lg border border-dashed p-4"
            onKeyDown={alPresionarTecla}
        >
            <p className="text-sm text-muted-foreground">
                No hay nadie registrado con ese{' '}
                {tipo === 'rut' ? 'RUT' : 'pasaporte'}. Ingresa sus datos para
                registrarlo como propietario.
            </p>

            {tipo === 'rut' && (
                <Label className="flex items-center gap-2 font-normal">
                    <Checkbox
                        checked={data.es_empresa}
                        onCheckedChange={(v) => {
                            cambiar('es_empresa', v === true);
                            // Una persona no lleva números ni puntos en el nombre.
                            cambiar(
                                'nombres',
                                limpiarNombre(data.nombres, v === true),
                            );
                        }}
                    />
                    Es una empresa
                </Label>
            )}

            <div className="grid gap-4 md:grid-cols-2">
                <Campo
                    id="propietario_nombres"
                    label={data.es_empresa ? 'Razón social' : 'Nombres'}
                    error={errores.nombres}
                    className={data.es_empresa ? 'md:col-span-2' : undefined}
                    {...contador('nombres')}
                >
                    {input('nombres', { maxLength: LARGO_MAXIMO })}
                </Campo>
                {!data.es_empresa && (
                    <Campo
                        id="propietario_apellidos"
                        label="Apellidos"
                        error={errores.apellidos}
                        {...contador('apellidos')}
                    >
                        {input('apellidos', { maxLength: LARGO_MAXIMO })}
                    </Campo>
                )}
                <Campo
                    id="propietario_telefono"
                    label="Teléfono"
                    error={errores.telefono}
                >
                    {input('telefono', {
                        type: 'tel',
                        inputMode: 'numeric',
                        maxLength: 16, // "+" y 15 dígitos
                        placeholder: '+56912345678',
                    })}
                </Campo>
                <Campo
                    id="propietario_email"
                    label="Correo"
                    opcional
                    error={errores.email}
                    {...contador('email')}
                >
                    {input('email', {
                        inputMode: 'email',
                        maxLength: LARGO_MAXIMO,
                        placeholder: 'nombre@correo.cl',
                    })}
                </Campo>
            </div>

            <div>{boton}</div>
            <InputError message={errorGeneral} />
        </div>
    );
}
