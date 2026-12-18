/**
 * Estado y lógica del formulario "Crear propiedad": valores, validación en vivo,
 * envío al servidor y manejo de errores (de validación, del servidor y de conexión).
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
    validarCampo,
    validarCaracteristica,
    validarImagenes,
    validarPropiedad,
} from '@/lib/propiedades';
import type {
    CampoPropiedad,
    Caracteristica,
    ErroresPropiedad,
    LimitesImagenes,
    PropiedadForm,
} from '@/lib/propiedades';
import { store } from '@/routes/corredor/propiedades';

type CambioControl = ChangeEvent<
    HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement
>;

/** Campos que se revalidan cuando cambia otro del que dependen. */
const DEPENDIENTES: Partial<Record<CampoPropiedad, CampoPropiedad>> = {
    superficie_total_m2: 'superficie_util_m2',
    latitud: 'longitud',
    longitud: 'latitud',
    permite_canje: 'split_canje_pct',
    fecha_inicio: 'fecha_termino',
    tipo_mandato: 'fecha_termino',
    tipo_moneda_precio: 'precio',
};

/** id del elemento del DOM para una clave de error ("caracteristicas.1" → "caracteristica-1"). */
const idDeError = (clave: string): string => {
    if (clave.startsWith('caracteristicas.')) {
        return `caracteristica-${clave.split('.')[1]}`;
    }

    // El propietario no es un input: se busca por RUT (buscador-propietario.tsx).
    if (clave === 'id_propietario') {
        return 'rut_propietario';
    }

    return clave.startsWith('imagenes') ? 'seccion-imagenes' : clave;
};

/** Lleva la pantalla y el foco al primer campo con error, en el orden en que aparecen. */
function enfocarPrimerError(claves: string[]) {
    const [primero] = claves
        .map((clave) => document.getElementById(idDeError(clave)))
        .filter((el): el is HTMLElement => el !== null)
        .sort((a, b) =>
            a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING
                ? -1
                : 1,
        );

    primero?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    primero?.focus({ preventScroll: true });
}

export function useFormularioPropiedad({
    team,
    caracteristicas,
    limitesImagenes,
}: {
    team: string;
    caracteristicas: Caracteristica[];
    limitesImagenes: LimitesImagenes;
}) {
    const form = useForm<PropiedadForm>(FORMULARIO_VACIO);
    const { data } = form;
    // Laravel devuelve claves anidadas ("caracteristicas.1", "imagenes.0"): se leen como un mapa plano.
    const errors = form.errors as ErroresPropiedad;
    const [errorGeneral, setErrorGeneral] = useState<string | null>(null);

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

        const dependiente = DEPENDIENTES[nombre];

        if (dependiente && errors[dependiente]) {
            ponerError(dependiente, validarCampo(dependiente, nuevos));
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
    const cambiarImagenes = (imagenes: File[]) => {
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

    const enviar = (e: FormEvent) => {
        e.preventDefault();
        setErrorGeneral(null);

        const errores = validarPropiedad(
            data,
            caracteristicas,
            limitesImagenes,
        );
        form.clearErrors();

        if (Object.keys(errores).length > 0) {
            form.setError(errores as Record<CampoPropiedad, string>);
            enfocarPrimerError(Object.keys(errores));

            return;
        }

        form.submit(store(team), {
            preserveScroll: true,
            onSuccess: () => form.reset(),
            onError: (erroresServidor) =>
                enfocarPrimerError(Object.keys(erroresServidor)),
            onHttpException: (respuesta) =>
                fallaGeneral(
                    mensajeErrorHttp(
                        respuesta.status,
                        limitesImagenes.maxTotalBytes,
                    ),
                ),
            onNetworkError: () => fallaGeneral(MENSAJE_SIN_CONEXION),
        });
    };

    return {
        data,
        errors,
        errorGeneral,
        processing: form.processing,
        progreso: form.progress?.percentage ?? null,
        hayErrores: Object.keys(errors).length > 0 || errorGeneral !== null,
        campo,
        cambiar,
        caracteristica,
        cambiarImagenes,
        enviar,
    };
}

export type FormularioPropiedad = ReturnType<typeof useFormularioPropiedad>;
