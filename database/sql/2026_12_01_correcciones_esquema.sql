-- =====================================================================
-- TuCorredor - Correcciones de esquema (2026-12-01)
-- Base: tucorredor_db (MySQL 9.7, DBngin puerto 3307)
-- Respaldo previo: database/backups/tucorredor_db_2026-12-01_pre_correcciones.sql
--
-- Convención adoptada:
--   * Se apunta a persona_roles cuando la persona actúa EN UN ROL
--     (propietario, arrendatario, contraparte de mesa, demandante, emisor).
--   * Se apunta a personas solo para datos propios de la persona
--     (contactos, perfil de corredor).
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1) Consistencia persona vs persona_rol
-- ---------------------------------------------------------------------

-- 1a. mesas_negociacion.contraparte_id: personas -> persona_roles
ALTER TABLE mesas_negociacion DROP FOREIGN KEY fk_mesas_contraparte;
UPDATE mesas_negociacion m
JOIN persona_roles pr ON pr.persona_id = m.contraparte_id
JOIN entidades_roles er ON er.id = pr.entidad_rol_id
SET m.contraparte_id = pr.id
WHERE er.nombre_rol = CASE m.tipo_mesa
        WHEN 'captacion'               THEN 'Ofertante'
        WHEN 'arriendo_demandante'     THEN 'Demandante'
        WHEN 'venta_demandante'        THEN 'Demandante'
        WHEN 'canje_inter_corredor'    THEN 'Corredor'
        WHEN 'servicio_complementario' THEN 'ProveedorServicio'
      END;
ALTER TABLE mesas_negociacion
  RENAME COLUMN contraparte_id TO contraparte_persona_rol_id,
  ADD CONSTRAINT fk_mesas_contraparte_rol
    FOREIGN KEY (contraparte_persona_rol_id) REFERENCES persona_roles(id);

-- 1b. interacciones_buscador_telemetria.demandante_id: personas -> persona_roles
ALTER TABLE interacciones_buscador_telemetria DROP FOREIGN KEY fk_telemetria_demandante;
UPDATE interacciones_buscador_telemetria t
JOIN persona_roles pr ON pr.persona_id = t.demandante_id
JOIN entidades_roles er ON er.id = pr.entidad_rol_id AND er.nombre_rol = 'Demandante'
SET t.demandante_id = pr.id;
ALTER TABLE interacciones_buscador_telemetria
  RENAME COLUMN demandante_id TO demandante_persona_rol_id,
  ADD CONSTRAINT fk_telemetria_demandante_rol
    FOREIGN KEY (demandante_persona_rol_id) REFERENCES persona_roles(id);

-- ---------------------------------------------------------------------
-- 2) Enlace login Laravel (users) <-> personas
--    users vive en Laravel; la FK se agregará en la migración de Laravel.
-- ---------------------------------------------------------------------
ALTER TABLE personas
  ADD COLUMN user_id BIGINT UNSIGNED NULL AFTER id,
  ADD UNIQUE KEY uq_personas_user_id (user_id);

-- corredores.user_id era redundante (se llega vía persona) y no tenía FK
ALTER TABLE corredores DROP COLUMN user_id;

-- ---------------------------------------------------------------------
-- 3) Publicaciones sin corredor (propietario publica directo)
-- ---------------------------------------------------------------------
ALTER TABLE publicaciones_propiedad
  ADD COLUMN publicador_persona_rol_id BIGINT UNSIGNED NULL AFTER corredor_id;

UPDATE publicaciones_propiedad p
JOIN corredores c ON c.id = p.corredor_id
JOIN persona_roles pr ON pr.persona_id = c.persona_id
JOIN entidades_roles er ON er.id = pr.entidad_rol_id AND er.nombre_rol = 'Corredor'
SET p.publicador_persona_rol_id = pr.id;

ALTER TABLE publicaciones_propiedad
  MODIFY corredor_id BIGINT UNSIGNED NULL,
  MODIFY publicador_persona_rol_id BIGINT UNSIGNED NOT NULL,
  ADD CONSTRAINT fk_publicaciones_publicador
    FOREIGN KEY (publicador_persona_rol_id) REFERENCES persona_roles(id);

