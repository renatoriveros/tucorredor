<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Catálogos base que la aplicación necesita para funcionar.
 *
 * Idempotente: inserta o actualiza por la llave primaria, así que se puede ejecutar
 * sobre una base nueva o sobre una que ya tiene datos.
 */
class CatalogosSeeder extends Seeder
{
    public function run(): void
    {
        $this->upsert('regiones', [
            ['Id_regiones' => 1, 'numero' => '1', 'nombre' => 'Tarapacá', 'orden_geografico' => 2, 'activo' => 1],
            ['Id_regiones' => 2, 'numero' => '2', 'nombre' => 'Antofagasta', 'orden_geografico' => 3, 'activo' => 1],
            ['Id_regiones' => 3, 'numero' => '3', 'nombre' => 'Atacama', 'orden_geografico' => 4, 'activo' => 1],
            ['Id_regiones' => 4, 'numero' => '4', 'nombre' => 'Coquimbo', 'orden_geografico' => 5, 'activo' => 1],
            ['Id_regiones' => 5, 'numero' => '5', 'nombre' => 'Valparaíso', 'orden_geografico' => 6, 'activo' => 1],
            ['Id_regiones' => 6, 'numero' => '6', 'nombre' => 'Libertador General Bernardo O\'Higgins', 'orden_geografico' => 8, 'activo' => 1],
            ['Id_regiones' => 7, 'numero' => '7', 'nombre' => 'Maule', 'orden_geografico' => 9, 'activo' => 1],
            ['Id_regiones' => 8, 'numero' => '8', 'nombre' => 'Biobío', 'orden_geografico' => 11, 'activo' => 1],
            ['Id_regiones' => 9, 'numero' => '9', 'nombre' => 'La Araucanía', 'orden_geografico' => 12, 'activo' => 1],
            ['Id_regiones' => 10, 'numero' => '10', 'nombre' => 'Los Lagos', 'orden_geografico' => 14, 'activo' => 1],
            ['Id_regiones' => 11, 'numero' => '11', 'nombre' => 'Aysén del General Carlos Ibáñez del Campo', 'orden_geografico' => 15, 'activo' => 1],
            ['Id_regiones' => 12, 'numero' => '12', 'nombre' => 'Magallanes y de la Antártica Chilena', 'orden_geografico' => 16, 'activo' => 1],
            ['Id_regiones' => 13, 'numero' => '13', 'nombre' => 'Metropolitana de Santiago', 'orden_geografico' => 7, 'activo' => 1],
            ['Id_regiones' => 14, 'numero' => '14', 'nombre' => 'Los Ríos', 'orden_geografico' => 13, 'activo' => 1],
            ['Id_regiones' => 15, 'numero' => '15', 'nombre' => 'Arica y Parinacota', 'orden_geografico' => 1, 'activo' => 1],
            ['Id_regiones' => 16, 'numero' => '16', 'nombre' => 'Ñuble', 'orden_geografico' => 10, 'activo' => 1],
        ]);

        $this->upsert('provincias', [
            ['Id_provincias' => 1, 'region_id' => 13, 'nombre' => 'Santiago', 'activo' => 1],
            ['Id_provincias' => 2, 'region_id' => 13, 'nombre' => 'Chacabuco', 'activo' => 1],
            ['Id_provincias' => 3, 'region_id' => 5, 'nombre' => 'Valparaíso', 'activo' => 1],
        ]);

        $this->upsert('comunas', [
            ['Id_comunas' => 1, 'provincia_id' => 1, 'region_id' => 13, 'nombre' => 'Las Condes', 'codigo_postal_default' => null, 'activo' => 1],
            ['Id_comunas' => 2, 'provincia_id' => 1, 'region_id' => 13, 'nombre' => 'Providencia', 'codigo_postal_default' => null, 'activo' => 1],
            ['Id_comunas' => 3, 'provincia_id' => 1, 'region_id' => 13, 'nombre' => 'Ñuñoa', 'codigo_postal_default' => null, 'activo' => 1],
            ['Id_comunas' => 4, 'provincia_id' => 1, 'region_id' => 13, 'nombre' => 'Santiago Centro', 'codigo_postal_default' => null, 'activo' => 1],
            ['Id_comunas' => 5, 'provincia_id' => 2, 'region_id' => 13, 'nombre' => 'Colina', 'codigo_postal_default' => null, 'activo' => 1],
            ['Id_comunas' => 6, 'provincia_id' => 3, 'region_id' => 5, 'nombre' => 'Viña del Mar', 'codigo_postal_default' => null, 'activo' => 1],
        ]);

        $this->upsert('tipos_documento', [
            ['Id_tipos_documento' => 1, 'codigo' => 'RUT', 'nombre' => 'Cédula de Identidad Nacional (RUT)'],
            ['Id_tipos_documento' => 2, 'codigo' => 'PASAPORTE', 'nombre' => 'Pasaporte Extranjero'],
            ['Id_tipos_documento' => 3, 'codigo' => 'RUT_EMPRESA', 'nombre' => 'RUT Persona Jurídica / SpA'],
        ]);

        $this->upsert('entidades_roles', [
            ['Id_entidades_roles' => 1, 'nombre_rol' => 'Corredor', 'descripcion' => 'Profesional o agencia que gestiona inmuebles, canjes y cierres'],
            ['Id_entidades_roles' => 2, 'nombre_rol' => 'Ofertante', 'descripcion' => 'Propietario o arrendador que pone activos a disposición'],
            ['Id_entidades_roles' => 3, 'nombre_rol' => 'Demandante', 'descripcion' => 'Cliente final que busca comprar o arrendar'],
            ['Id_entidades_roles' => 4, 'nombre_rol' => 'ProveedorServicio', 'descripcion' => 'Tasador, abogado, notario, fotógrafo o gasfíter'],
        ]);

        $this->upsert('bancos', [
            ['Id_bancos' => 1, 'codigo_sbif' => '001', 'nombre' => 'Banco de Chile / Edwards', 'activo' => 1],
            ['Id_bancos' => 2, 'codigo_sbif' => '012', 'nombre' => 'Banco del Estado de Chile', 'activo' => 1],
            ['Id_bancos' => 3, 'codigo_sbif' => '016', 'nombre' => 'Banco de Crédito e Inversiones (BCI)', 'activo' => 1],
            ['Id_bancos' => 4, 'codigo_sbif' => '037', 'nombre' => 'Banco Santander Chile', 'activo' => 1],
            ['Id_bancos' => 5, 'codigo_sbif' => '039', 'nombre' => 'Banco Itaú Chile', 'activo' => 1],
            ['Id_bancos' => 6, 'codigo_sbif' => '049', 'nombre' => 'Banco Security', 'activo' => 1],
            ['Id_bancos' => 7, 'codigo_sbif' => '051', 'nombre' => 'Banco Falabella', 'activo' => 1],
            ['Id_bancos' => 8, 'codigo_sbif' => '053', 'nombre' => 'Banco Ripley', 'activo' => 1],
        ]);

        $this->upsert('tipos_propiedad', [
            ['Id_tipos_propiedad' => 1, 'nombre' => 'Departamento', 'activo' => 1],
            ['Id_tipos_propiedad' => 2, 'nombre' => 'Casa', 'activo' => 1],
            ['Id_tipos_propiedad' => 3, 'nombre' => 'Oficina', 'activo' => 1],
            ['Id_tipos_propiedad' => 4, 'nombre' => 'Bodega', 'activo' => 1],
            ['Id_tipos_propiedad' => 5, 'nombre' => 'Estacionamiento', 'activo' => 1],
            ['Id_tipos_propiedad' => 6, 'nombre' => 'Terreno / Parcela', 'activo' => 1],
        ]);

        $this->upsert('catalogo_caracteristicas', [
            ['Id_catalogo_caracteristicas' => 1, 'nombre' => 'Dormitorios', 'categoria' => 'distribucion', 'tipo_dato' => 'entero', 'unidad_medida' => 'unidades', 'activo' => 1],
            ['Id_catalogo_caracteristicas' => 2, 'nombre' => 'Baños', 'categoria' => 'distribucion', 'tipo_dato' => 'entero', 'unidad_medida' => 'unidades', 'activo' => 1],
            ['Id_catalogo_caracteristicas' => 3, 'nombre' => 'Estacionamientos', 'categoria' => 'equipamiento', 'tipo_dato' => 'entero', 'unidad_medida' => 'unidades', 'activo' => 1],
            ['Id_catalogo_caracteristicas' => 4, 'nombre' => 'Bodegas', 'categoria' => 'equipamiento', 'tipo_dato' => 'entero', 'unidad_medida' => 'unidades', 'activo' => 1],
            ['Id_catalogo_caracteristicas' => 5, 'nombre' => 'Orientación Solar', 'categoria' => 'equipamiento', 'tipo_dato' => 'booleano', 'unidad_medida' => null, 'activo' => 1],
            ['Id_catalogo_caracteristicas' => 6, 'nombre' => 'Amoblado', 'categoria' => 'distribucion', 'tipo_dato' => 'texto', 'unidad_medida' => null, 'activo' => 1],
            ['Id_catalogo_caracteristicas' => 7, 'nombre' => 'Acepta Mascotas', 'categoria' => 'reglas', 'tipo_dato' => 'booleano', 'unidad_medida' => null, 'activo' => 1],
            ['Id_catalogo_caracteristicas' => 8, 'nombre' => 'Piscina', 'categoria' => 'equipamiento', 'tipo_dato' => 'booleano', 'unidad_medida' => null, 'activo' => 1],
            ['Id_catalogo_caracteristicas' => 9, 'nombre' => 'Quincho', 'categoria' => 'equipamiento', 'tipo_dato' => 'booleano', 'unidad_medida' => null, 'activo' => 1],
        ]);

        $this->upsert('planes_suscripcion', [
            ['Id_planes_suscripcion' => 1, 'nombre' => 'Plan Estándar', 'precio_mensual' => '0.00', 'limite_propiedades' => 10, 'incluye_busqueda_plus' => 0, 'activo' => 1],
            ['Id_planes_suscripcion' => 2, 'nombre' => 'Plan Avanzado Pro', 'precio_mensual' => '55000.00', 'limite_propiedades' => 150, 'incluye_busqueda_plus' => 1, 'activo' => 1],
        ]);

        $this->upsert('tipos_mensaje', [
            ['Id_tipos_mensaje' => 1, 'codigo' => 'texto_simple', 'nombre' => 'Mensaje de Texto Regular', 'componente_ui' => 'BurbujaTexto'],
            ['Id_tipos_mensaje' => 2, 'codigo' => 'oferta_canon', 'nombre' => 'Oferta Formal de Canon / Precio', 'componente_ui' => 'TarjetaOferta'],
            ['Id_tipos_mensaje' => 3, 'codigo' => 'contraoferta_canje', 'nombre' => 'Propuesta de Split de Comisión (Canje)', 'componente_ui' => 'TarjetaCanjeSplit'],
            ['Id_tipos_mensaje' => 4, 'codigo' => 'solicitud_visita', 'nombre' => 'Coordinación y Agendamiento de Visita', 'componente_ui' => 'TarjetaAgendarVisita'],
            ['Id_tipos_mensaje' => 5, 'codigo' => 'solicitud_documentos', 'nombre' => 'Envío / Solicitud de Documentos en Bóveda', 'componente_ui' => 'TarjetaBovedaDocs'],
            ['Id_tipos_mensaje' => 6, 'codigo' => 'acuerdo_cierre', 'nombre' => 'Aceptación y Cierre de Acuerdo', 'componente_ui' => 'TarjetaCierreExitoso'],
        ]);

        $this->upsert('etapas_plantilla', [
            ['Id_etapas_plantilla' => 1, 'tipo_mesa' => 'captacion', 'orden_etapa' => 1, 'nombre_etapa' => 'Contacto Propietario', 'dias_sla' => 3, 'es_final' => 0, 'activo' => 1],
            ['Id_etapas_plantilla' => 2, 'tipo_mesa' => 'captacion', 'orden_etapa' => 2, 'nombre_etapa' => 'Visita y Tasación', 'dias_sla' => 7, 'es_final' => 0, 'activo' => 1],
            ['Id_etapas_plantilla' => 3, 'tipo_mesa' => 'captacion', 'orden_etapa' => 3, 'nombre_etapa' => 'Propuesta de Comisión', 'dias_sla' => 5, 'es_final' => 0, 'activo' => 1],
            ['Id_etapas_plantilla' => 4, 'tipo_mesa' => 'captacion', 'orden_etapa' => 4, 'nombre_etapa' => 'Firma Orden de Corretaje', 'dias_sla' => 5, 'es_final' => 1, 'activo' => 1],
            ['Id_etapas_plantilla' => 5, 'tipo_mesa' => 'arriendo_demandante', 'orden_etapa' => 1, 'nombre_etapa' => 'Primer Contacto', 'dias_sla' => 2, 'es_final' => 0, 'activo' => 1],
            ['Id_etapas_plantilla' => 6, 'tipo_mesa' => 'arriendo_demandante', 'orden_etapa' => 2, 'nombre_etapa' => 'Visita Realizada', 'dias_sla' => 7, 'es_final' => 0, 'activo' => 1],
            ['Id_etapas_plantilla' => 7, 'tipo_mesa' => 'arriendo_demandante', 'orden_etapa' => 3, 'nombre_etapa' => 'Oferta Recibida', 'dias_sla' => 3, 'es_final' => 0, 'activo' => 1],
            ['Id_etapas_plantilla' => 8, 'tipo_mesa' => 'arriendo_demandante', 'orden_etapa' => 4, 'nombre_etapa' => 'Evaluación Demandante', 'dias_sla' => 5, 'es_final' => 0, 'activo' => 1],
            ['Id_etapas_plantilla' => 9, 'tipo_mesa' => 'arriendo_demandante', 'orden_etapa' => 5, 'nombre_etapa' => 'Firma Contrato', 'dias_sla' => 7, 'es_final' => 1, 'activo' => 1],
            ['Id_etapas_plantilla' => 10, 'tipo_mesa' => 'venta_demandante', 'orden_etapa' => 1, 'nombre_etapa' => 'Primer Contacto', 'dias_sla' => 2, 'es_final' => 0, 'activo' => 1],
            ['Id_etapas_plantilla' => 11, 'tipo_mesa' => 'venta_demandante', 'orden_etapa' => 2, 'nombre_etapa' => 'Visita Realizada', 'dias_sla' => 7, 'es_final' => 0, 'activo' => 1],
            ['Id_etapas_plantilla' => 12, 'tipo_mesa' => 'venta_demandante', 'orden_etapa' => 3, 'nombre_etapa' => 'Oferta Recibida', 'dias_sla' => 5, 'es_final' => 0, 'activo' => 1],
            ['Id_etapas_plantilla' => 13, 'tipo_mesa' => 'venta_demandante', 'orden_etapa' => 4, 'nombre_etapa' => 'Evaluación Financiera', 'dias_sla' => 15, 'es_final' => 0, 'activo' => 1],
            ['Id_etapas_plantilla' => 14, 'tipo_mesa' => 'venta_demandante', 'orden_etapa' => 5, 'nombre_etapa' => 'Promesa de Compraventa', 'dias_sla' => 15, 'es_final' => 0, 'activo' => 1],
            ['Id_etapas_plantilla' => 15, 'tipo_mesa' => 'venta_demandante', 'orden_etapa' => 6, 'nombre_etapa' => 'Escritura', 'dias_sla' => 30, 'es_final' => 1, 'activo' => 1],
            ['Id_etapas_plantilla' => 16, 'tipo_mesa' => 'canje_inter_corredor', 'orden_etapa' => 1, 'nombre_etapa' => 'Invitación de Canje', 'dias_sla' => 3, 'es_final' => 0, 'activo' => 1],
            ['Id_etapas_plantilla' => 17, 'tipo_mesa' => 'canje_inter_corredor', 'orden_etapa' => 2, 'nombre_etapa' => 'Acuerdo de Split', 'dias_sla' => 3, 'es_final' => 0, 'activo' => 1],
            ['Id_etapas_plantilla' => 18, 'tipo_mesa' => 'canje_inter_corredor', 'orden_etapa' => 3, 'nombre_etapa' => 'Visita con Cliente', 'dias_sla' => 7, 'es_final' => 0, 'activo' => 1],
            ['Id_etapas_plantilla' => 19, 'tipo_mesa' => 'canje_inter_corredor', 'orden_etapa' => 4, 'nombre_etapa' => 'Oferta', 'dias_sla' => 5, 'es_final' => 0, 'activo' => 1],
            ['Id_etapas_plantilla' => 20, 'tipo_mesa' => 'canje_inter_corredor', 'orden_etapa' => 5, 'nombre_etapa' => 'Cierre', 'dias_sla' => 15, 'es_final' => 1, 'activo' => 1],
            ['Id_etapas_plantilla' => 21, 'tipo_mesa' => 'servicio_complementario', 'orden_etapa' => 1, 'nombre_etapa' => 'Solicitud de Cotización', 'dias_sla' => 3, 'es_final' => 0, 'activo' => 1],
            ['Id_etapas_plantilla' => 22, 'tipo_mesa' => 'servicio_complementario', 'orden_etapa' => 2, 'nombre_etapa' => 'Cotización Recibida', 'dias_sla' => 5, 'es_final' => 0, 'activo' => 1],
            ['Id_etapas_plantilla' => 23, 'tipo_mesa' => 'servicio_complementario', 'orden_etapa' => 3, 'nombre_etapa' => 'Aceptación', 'dias_sla' => 3, 'es_final' => 0, 'activo' => 1],
            ['Id_etapas_plantilla' => 24, 'tipo_mesa' => 'servicio_complementario', 'orden_etapa' => 4, 'nombre_etapa' => 'Ejecución', 'dias_sla' => 15, 'es_final' => 0, 'activo' => 1],
            ['Id_etapas_plantilla' => 25, 'tipo_mesa' => 'servicio_complementario', 'orden_etapa' => 5, 'nombre_etapa' => 'Cierre y Calificación', 'dias_sla' => 3, 'es_final' => 1, 'activo' => 1],
        ]);

        $this->upsert('provincias', [
            ['Id_provincias' => 4, 'region_id' => 13, 'nombre' => 'Cordillera', 'activo' => 1],
            ['Id_provincias' => 5, 'region_id' => 8, 'nombre' => 'Concepción', 'activo' => 1],
        ]);

        $this->upsert('comunas', [
            ['Id_comunas' => 7, 'provincia_id' => 1, 'region_id' => 13, 'nombre' => 'Vitacura', 'codigo_postal_default' => null, 'activo' => 1],
            ['Id_comunas' => 8, 'provincia_id' => 1, 'region_id' => 13, 'nombre' => 'Lo Barnechea', 'codigo_postal_default' => null, 'activo' => 1],
            ['Id_comunas' => 9, 'provincia_id' => 1, 'region_id' => 13, 'nombre' => 'La Florida', 'codigo_postal_default' => null, 'activo' => 1],
            ['Id_comunas' => 10, 'provincia_id' => 1, 'region_id' => 13, 'nombre' => 'Maipú', 'codigo_postal_default' => null, 'activo' => 1],
            ['Id_comunas' => 11, 'provincia_id' => 1, 'region_id' => 13, 'nombre' => 'San Miguel', 'codigo_postal_default' => null, 'activo' => 1],
            ['Id_comunas' => 12, 'provincia_id' => 4, 'region_id' => 13, 'nombre' => 'Puente Alto', 'codigo_postal_default' => null, 'activo' => 1],
            ['Id_comunas' => 13, 'provincia_id' => 3, 'region_id' => 5, 'nombre' => 'Valparaíso', 'codigo_postal_default' => null, 'activo' => 1],
            ['Id_comunas' => 14, 'provincia_id' => 5, 'region_id' => 8, 'nombre' => 'Concepción', 'codigo_postal_default' => null, 'activo' => 1],
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function upsert(string $table, array $rows): void
    {
        $key = "Id_$table";
        $columns = array_keys($rows[0]);

        DB::table($table)->upsert($rows, [$key], array_values(array_diff($columns, [$key])));
    }
}
