-- Renombra índices únicos con nombres genéricos (choques en SQLite) a la convención Laravel tabla_columna_unique
ALTER TABLE bancos RENAME INDEX codigo_sbif TO bancos_codigo_sbif_unique;
ALTER TABLE catalogo_caracteristicas RENAME INDEX nombre TO catalogo_caracteristicas_nombre_unique;
ALTER TABLE corredores RENAME INDEX persona_id TO corredores_persona_id_unique;
ALTER TABLE entidades_roles RENAME INDEX nombre_rol TO entidades_roles_nombre_rol_unique;
ALTER TABLE personas RENAME INDEX numero_documento TO personas_numero_documento_unique;
ALTER TABLE tipos_documento RENAME INDEX codigo TO tipos_documento_codigo_unique;
ALTER TABLE tipos_mensaje RENAME INDEX codigo TO tipos_mensaje_codigo_unique;
ALTER TABLE tipos_propiedad RENAME INDEX nombre TO tipos_propiedad_nombre_unique;
ALTER TABLE transacciones_ventas RENAME INDEX mesa_negociacion_id TO transacciones_ventas_mesa_negociacion_id_unique;
