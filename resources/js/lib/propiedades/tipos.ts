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
    /** '' = sin informar. Valores en ESTADOS_CONSERVACION y OCUPACIONES (reglas.ts). */
    estado_conservacion: '' | 'nueva' | 'usada' | 'para_remodelar';
    estado_ocupacion: '' | 'habitada_dueno' | 'arrendada' | 'desocupada';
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
    // Mandato (mandatos_propiedad)
    tipo_mandato: 'exclusivo' | 'abierto';
    comision_pactada_pct: string;
    /** '1' sí, '0' no (así viaja en el formulario con fotos). */
    permite_canje: '1' | '0';
    split_canje_pct: string;
    fecha_inicio: string;
    fecha_termino: string;
    codigo_interno_corredor: string;
    notas_confidenciales_llaves: string;
    // Operación y precio (publicaciones_propiedad)
    operacion: '' | 'venta' | 'arriendo' | 'arriendo_con_opcion_compra';
    tipo_moneda_precio: 'CLP' | 'UF';
    precio: string;
    gastos_comunes_referenciales: string;
    titulo: string;
    descripcion: string;
    /** '1' sí, '0' no. Si no, el aviso muestra solo la comuna. */
    mostrar_direccion_exacta: '1' | '0';
    /** '1' va a revisión del Administrador (necesita fotos); '0' queda como borrador. */
    enviar_revision: '1' | '0';
    // Paso 3: inscripción en el Conservador y avalúo fiscal (propiedades)
    conservador: string;
    inscripcion_fojas: string;
    inscripcion_numero: string;
    inscripcion_anio: string;
    avaluo_fiscal: string;
};

/** Una fila de seguros_propiedad (paso 3). Montos con punto decimal, fechas AAAA-MM-DD. */
export type SeguroForm = {
    tipo_seguro: string;
    compania_aseguradora: string;
    numero_poliza: string;
    moneda: 'CLP' | 'UF';
    monto_cobertura: string;
    fecha_inicio: string;
    fecha_vencimiento: string;
};

/** Una fila de servicios_basicos_propiedad (paso 3). La deuda va en pesos. */
export type ServicioForm = {
    tipo_servicio: string;
    proveedor_nombre: string;
    identificador_cliente: string;
    estado_deuda: '' | 'al_dia' | 'pendiente' | 'en_mora';
    monto_deuda: string;
    fecha_vencimiento: string;
};

/** Foto ya guardada (al editar): id de propiedad_multimedia y su URL. */
export type FotoGuardada = { id: number; url: string };

/** Una foto del formulario: nueva (File) o ya guardada. */
export type Foto = File | FotoGuardada;

export type PropiedadForm = CamposTexto & {
    /** id de catalogo_caracteristicas → valor ("" = sin especificar). */
    caracteristicas: Record<string, string>;
    /** La primera imagen es la portada. Al crear son todas nuevas; al editar se mezclan con las guardadas. */
    imagenes: Foto[];
    seguros: SeguroForm[];
    servicios: ServicioForm[];
};

export type CampoPropiedad = keyof CamposTexto;

/** Errores por clave, igual que los devuelve Laravel: "calle", "caracteristicas.1", "imagenes.0"… */
export type ErroresPropiedad = Record<string, string>;

export type Caracteristica = {
    id: number;
    nombre: string;
    categoria: string;
    tipo_dato: 'entero' | 'decimal' | 'booleano' | 'texto' | 'opciones';
    unidad_medida: string | null;
    /** Valores permitidos cuando tipo_dato es "opciones" (ej. Norte, Sur…). */
    opciones: string[] | null;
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
    tiposPropiedad: Opcion[];
    regiones: Opcion[];
    comunas: (Opcion & { id_region: number })[];
    caracteristicas: Caracteristica[];
    limitesImagenes: LimitesImagenes;
};

/** Fecha de hoy como AAAA-MM-DD (hora local, como la muestra el input de fecha). */
function hoy(): string {
    const d = new Date();

    return [
        d.getFullYear(),
        String(d.getMonth() + 1).padStart(2, '0'),
        String(d.getDate()).padStart(2, '0'),
    ].join('-');
}

export const FORMULARIO_VACIO: PropiedadForm = {
    id_propietario: '',
    id_tipo_propiedad: '',
    rol_avaluo: '',
    superficie_total_m2: '',
    superficie_util_m2: '',
    anio_construccion: '',
    estado_conservacion: '',
    estado_ocupacion: '',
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
    // Valores por defecto de la tabla mandatos_propiedad; la fecha de inicio es hoy.
    tipo_mandato: 'abierto',
    comision_pactada_pct: '2',
    permite_canje: '1',
    split_canje_pct: '50',
    fecha_inicio: hoy(),
    fecha_termino: '',
    codigo_interno_corredor: '',
    notas_confidenciales_llaves: '',
    // Sin operación elegida a propósito: el corredor debe decidir venta o arriendo.
    operacion: '',
    tipo_moneda_precio: 'UF',
    precio: '',
    gastos_comunes_referenciales: '',
    titulo: '',
    descripcion: '',
    mostrar_direccion_exacta: '0',
    enviar_revision: '0',
    conservador: '',
    inscripcion_fojas: '',
    inscripcion_numero: '',
    inscripcion_anio: '',
    avaluo_fiscal: '',
    caracteristicas: {},
    imagenes: [],
    seguros: [],
    servicios: [],
};
