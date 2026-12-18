<?php

namespace Database\Seeders;

use App\Models\CatalogoCaracteristica;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Catálogos base que la aplicación necesita para funcionar.
 *
 * Idempotente: inserta o actualiza por su llave primaria (id_region, id_comuna…), así que se puede ejecutar
 * sobre una base nueva o sobre una que ya tiene datos.
 * Las 16 regiones van aquí; las 56 provincias y 346 comunas las completa ComunasSeeder.
 */
class CatalogosSeeder extends Seeder
{
    public function run(): void
    {
        $this->upsert('regiones', [
            ['id_region' => 1, 'numero' => '1', 'nombre' => 'Tarapacá', 'orden_geografico' => 2, 'activo' => 1],
            ['id_region' => 2, 'numero' => '2', 'nombre' => 'Antofagasta', 'orden_geografico' => 3, 'activo' => 1],
            ['id_region' => 3, 'numero' => '3', 'nombre' => 'Atacama', 'orden_geografico' => 4, 'activo' => 1],
            ['id_region' => 4, 'numero' => '4', 'nombre' => 'Coquimbo', 'orden_geografico' => 5, 'activo' => 1],
            ['id_region' => 5, 'numero' => '5', 'nombre' => 'Valparaíso', 'orden_geografico' => 6, 'activo' => 1],
            ['id_region' => 6, 'numero' => '6', 'nombre' => 'Libertador General Bernardo O\'Higgins', 'orden_geografico' => 8, 'activo' => 1],
            ['id_region' => 7, 'numero' => '7', 'nombre' => 'Maule', 'orden_geografico' => 9, 'activo' => 1],
            ['id_region' => 8, 'numero' => '8', 'nombre' => 'Biobío', 'orden_geografico' => 11, 'activo' => 1],
            ['id_region' => 9, 'numero' => '9', 'nombre' => 'La Araucanía', 'orden_geografico' => 12, 'activo' => 1],
            ['id_region' => 10, 'numero' => '10', 'nombre' => 'Los Lagos', 'orden_geografico' => 14, 'activo' => 1],
            ['id_region' => 11, 'numero' => '11', 'nombre' => 'Aysén del General Carlos Ibáñez del Campo', 'orden_geografico' => 15, 'activo' => 1],
            ['id_region' => 12, 'numero' => '12', 'nombre' => 'Magallanes y de la Antártica Chilena', 'orden_geografico' => 16, 'activo' => 1],
            ['id_region' => 13, 'numero' => '13', 'nombre' => 'Metropolitana de Santiago', 'orden_geografico' => 7, 'activo' => 1],
            ['id_region' => 14, 'numero' => '14', 'nombre' => 'Los Ríos', 'orden_geografico' => 13, 'activo' => 1],
            ['id_region' => 15, 'numero' => '15', 'nombre' => 'Arica y Parinacota', 'orden_geografico' => 1, 'activo' => 1],
            ['id_region' => 16, 'numero' => '16', 'nombre' => 'Ñuble', 'orden_geografico' => 10, 'activo' => 1],
        ]);

        $this->upsert('provincias', [
            ['id_provincia' => 1, 'id_region' => 13, 'nombre' => 'Santiago', 'activo' => 1],
            ['id_provincia' => 2, 'id_region' => 13, 'nombre' => 'Chacabuco', 'activo' => 1],
            ['id_provincia' => 3, 'id_region' => 5, 'nombre' => 'Valparaíso', 'activo' => 1],
        ]);

        $this->upsert('comunas', [
            ['id_comuna' => 1, 'id_provincia' => 1, 'id_region' => 13, 'nombre' => 'Las Condes', 'codigo_postal_default' => null, 'activo' => 1],
            ['id_comuna' => 2, 'id_provincia' => 1, 'id_region' => 13, 'nombre' => 'Providencia', 'codigo_postal_default' => null, 'activo' => 1],
            ['id_comuna' => 3, 'id_provincia' => 1, 'id_region' => 13, 'nombre' => 'Ñuñoa', 'codigo_postal_default' => null, 'activo' => 1],
            ['id_comuna' => 4, 'id_provincia' => 1, 'id_region' => 13, 'nombre' => 'Santiago', 'codigo_postal_default' => null, 'activo' => 1],
            ['id_comuna' => 5, 'id_provincia' => 2, 'id_region' => 13, 'nombre' => 'Colina', 'codigo_postal_default' => null, 'activo' => 1],
            ['id_comuna' => 6, 'id_provincia' => 3, 'id_region' => 5, 'nombre' => 'Viña del Mar', 'codigo_postal_default' => null, 'activo' => 1],
        ]);

        $this->upsert('tipos_documento', [
            ['id_tipo_documento' => 1, 'codigo' => 'RUT', 'nombre' => 'Cédula de Identidad Nacional (RUT)'],
            ['id_tipo_documento' => 2, 'codigo' => 'PASAPORTE', 'nombre' => 'Pasaporte Extranjero'],
            ['id_tipo_documento' => 3, 'codigo' => 'RUT_EMPRESA', 'nombre' => 'RUT Persona Jurídica / SpA'],
        ]);

        $this->upsert('entidades_roles', [
            ['id_entidad_rol' => 1, 'nombre_rol' => 'Corredor', 'descripcion' => 'Profesional o agencia que gestiona inmuebles, canjes y cierres'],
            ['id_entidad_rol' => 2, 'nombre_rol' => 'Ofertante', 'descripcion' => 'Propietario o arrendador que pone activos a disposición'],
            ['id_entidad_rol' => 3, 'nombre_rol' => 'Demandante', 'descripcion' => 'Cliente final que busca comprar o arrendar'],
            ['id_entidad_rol' => 4, 'nombre_rol' => 'ProveedorServicio', 'descripcion' => 'Tasador, abogado, notario, fotógrafo o gasfíter'],
            ['id_entidad_rol' => 5, 'nombre_rol' => 'CorredorDependiente', 'descripcion' => 'Corredor que trabaja para una agencia o empresa corredora'],
        ]);

        $this->upsert('bancos', [
            ['id_banco' => 1, 'codigo_sbif' => '001', 'nombre' => 'Banco de Chile / Edwards', 'activo' => 1],
            ['id_banco' => 2, 'codigo_sbif' => '012', 'nombre' => 'Banco del Estado de Chile', 'activo' => 1],
            ['id_banco' => 3, 'codigo_sbif' => '016', 'nombre' => 'Banco de Crédito e Inversiones (BCI)', 'activo' => 1],
            ['id_banco' => 4, 'codigo_sbif' => '037', 'nombre' => 'Banco Santander Chile', 'activo' => 1],
            ['id_banco' => 5, 'codigo_sbif' => '039', 'nombre' => 'Banco Itaú Chile', 'activo' => 1],
            ['id_banco' => 6, 'codigo_sbif' => '049', 'nombre' => 'Banco Security', 'activo' => 1],
            ['id_banco' => 7, 'codigo_sbif' => '051', 'nombre' => 'Banco Falabella', 'activo' => 1],
            ['id_banco' => 8, 'codigo_sbif' => '053', 'nombre' => 'Banco Ripley', 'activo' => 1],
        ]);

        $this->upsert('tipos_propiedad', [
            ['id_tipo_propiedad' => 1, 'nombre' => 'Departamento', 'activo' => 1],
            ['id_tipo_propiedad' => 2, 'nombre' => 'Casa', 'activo' => 1],
            ['id_tipo_propiedad' => 3, 'nombre' => 'Oficina', 'activo' => 1],
            ['id_tipo_propiedad' => 4, 'nombre' => 'Bodega', 'activo' => 1],
            ['id_tipo_propiedad' => 5, 'nombre' => 'Estacionamiento', 'activo' => 1],
            ['id_tipo_propiedad' => 6, 'nombre' => 'Terreno / Parcela', 'activo' => 1],
        ]);

        $this->upsert('catalogo_caracteristicas', [
            ['id_caracteristica' => 1, 'nombre' => 'Dormitorios', 'categoria' => 'distribucion', 'tipo_dato' => 'entero', 'unidad_medida' => 'unidades', 'opciones' => null, 'activo' => 1],
            ['id_caracteristica' => 2, 'nombre' => 'Baños', 'categoria' => 'distribucion', 'tipo_dato' => 'entero', 'unidad_medida' => 'unidades', 'opciones' => null, 'activo' => 1],
            ['id_caracteristica' => 3, 'nombre' => 'Estacionamientos', 'categoria' => 'equipamiento', 'tipo_dato' => 'entero', 'unidad_medida' => 'unidades', 'opciones' => null, 'activo' => 1],
            ['id_caracteristica' => 4, 'nombre' => 'Bodegas', 'categoria' => 'equipamiento', 'tipo_dato' => 'entero', 'unidad_medida' => 'unidades', 'opciones' => null, 'activo' => 1],
            ['id_caracteristica' => 5, 'nombre' => 'Orientación Solar', 'categoria' => 'equipamiento', 'tipo_dato' => 'opciones', 'unidad_medida' => null, 'opciones' => $this->lista(CatalogoCaracteristica::ORIENTACIONES), 'activo' => 1],
            ['id_caracteristica' => 6, 'nombre' => 'Amoblado', 'categoria' => 'distribucion', 'tipo_dato' => 'opciones', 'unidad_medida' => null, 'opciones' => $this->lista(CatalogoCaracteristica::AMOBLADO), 'activo' => 1],
            ['id_caracteristica' => 7, 'nombre' => 'Acepta Mascotas', 'categoria' => 'reglas', 'tipo_dato' => 'booleano', 'unidad_medida' => null, 'opciones' => null, 'activo' => 1],
            ['id_caracteristica' => 8, 'nombre' => 'Piscina', 'categoria' => 'equipamiento', 'tipo_dato' => 'booleano', 'unidad_medida' => null, 'opciones' => null, 'activo' => 1],
            ['id_caracteristica' => 9, 'nombre' => 'Quincho', 'categoria' => 'equipamiento', 'tipo_dato' => 'booleano', 'unidad_medida' => null, 'opciones' => null, 'activo' => 1],
        ]);

        $this->upsert('planes_suscripcion', [
            ['id_plan' => 1, 'nombre' => 'Plan Estándar', 'precio_mensual' => '0.00', 'limite_propiedades' => 10, 'incluye_busqueda_plus' => 0, 'activo' => 1],
            ['id_plan' => 2, 'nombre' => 'Plan Avanzado Pro', 'precio_mensual' => '55000.00', 'limite_propiedades' => 150, 'incluye_busqueda_plus' => 1, 'activo' => 1],
        ]);

        $this->upsert('tipos_mensaje', [
            ['id_tipo_mensaje' => 1, 'codigo' => 'texto_simple', 'nombre' => 'Mensaje de Texto Regular', 'componente_ui' => 'BurbujaTexto'],
            ['id_tipo_mensaje' => 2, 'codigo' => 'oferta_canon', 'nombre' => 'Oferta Formal de Canon / Precio', 'componente_ui' => 'TarjetaOferta'],
            ['id_tipo_mensaje' => 3, 'codigo' => 'contraoferta_canje', 'nombre' => 'Propuesta de Split de Comisión (Canje)', 'componente_ui' => 'TarjetaCanjeSplit'],
            ['id_tipo_mensaje' => 4, 'codigo' => 'solicitud_visita', 'nombre' => 'Coordinación y Agendamiento de Visita', 'componente_ui' => 'TarjetaAgendarVisita'],
            ['id_tipo_mensaje' => 5, 'codigo' => 'solicitud_documentos', 'nombre' => 'Envío / Solicitud de Documentos en Bóveda', 'componente_ui' => 'TarjetaBovedaDocs'],
            ['id_tipo_mensaje' => 6, 'codigo' => 'acuerdo_cierre', 'nombre' => 'Aceptación y Cierre de Acuerdo', 'componente_ui' => 'TarjetaCierreExitoso'],
        ]);

        $this->upsert('etapas_plantilla', [
            ['id_etapa_plantilla' => 1, 'tipo_mesa' => 'captacion', 'orden_etapa' => 1, 'nombre_etapa' => 'Contacto Propietario', 'dias_sla' => 3, 'es_final' => 0, 'activo' => 1],
            ['id_etapa_plantilla' => 2, 'tipo_mesa' => 'captacion', 'orden_etapa' => 2, 'nombre_etapa' => 'Visita y Tasación', 'dias_sla' => 7, 'es_final' => 0, 'activo' => 1],
            ['id_etapa_plantilla' => 3, 'tipo_mesa' => 'captacion', 'orden_etapa' => 3, 'nombre_etapa' => 'Propuesta de Comisión', 'dias_sla' => 5, 'es_final' => 0, 'activo' => 1],
            ['id_etapa_plantilla' => 4, 'tipo_mesa' => 'captacion', 'orden_etapa' => 4, 'nombre_etapa' => 'Firma Orden de Corretaje', 'dias_sla' => 5, 'es_final' => 1, 'activo' => 1],
            ['id_etapa_plantilla' => 5, 'tipo_mesa' => 'arriendo_demandante', 'orden_etapa' => 1, 'nombre_etapa' => 'Primer Contacto', 'dias_sla' => 2, 'es_final' => 0, 'activo' => 1],
            ['id_etapa_plantilla' => 6, 'tipo_mesa' => 'arriendo_demandante', 'orden_etapa' => 2, 'nombre_etapa' => 'Visita Realizada', 'dias_sla' => 7, 'es_final' => 0, 'activo' => 1],
            ['id_etapa_plantilla' => 7, 'tipo_mesa' => 'arriendo_demandante', 'orden_etapa' => 3, 'nombre_etapa' => 'Oferta Recibida', 'dias_sla' => 3, 'es_final' => 0, 'activo' => 1],
            ['id_etapa_plantilla' => 8, 'tipo_mesa' => 'arriendo_demandante', 'orden_etapa' => 4, 'nombre_etapa' => 'Evaluación Demandante', 'dias_sla' => 5, 'es_final' => 0, 'activo' => 1],
            ['id_etapa_plantilla' => 9, 'tipo_mesa' => 'arriendo_demandante', 'orden_etapa' => 5, 'nombre_etapa' => 'Firma Contrato', 'dias_sla' => 7, 'es_final' => 1, 'activo' => 1],
            ['id_etapa_plantilla' => 10, 'tipo_mesa' => 'venta_demandante', 'orden_etapa' => 1, 'nombre_etapa' => 'Primer Contacto', 'dias_sla' => 2, 'es_final' => 0, 'activo' => 1],
            ['id_etapa_plantilla' => 11, 'tipo_mesa' => 'venta_demandante', 'orden_etapa' => 2, 'nombre_etapa' => 'Visita Realizada', 'dias_sla' => 7, 'es_final' => 0, 'activo' => 1],
            ['id_etapa_plantilla' => 12, 'tipo_mesa' => 'venta_demandante', 'orden_etapa' => 3, 'nombre_etapa' => 'Oferta Recibida', 'dias_sla' => 5, 'es_final' => 0, 'activo' => 1],
            ['id_etapa_plantilla' => 13, 'tipo_mesa' => 'venta_demandante', 'orden_etapa' => 4, 'nombre_etapa' => 'Evaluación Financiera', 'dias_sla' => 15, 'es_final' => 0, 'activo' => 1],
            ['id_etapa_plantilla' => 14, 'tipo_mesa' => 'venta_demandante', 'orden_etapa' => 5, 'nombre_etapa' => 'Promesa de Compraventa', 'dias_sla' => 15, 'es_final' => 0, 'activo' => 1],
            ['id_etapa_plantilla' => 15, 'tipo_mesa' => 'venta_demandante', 'orden_etapa' => 6, 'nombre_etapa' => 'Escritura', 'dias_sla' => 30, 'es_final' => 1, 'activo' => 1],
            ['id_etapa_plantilla' => 16, 'tipo_mesa' => 'canje_inter_corredor', 'orden_etapa' => 1, 'nombre_etapa' => 'Invitación de Canje', 'dias_sla' => 3, 'es_final' => 0, 'activo' => 1],
            ['id_etapa_plantilla' => 17, 'tipo_mesa' => 'canje_inter_corredor', 'orden_etapa' => 2, 'nombre_etapa' => 'Acuerdo de Split', 'dias_sla' => 3, 'es_final' => 0, 'activo' => 1],
            ['id_etapa_plantilla' => 18, 'tipo_mesa' => 'canje_inter_corredor', 'orden_etapa' => 3, 'nombre_etapa' => 'Visita con Cliente', 'dias_sla' => 7, 'es_final' => 0, 'activo' => 1],
            ['id_etapa_plantilla' => 19, 'tipo_mesa' => 'canje_inter_corredor', 'orden_etapa' => 4, 'nombre_etapa' => 'Oferta', 'dias_sla' => 5, 'es_final' => 0, 'activo' => 1],
            ['id_etapa_plantilla' => 20, 'tipo_mesa' => 'canje_inter_corredor', 'orden_etapa' => 5, 'nombre_etapa' => 'Cierre', 'dias_sla' => 15, 'es_final' => 1, 'activo' => 1],
            ['id_etapa_plantilla' => 21, 'tipo_mesa' => 'servicio_complementario', 'orden_etapa' => 1, 'nombre_etapa' => 'Solicitud de Cotización', 'dias_sla' => 3, 'es_final' => 0, 'activo' => 1],
            ['id_etapa_plantilla' => 22, 'tipo_mesa' => 'servicio_complementario', 'orden_etapa' => 2, 'nombre_etapa' => 'Cotización Recibida', 'dias_sla' => 5, 'es_final' => 0, 'activo' => 1],
            ['id_etapa_plantilla' => 23, 'tipo_mesa' => 'servicio_complementario', 'orden_etapa' => 3, 'nombre_etapa' => 'Aceptación', 'dias_sla' => 3, 'es_final' => 0, 'activo' => 1],
            ['id_etapa_plantilla' => 24, 'tipo_mesa' => 'servicio_complementario', 'orden_etapa' => 4, 'nombre_etapa' => 'Ejecución', 'dias_sla' => 15, 'es_final' => 0, 'activo' => 1],
            ['id_etapa_plantilla' => 25, 'tipo_mesa' => 'servicio_complementario', 'orden_etapa' => 5, 'nombre_etapa' => 'Cierre y Calificación', 'dias_sla' => 3, 'es_final' => 1, 'activo' => 1],
        ]);

        $this->upsert('provincias', [
            ['id_provincia' => 4, 'id_region' => 13, 'nombre' => 'Cordillera', 'activo' => 1],
            ['id_provincia' => 5, 'id_region' => 8, 'nombre' => 'Concepción', 'activo' => 1],
        ]);

        $this->upsert('comunas', [
            ['id_comuna' => 7, 'id_provincia' => 1, 'id_region' => 13, 'nombre' => 'Vitacura', 'codigo_postal_default' => null, 'activo' => 1],
            ['id_comuna' => 8, 'id_provincia' => 1, 'id_region' => 13, 'nombre' => 'Lo Barnechea', 'codigo_postal_default' => null, 'activo' => 1],
            ['id_comuna' => 9, 'id_provincia' => 1, 'id_region' => 13, 'nombre' => 'La Florida', 'codigo_postal_default' => null, 'activo' => 1],
            ['id_comuna' => 10, 'id_provincia' => 1, 'id_region' => 13, 'nombre' => 'Maipú', 'codigo_postal_default' => null, 'activo' => 1],
            ['id_comuna' => 11, 'id_provincia' => 1, 'id_region' => 13, 'nombre' => 'San Miguel', 'codigo_postal_default' => null, 'activo' => 1],
            ['id_comuna' => 12, 'id_provincia' => 4, 'id_region' => 13, 'nombre' => 'Puente Alto', 'codigo_postal_default' => null, 'activo' => 1],
            ['id_comuna' => 13, 'id_provincia' => 3, 'id_region' => 5, 'nombre' => 'Valparaíso', 'codigo_postal_default' => null, 'activo' => 1],
            ['id_comuna' => 14, 'id_provincia' => 5, 'id_region' => 8, 'nombre' => 'Concepción', 'codigo_postal_default' => null, 'activo' => 1],
        ]);

        // Las 14 comunas de arriba tienen id fijo (las usan DemoSeeder y los tests); el resto de Chile
        // se completa por nombre.
        $this->call(ComunasSeeder::class);
    }

    /** @param  list<string>  $opciones */
    private function lista(array $opciones): string
    {
        return json_encode($opciones, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }

    /**
     * @param  non-empty-list<non-empty-array<non-empty-string, mixed>>  $rows
     */
    private function upsert(string $table, array $rows): void
    {
        $columns = array_keys($rows[0]);
        $clave = $columns[0]; // la llave primaria va primero en cada fila (id_region, id_comuna…)

        DB::table($table)->upsert($rows, [$clave], array_values(array_diff($columns, [$clave])));
    }
}
