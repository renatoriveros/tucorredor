/**
 * Estado y lógica del formulario de inmueble (crear y editar): valores, validación en vivo, los 3 pasos
 * (lib/propiedades/pasos.ts), las filas de seguros y servicios del paso 3, el envío al servidor
 * y el manejo de errores (de validación, del servidor y de conexión).
 *
 * Los pasos solo cambian qué se ve: los datos viven aquí y se envían todos juntos en el paso 3.
 * Con `edicion` el formulario parte con los datos de la propiedad y guarda con PUT
 * (PropiedadController@update); sin ella, crea (PropiedadController@store).
 */
import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { ChangeEvent, FormEvent } from 'react';
import { toast } from 'sonner';
import {
    FILTROS,
    FORMULARIO_VACIO,
    MENSAJE_SIN_CONEXION,
    mensajeErrorHttp,
    enfocarPrimerError,
    PASOS,
    pasoDe,
    separarFotos,
    validarCampo,
    validarCaracteristica,
    validarImagenes,
    validarPropiedad,
} from '@/lib/propiedades';
import type {
    CampoPropiedad,
    Caracteristica,
    ErroresPropiedad,
    Foto,
    LimitesImagenes,
    NumeroPaso,
    PropiedadForm,
} from '@/lib/propiedades';
import type { PerfilDueno } from '@/lib/personas/documento';
import { store, update } from '@/routes/corredor/propiedades';
import { filasLegales } from './filas-legales';

type CambioControl = ChangeEvent<
    HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement
>;

/** Campos que se revalidan cuando cambia otro del que dependen. */
const DEPENDIENTES: Partial<Record<CampoPropiedad, CampoPropiedad[]>> = {
    superficie_total_m2: ['superficie_util_m2'],
    latitud: ['longitud'],
    longitud: ['latitud'],
    permite_canje: ['split_canje_pct'],
    fecha_inicio: ['fecha_termino'],
    tipo_mandato: ['fecha_termino'],
    tipo_moneda_precio: ['precio'],
    // Título y descripción se exigen solo si el aviso va a revisión.
    enviar_revision: ['titulo', 'descripcion'],
};

const ULTIMO_PASO = PASOS[PASOS.length - 1].numero;

/** Datos para editar: la propiedad ya convertida al formato del formulario y su dueño actual. */
export type EdicionPropiedad = {
    idPropiedad: number;
    datos: PropiedadForm;
    propietario: PerfilDueno | null;
    aviso: EstadoAviso;
};

/** Estado del aviso al abrir "Editar" (y el motivo, si lo rechazaron). */
export type EstadoAviso = {
    estado: string | null;
    motivo_rechazo: string | null;
};

