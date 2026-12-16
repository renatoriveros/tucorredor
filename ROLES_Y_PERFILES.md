# Roles y perfiles

Cómo se representa **quién es** cada persona y **en qué calidad actúa** (corredor, propietario,
comprador…), y cómo se elige ese perfil al entrar al sistema.

> Estado: el login con RUT está **hecho**. La elección de perfil, la empresa en el rol y el reemplazo
> de los "equipos" están **diseñados, pendientes de programar** (ver el final de este documento).

## Las tres tablas

```
personas ──< persona_roles >── entidades_roles
 (quién)       (el perfil)        (qué rol)
```

| Tabla             | Qué guarda                                                                                                          | Ejemplo                                                                                                   |
| ----------------- | ------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------- |
| `personas`        | Una fila por persona natural **o empresa**: documento, nombre, dirección. Si tiene `user_id`, puede iniciar sesión. | Renato Riveros, RUT 21.763.279-K                                                                          |
| `entidades_roles` | Catálogo de roles.                                                                                                  | 1 Corredor · 2 Ofertante (propietario) · 3 Demandante (comprador/arrendatario) · 4 Proveedor de servicios |
| `persona_roles`   | El **perfil**: una persona cumpliendo un rol. Una persona puede tener varios.                                       | Renato como Corredor; Renato como Ofertante                                                               |

En el código: `Persona`, `EntidadRol` (con constantes `EntidadRol::CORREDOR`, `EntidadRol::OFERTANTE`…)
y `PersonaRol`. Relaciones: `$user->persona`, `$persona->roles`, `$personaRol->entidadRol`.

## Empresas

Una empresa es una fila de `personas` con tipo de documento **`RUT_EMPRESA`** (id 3).
Puede tener roles, dirección, contactos y cuentas bancarias, igual que una persona natural.
**Las empresas no inician sesión**: entran las personas que trabajan para ellas.

## Por qué existe el "perfil" y no basta con la persona

Las acciones del negocio guardan **qué perfil** las hizo, no solo qué persona:

| Columna                                             | Apunta a                                  |
| --------------------------------------------------- | ----------------------------------------- |
| `propiedades.id_propietario`                        | el perfil Ofertante dueño de la propiedad |
| `publicaciones_propiedad.id_publicador_persona_rol` | quién publicó                             |
| `mesa_mensajes.id_emisor_persona_rol`               | quién escribió en la negociación          |
| `contratos_arriendo.id_arrendatario`                | el perfil Demandante que arrienda         |

Por eso, cuando alguien trabaja en el sistema, siempre debe saberse **con qué perfil** está actuando.

## Inicio de sesión (hecho)

1. La persona escribe su **RUT y contraseña** (`pages/auth/login.tsx`).
2. Se busca en `personas` (tipo `RUT`, `numero_documento` + `digito_verificador`) → `users` y se compara
   la contraseña (`app/Services/LoginService.php`).
3. Si coincide, entra al dashboard.

El rol **no se pide en el formulario de login**: primero se comprueba quién es, después se le
muestran **sus** perfiles.

## Elección de perfil (diseñado, pendiente)

Después del login se consultan sus perfiles activos:

```sql
SELECT pr.id_persona_rol, er.nombre_rol, emp.nombres AS empresa
FROM personas p
JOIN persona_roles   pr  ON pr.id_persona = p.id_persona AND pr.activo = 1
JOIN entidades_roles er  ON er.id_entidad_rol = pr.id_entidad_rol
LEFT JOIN personas   emp ON emp.id_persona = pr.id_persona_empresa
WHERE p.user_id = :usuario;
```

| Perfiles activos | Qué pasa                                                                                                                      |
| ---------------- | ----------------------------------------------------------------------------------------------------------------------------- |
| Ninguno          | No entra: "Tu cuenta no tiene perfiles activos, contacta al administrador".                                                   |
| Uno              | Entra directo con ese perfil.                                                                                                 |
| Varios           | Pantalla **"¿Con qué perfil quieres entrar?"** (ej. "Corredor independiente", "Corredor · Agencia Los Andes", "Propietario"). |

- El `id_persona_rol` elegido se guarda en la **sesión** (perfil activo).
- Un **selector en el menú lateral** permite cambiar de perfil sin volver a escribir la contraseña.
- Un **middleware** revisa en cada página que ese perfil siga perteneciendo a la persona y siga activo.
- Cada módulo usa el perfil activo para guardar quién hizo cada acción y qué puede ver.

## Corredor dependiente o independiente (diseñado, pendiente)

Se agrega a `persona_roles` la columna **`id_persona_empresa`** (llave foránea a `personas`, una empresa):

| Persona | Rol       | `id_persona_empresa` | Significa                         |
| ------- | --------- | -------------------- | --------------------------------- |
| Diego   | Corredor  | vacío                | Corredor independiente            |
| Diego   | Corredor  | Agencia Los Andes    | Corredor dependiente de Los Andes |
| Diego   | Ofertante | vacío                | Propietario de sus propias casas  |

Decisiones de este diseño:

- **No se crea un rol "Corredor dependiente"**: "Corredor + empresa" ya lo dice, y un rol extra
  permitiría datos contradictorios (dependiente sin empresa).
- El índice único pasa de `(id_persona, id_entidad_rol)` a incluir la empresa, para que una persona
  pueda ser corredor independiente y de una o más agencias.
- Que `id_persona_empresa` sea de verdad una empresa (`RUT_EMPRESA`) lo valida el backend al guardar.
- `corredores` pasa a ser **uno por perfil** (`id_persona_rol`) en vez de uno por persona: cada perfil
  de corredor tiene su comisión, plan y cuenta bancaria.
- Si una agencia desvincula a un corredor, se marca ese perfil como inactivo: pierde "Corredor · Agencia"
  y conserva su perfil independiente.

## Decisiones abiertas

- [ ] **Equipos del kit de Laravel**: reemplazarlos por los perfiles (hoy las URLs llevan el equipo:
      `/{equipo}/dashboard`).
- [ ] **Registro ("Regístrate")**: hoy crea la cuenta solo con correo, sin RUT, así que no puede iniciar
      sesión. Decidir si el registro pide RUT o si las cuentas las crea un administrador.
- [ ] **Login sin RUT** (extranjeros con pasaporte): entrar con pasaporte o con correo.
- [ ] **Dashboard por perfil**: qué ve un corredor, un propietario y un comprador.