-- ---------------------------------------------------------------------
-- 4) Etapas de mesa: estado como ENUM + plantillas por tipo de mesa
-- ---------------------------------------------------------------------
ALTER TABLE mesa_negociacion_etapas
  ADD COLUMN estado_etapa_new ENUM('pendiente','en_curso','completada','omitida')
    NOT NULL DEFAULT 'pendiente' AFTER estado_etapa;
UPDATE mesa_negociacion_etapas
SET estado_etapa_new = CASE estado_etapa
      WHEN 0 THEN 'pendiente' WHEN 1 THEN 'en_curso'
      WHEN 2 THEN 'completada' ELSE 'omitida' END;
ALTER TABLE mesa_negociacion_etapas
  DROP COLUMN estado_etapa,
  RENAME COLUMN estado_etapa_new TO estado_etapa;

CREATE TABLE etapas_plantilla (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tipo_mesa ENUM('captacion','arriendo_demandante','venta_demandante',
                 'canje_inter_corredor','servicio_complementario') NOT NULL,
  orden_etapa INT NOT NULL,
  nombre_etapa VARCHAR(100) NOT NULL,
  dias_sla INT NULL COMMENT 'Plazo sugerido para calcular fecha_limite',
  es_final TINYINT(1) NOT NULL DEFAULT 0,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_etapas_plantilla_tipo_orden (tipo_mesa, orden_etapa)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO etapas_plantilla (tipo_mesa, orden_etapa, nombre_etapa, dias_sla, es_final) VALUES
 ('captacion',1,'Contacto Propietario',3,0),
 ('captacion',2,'Visita y Tasación',7,0),
 ('captacion',3,'Propuesta de Comisión',5,0),
 ('captacion',4,'Firma Orden de Corretaje',5,1),
 ('arriendo_demandante',1,'Primer Contacto',2,0),
 ('arriendo_demandante',2,'Visita Realizada',7,0),
 ('arriendo_demandante',3,'Oferta Recibida',3,0),
 ('arriendo_demandante',4,'Evaluación Demandante',5,0),
 ('arriendo_demandante',5,'Firma Contrato',7,1),
 ('venta_demandante',1,'Primer Contacto',2,0),
 ('venta_demandante',2,'Visita Realizada',7,0),
 ('venta_demandante',3,'Oferta Recibida',5,0),
 ('venta_demandante',4,'Evaluación Financiera',15,0),
 ('venta_demandante',5,'Promesa de Compraventa',15,0),
 ('venta_demandante',6,'Escritura',30,1),
 ('canje_inter_corredor',1,'Invitación de Canje',3,0),
 ('canje_inter_corredor',2,'Acuerdo de Split',3,0),
 ('canje_inter_corredor',3,'Visita con Cliente',7,0),
 ('canje_inter_corredor',4,'Oferta',5,0),
 ('canje_inter_corredor',5,'Cierre',15,1),
 ('servicio_complementario',1,'Solicitud de Cotización',3,0),
 ('servicio_complementario',2,'Cotización Recibida',5,0),
 ('servicio_complementario',3,'Aceptación',3,0),
 ('servicio_complementario',4,'Ejecución',15,0),
 ('servicio_complementario',5,'Cierre y Calificación',3,1);

ALTER TABLE mesa_negociacion_etapas
  ADD COLUMN etapa_plantilla_id INT UNSIGNED NULL AFTER mesa_negociacion_id,
  ADD CONSTRAINT fk_etapas_plantilla
    FOREIGN KEY (etapa_plantilla_id) REFERENCES etapas_plantilla(id);

-- Enlaza etapas existentes con su plantilla por (tipo_mesa, orden)
UPDATE mesa_negociacion_etapas e
JOIN mesas_negociacion m ON m.id = e.mesa_negociacion_id
JOIN etapas_plantilla ep ON ep.tipo_mesa = m.tipo_mesa AND ep.orden_etapa = e.orden_etapa
SET e.etapa_plantilla_id = ep.id;
