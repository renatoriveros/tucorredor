/**
 * Perfil (persona_roles) tal como lo entrega PerfilService::datos(): tarjetas de
 * "¿Con qué perfil quieres entrar?", selector del menú y dashboard.
 */

/** Qué vista le corresponde: Corredor y Corredor dependiente comparten "corredor". */
export type VistaPerfil =
    | 'corredor'
    | 'propietario'
    | 'demandante'
    | 'proveedor'
    | 'admin';

export type Perfil = {
    /** id_persona_rol */
    id: number;
    /** "Corredor", "Propietario"… */
    nombre: string;
    descripcion: string;
    vista: VistaPerfil;
};
