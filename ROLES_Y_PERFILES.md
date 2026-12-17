# Roles y perfiles

Cómo se representa **quién es** cada persona y **en qué calidad actúa** (corredor, propietario,
comprador…), y cómo se elige ese perfil al entrar al sistema.

> Estado: **hecho** el login con RUT, la elección de perfil, el rol Corredor dependiente y que todo apunte a `persona_roles`.
> **Pendiente**: la agencia del corredor dependiente, el registro de dueños nuevos y el reemplazo de los "equipos".

## Las tres tablas

```
personas ──< persona_roles >── entidades_roles
 (quién)       (el perfil)        (qué rol)
```

| Tabla             | Qué guarda                                                                                                          | Ejemplo                                                                                                                            |
| ----------------- | ------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------- |
| `personas`        | Una fila por persona natural **o empresa**: documento, nombre, dirección. Si tiene `user_id`, puede iniciar sesión. | Renato Riveros, RUT 21.763.279-K                                                                                                   |
| `entidades_roles` | Catálogo de roles.                                                                                                  | 1 Corredor · 2 Ofertante (propietario) · 3 Demandante (comprador/arrendatario) · 4 Proveedor de servicios · 5 Corredor dependiente |
| `persona_roles`   | El **perfil**: una persona cumpliendo un rol. Una persona puede tener varios.                                       | Renato como Corredor; Renato como Ofertante                                                                                        |

En el código: `Persona`, `EntidadRol` (con constantes `EntidadRol::CORREDOR`, `EntidadRol::OFERTANTE`…)
y `PersonaRol`. Relaciones: `$user->persona`, `$persona->roles`, `$personaRol->entidadRol`.

## Empresas

Una empresa es una fila de `personas` con tipo de documento **`RUT_EMPRESA`** (id 3).
Puede tener roles, dirección, contactos y cuentas bancarias, igual que una persona natural.
**Las empresas no inician sesión**: entran las personas que trabajan para ellas.

## Regla: todo apunta a `persona_roles`

`persona_roles` es la tabla maestra para saber **en qué rol actuaba la persona** cuando hizo algo.
Por eso, toda columna que diga "quién hizo, tiene o representa algo" es una llave a
`persona_roles.id_persona_rol`, nunca a `personas` ni a `corredores`:

| Columna                                                                  | Significa                                                            |
| ------------------------------------------------------------------------ | -------------------------------------------------------------------- |
| `propiedades.id_propietario`                                             | el dueño (perfil Corredor, Corredor dependiente u Ofertante)         |
| `propiedades.id_representante`                                           | quien la vende o arrienda hoy; **vacío = la ofrece el propio dueño** |
| `mandatos_propiedad.id_corredor_persona_rol`                             | el corredor del mandato (condiciones e historial)                    |
| `publicaciones_propiedad.id_corredor_persona_rol`                        | el corredor de la publicación (vacío si publica el dueño)            |
| `publicaciones_propiedad.id_publicador_persona_rol`                      | quién publicó                                                        |
| `mesas_negociacion.id_corredor_persona_rol`                              | el corredor que lleva la negociación                                 |
| `mesa_mensajes.id_emisor_persona_rol`                                    | quién escribió en la negociación                                     |
| `contratos_arriendo.id_corredor_administrador`                           | el corredor que administra el arriendo                               |
| `contratos_arriendo.id_arrendatario`                                     | el perfil Demandante que arrienda                                    |
| `transacciones_ventas.id_corredor_principal` / `id_corredor_colaborador` | los corredores de la venta                                           |
| `zonas_corredor.id_corredor_persona_rol`                                 | dónde trabaja ese corredor                                           |
| `corredores.id_persona_rol`                                              | los datos del corredor (agencia, plan, comisión) son **del perfil**  |

Las columnas que antes se llamaban solo `id_corredor` ahora se llaman `id_corredor_persona_rol`,
para que nadie las cruce por error con `corredores.id_corredor` (migración
`2026_12_17_000001_todo_apunta_a_persona_roles.php`).

La base solo comprueba que el perfil exista; **qué roles se aceptan** lo valida el backend
(ej. `EntidadRol::ROLES_PROPIEDAD` para dueño y representante).

Por eso, cuando alguien trabaja en el sistema, siempre debe saberse **con qué perfil** está actuando.

## Inicio de sesión (hecho)

1. La persona escribe su **RUT y contraseña** (`pages/auth/login.tsx`).
2. Se busca en `personas` (tipo `RUT`, `numero_documento` + `digito_verificador`) → `users` y se compara
   la contraseña (`app/Services/LoginService.php`).
