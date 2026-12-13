/**
 * Tipos del formulario "Crear propiedad" y de los datos que envía PropiedadController@create.
 */

/** Campos de texto simples del formulario (todo menos características e imágenes). */
export type CamposTexto = {
    id_propietario: string;
    id_tipo_propiedad: string;
    rol_avaluo: string;
    superficie_total_m2: string;
    superficie_util_m2: string;
    anio_construccion: string;
    id_region: string;
    id_comuna: string;
    calle: string;
    numero: string;
    depto_casa_oficina: string;
    villa_condominio: string;
    codigo_postal: string;
    referencia: string;
    latitud: string;
    longitud: string;
};

export type PropiedadForm = CamposTexto & {
    /** id de catalogo_caracteristicas → valor ("" = sin especificar). */
    caracteristicas: Record<string, string>;
    /** La primera imagen es la portada. */
    imagenes: File[];
};

export type CampoPropiedad = keyof CamposTexto;

/** Errores por clave, igual que los devuelve Laravel: "calle", "caracteristicas.1", "imagenes.0"… */
export type ErroresPropiedad = Record<string, string>;

export type Caracteristica = {
    id: number;
    nombre: string;
    categoria: string;
    tipo_dato: 'entero' | 'decimal' | 'booleano' | 'texto';
    unidad_medida: string | null;
};

export type LimitesImagenes = {
    maxImagenes: number;
    maxImagenBytes: number;
    maxTotalBytes: number;
};

/** Opción de un select que viene de la base de datos. */
export type Opcion = { id: number; nombre: string };

/** Todo lo que el formulario necesita de la base de datos (props de la página). */
export type OpcionesPropiedad = {
    propietarios: (Opcion & { documento: string | null })[];
    tiposPropiedad: Opcion[];
    regiones: (Opcion & { numero: string })[];
    comunas: (Opcion & { id_region: number })[];
    caracteristicas: Caracteristica[];
    limitesImagenes: LimitesImagenes;
};

export const FORMULARIO_VACIO: PropiedadForm = {
    id_propietario: '',
    id_tipo_propiedad: '',
    rol_avaluo: '',
    superficie_total_m2: '',
    superficie_util_m2: '',
    anio_construccion: '',
    id_region: '',
    id_comuna: '',
    calle: '',
    numero: '',
    depto_casa_oficina: '',
    villa_condominio: '',
    codigo_postal: '',
    referencia: '',
    latitud: '',
    longitud: '',
    caracteristicas: {},
    imagenes: [],
};