export function useFormularioPropiedad({
    team,
    caracteristicas,
    limitesImagenes,
    edicion,
}: {
    team: string;
    caracteristicas: Caracteristica[];
    limitesImagenes: LimitesImagenes;
    edicion?: EdicionPropiedad;
}) {
    const form = useForm<PropiedadForm>(edicion?.datos ?? FORMULARIO_VACIO);
    const { data } = form;
    // Laravel devuelve claves anidadas ("caracteristicas.1", "imagenes.0"): se leen como un mapa plano.
    const errors = form.errors as ErroresPropiedad;
    const [errorGeneral, setErrorGeneral] = useState<string | null>(null);
    const [paso, setPaso] = useState<NumeroPaso>(1);

    /** Cambia de paso y sube al inicio; con `enfocar`, lleva al primer error de ese paso. */
    const irAPaso = (n: NumeroPaso, enfocar: string[] = []) => {
        setPaso(n);

        // El paso se muestra en el próximo render: recién ahí se puede enfocar un campo.
        requestAnimationFrame(() =>
            enfocar.length > 0
                ? enfocarPrimerError(enfocar)
                : window.scrollTo({ top: 0, behavior: 'smooth' }),
        );
    };

    /** Pone los errores y vuelve al primer paso que tenga alguno. */
    const mostrarErrores = (claves: string[]) => {
        const primerPaso = Math.min(...claves.map(pasoDe)) as NumeroPaso;

        irAPaso(
            primerPaso,
            claves.filter((c) => pasoDe(c) === primerPaso),
        );
    };

    const ponerError = (clave: string, error: string | undefined) => {
        if (error) {
            form.setError(clave as CampoPropiedad, error);
        } else {
            form.clearErrors(clave as CampoPropiedad);
        }
    };

    const cambiar = (nombre: CampoPropiedad, valor: string) => {
        const nuevos = { ...data, [nombre]: valor };

        // Al cambiar de región, la comuna elegida deja de servir.
        if (nombre === 'id_region') {
            nuevos.id_comuna = '';
        }

        // Moneda sugerida mientras no se escriba el precio: venta en UF, arriendo en pesos.
        if (nombre === 'operacion' && data.precio === '') {
            nuevos.tipo_moneda_precio = valor === 'venta' ? 'UF' : 'CLP';
        }

        form.setData(nuevos);

        // Si el campo ya mostraba un error, se revalida mientras se corrige.
        if (errors[nombre]) {
            ponerError(nombre, validarCampo(nombre, nuevos));
        }

        for (const dependiente of DEPENDIENTES[nombre] ?? []) {
            if (errors[dependiente]) {
                ponerError(dependiente, validarCampo(dependiente, nuevos));
            }
        }
    };

    /** Props de un input/select de texto: valor, cambio, validación al salir y accesibilidad. */
    const campo = (nombre: CampoPropiedad) => ({
        id: nombre,
        name: nombre,
        value: data[nombre],
        // Si el campo tiene filtro (lib/propiedades/filtros.ts), lo no permitido no se escribe.
        onChange: (e: CambioControl) =>
            cambiar(
                nombre,
                FILTROS[nombre]?.(e.target.value, data) ?? e.target.value,
            ),
        onBlur: () => ponerError(nombre, validarCampo(nombre, data)),
        'aria-invalid': !!errors[nombre],
        'aria-describedby': errors[nombre] ? `${nombre}-error` : undefined,
    });

    /** Props del control de una característica del catálogo. */
    const caracteristica = (c: Caracteristica) => {
        const clave = `caracteristicas.${c.id}`;
        const id = `caracteristica-${c.id}`;
        const valor = data.caracteristicas[c.id] ?? '';

        return {
            id,
            name: clave,
            value: valor,
            onChange: (e: CambioControl) => {
                form.setData('caracteristicas', {
                    ...data.caracteristicas,
                    [c.id]: e.target.value,
                });

                // Los selects se validan al elegir; los inputs, solo si ya tenían error.
                if (errors[clave] || e.target instanceof HTMLSelectElement) {
                    ponerError(clave, validarCaracteristica(c, e.target.value));
                }
            },
            /** Para botones (Sí / No, opciones): se valida al elegir. Vacío = sin especificar. */
            elegir: (v: string) => {
                // Desde el valor más reciente: dos clics seguidos no se pisan.
                form.setData((previo) => ({
                    ...previo,
                    caracteristicas: { ...previo.caracteristicas, [c.id]: v },
                }));
                ponerError(clave, validarCaracteristica(c, v));
            },
            onBlur: () => ponerError(clave, validarCaracteristica(c, valor)),
            'aria-invalid': !!errors[clave],
            'aria-describedby': errors[clave] ? `${id}-error` : undefined,
        };
    };

    /** Las imágenes se validan al instante: se quitan los errores viejos y se ponen los nuevos. */
    const cambiarImagenes = (imagenes: Foto[]) => {
        form.setData('imagenes', imagenes);

        const anteriores = Object.keys(errors).filter((k) =>
            k.startsWith('imagenes'),
        );
        form.clearErrors(...(anteriores as CampoPropiedad[]));

        const nuevos = validarImagenes(imagenes, limitesImagenes);

        if (Object.keys(nuevos).length > 0) {
            form.setError(nuevos as Record<CampoPropiedad, string>);
        }
    };

    /** Errores que no son de un campo: se muestran como aviso y como toast, y el formulario se conserva. */
    const fallaGeneral = (mensaje: string) => {
        setErrorGeneral(mensaje);
        toast.error(mensaje);

        return false; // evita la ventana de error por defecto de Inertia
    };

    /** Errores del frontend solo de un paso (las claves de los demás pasos se ignoran). */
    const erroresDe = (n: NumeroPaso) =>
        Object.fromEntries(
            Object.entries(
                validarPropiedad(data, caracteristicas, limitesImagenes),
            ).filter(([clave]) => pasoDe(clave) === n),
        );

    /** "Siguiente": avanza solo si el paso actual está bien; si no, marca y enfoca sus errores. */
    const siguiente = () => {
        const errores = erroresDe(paso);
        form.clearErrors(
            ...(Object.keys(errors).filter(
                (c) => pasoDe(c) === paso,
            ) as CampoPropiedad[]),
        );

        if (Object.keys(errores).length > 0) {
            form.setError(errores as Record<CampoPropiedad, string>);
            // Las tarjetas plegadas con errores se abren en el próximo render: recién ahí se enfoca.
            requestAnimationFrame(() =>
                enfocarPrimerError(Object.keys(errores)),
            );

            return;
        }

        irAPaso((paso + 1) as NumeroPaso);
    };

    const anterior = () => irAPaso(Math.max(1, paso - 1) as NumeroPaso);

    /**
     * Enter en un campo o el botón principal: en los pasos 1 y 2 avanza; en el último valida
     * todo y guarda. Si algo falla en un paso anterior, vuelve a ese paso.
     */
    const enviar = (e: FormEvent) => {
        e.preventDefault();

        if (paso < ULTIMO_PASO) {
            siguiente();

            return;
        }

        setErrorGeneral(null);

        const errores = validarPropiedad(
            data,
            caracteristicas,
            limitesImagenes,
        );
        form.clearErrors();

        if (Object.keys(errores).length > 0) {
            form.setError(errores as Record<CampoPropiedad, string>);
            mostrarErrores(Object.keys(errores));

            return;
        }

        const opciones = {
            preserveScroll: true,
            onError: (erroresServidor: Record<string, string>) =>
                mostrarErrores(Object.keys(erroresServidor)),
            onHttpException: (respuesta: { status: number }) =>
                fallaGeneral(
                    mensajeErrorHttp(
                        respuesta.status,
                        limitesImagenes.maxTotalBytes,
                    ),
                ),
            onNetworkError: () => fallaGeneral(MENSAJE_SIN_CONEXION),
        };

        if (!edicion) {
            form.submit(store(team), {
                ...opciones,
                onSuccess: () => form.reset(),
            });

            return;
        }

        // Con fotos el envío es multipart, que no admite PUT: va como POST con _method=PUT.
        form.transform((d) => ({
            ...d,
            ...separarFotos(d.imagenes),
            _method: 'put',
        }));
        form.post(
            update.url({ current_team: team, propiedad: edicion.idPropiedad }),
            opciones,
        );
    };

    return {
        data,
        errors,
        errorGeneral,
        propietarioInicial: edicion?.propietario ?? null,
        /** Al editar las tarjetas parten abiertas; al crear, solo "Lo esencial". */
        editando: edicion !== undefined,
        processing: form.processing,
        progreso: form.progress?.percentage ?? null,
        hayErrores: Object.keys(errors).length > 0 || errorGeneral !== null,
        campo,
        cambiar,
        caracteristica,
        cambiarImagenes,
        enviar,
        paso,
        siguiente,
        anterior,
        irAPaso,
        seguros: filasLegales(form, 'seguros', ponerError),
        servicios: filasLegales(form, 'servicios', ponerError),
    };
}

export type FormularioPropiedad = ReturnType<typeof useFormularioPropiedad>;