3. Si coincide, entra al dashboard.

El rol **no se pide en el formulario de login**: primero se comprueba quién es, después se le
muestran **sus** perfiles.

## Elección de perfil (hecho)

Después del login aparece **"¿Con qué perfil quieres entrar?"** (`pages/perfiles/elegir.tsx`), con el
mismo diseño del login y **una tarjeta por perfil activo**:

| Perfiles activos | Qué pasa                                                                                     |
| ---------------- | -------------------------------------------------------------------------------------------- |
| Ninguno          | "Tu cuenta no tiene perfiles activos, contacta al administrador" y botón para cerrar sesión. |
| Uno              | Entra directo con ese perfil, sin mostrar la pantalla.                                       |
| Varios           | Una tarjeta por perfil; un clic y entra al dashboard de ese perfil.                          |

| Pieza                                                   | Archivo                                                             |
| ------------------------------------------------------- | ------------------------------------------------------------------- |
| Lógica (perfiles de la persona, activar, perfil activo) | `app/Services/PerfilService.php`                                    |
| Pantalla y cambio de perfil                             | `app/Http/Controllers/PerfilController.php` (`/elegir-perfil`)      |
| Exigir perfil en cada página                            | `app/Http/Middleware/RequierePerfil.php` (`->middleware('perfil')`) |
| Limitar un módulo a un perfil                           | `->middleware('perfil:corredor')` (Corredor y Corredor dependiente) |
| Selector en el menú                                     | `resources/js/components/perfiles/selector-perfil.tsx`              |
| Tests                                                   | `tests/Feature/Perfiles/ElegirPerfilTest.php`                       |

- El `id_persona_rol` elegido se guarda en la **sesión**. En cada página se vuelve a comprobar que siga
  siendo de esa persona y siga activo; si no, vuelve a preguntar.
- Cada inicio de sesión parte sin perfil (se vuelve a elegir).
- El **menú y el dashboard dependen del perfil**: `resources/js/menu/<vista>.ts` y `pages/<vista>/dashboard.tsx`.
  El corredor ve sus módulos; propietario, comprador y proveedor, por ahora, solo su inicio.
- Un Propietario que escriba a mano la URL de un módulo de corredor recibe **403**.

## Crear propiedad desde la vista del corredor (hecho)

- **Representante = el corredor conectado** (su perfil activo). No hay selector; si el formulario
  enviara otro, se ignora.
- **El dueño se busca por RUT exacto** (persona o empresa), sin lista de todos los propietarios.
  Solo se muestra nombre y rol. Máximo 30 búsquedas por minuto. Si la persona tiene varios perfiles
  que pueden ser dueños (ej. Corredor y Propietario), se elige cuál.
- Pendiente: registrar al dueño en el momento si su RUT no existe.
- Pendiente (vistas del propietario): el dueño publica sin corredor (representante vacío) y, cuando
  acepta a un corredor en una mesa de **captación**, ese corredor queda como representante y se crea el mandato.

## Corredor dependiente (rol 5, hecho)

Se agregó el rol **5 `CorredorDependiente`** a `entidades_roles` (`EntidadRol::CORREDOR_DEPENDIENTE`):
el corredor que trabaja para una agencia o empresa corredora. El rol 1 `Corredor` queda para el
corredor independiente o la propia agencia.

| Persona | Perfil               | Significa                        |
| ------- | -------------------- | -------------------------------- |
| Diego   | Corredor             | Corredor independiente           |
| Diego   | Corredor dependiente | Trabaja para una agencia         |
| Diego   | Ofertante            | Propietario de sus propias casas |

Pendiente: guardar **para qué agencia** trabaja el corredor dependiente. Hoy `corredores` tiene
`rut_agencia` y `nombre_agencia` como texto; lo ideal es una llave a la empresa en `personas`.

## Decisiones abiertas

- [ ] **Equipos del kit de Laravel**: reemplazarlos por los perfiles (hoy las URLs llevan el equipo:
      `/{equipo}/dashboard`).
- [ ] **Registro ("Regístrate")**: hoy crea la cuenta solo con correo, sin RUT, así que no puede iniciar
      sesión. Decidir si el registro pide RUT o si las cuentas las crea un administrador.
- [ ] **Login sin RUT** (extranjeros con pasaporte): entrar con pasaporte o con correo.
- [ ] **Agencia del corredor dependiente**: reemplazar `corredores.rut_agencia` (texto) por una llave a la empresa.
- [ ] **Dashboard por perfil**: qué ve un corredor, un propietario y un comprador.
