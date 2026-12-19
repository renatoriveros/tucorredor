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

| Tabla             | Qué guarda                                                                                                          | Ejemplo                                                                                                                                              |
| ----------------- | ------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------- |
| `personas`        | Una fila por persona natural **o empresa**: documento, nombre, dirección. Si tiene `user_id`, puede iniciar sesión. | Renato Riveros, RUT 21.763.279-K                                                                                                                     |
| `entidades_roles` | Catálogo de roles.                                                                                                  | 1 Corredor · 2 Ofertante (propietario) · 3 Demandante (comprador/arrendatario) · 4 Proveedor de servicios · 5 Corredor dependiente · 6 Administrador |
| `persona_roles`   | El **perfil**: una persona cumpliendo un rol. Una persona puede tener varios.                                       | Renato como Corredor; Renato como Ofertante                                                                                                          |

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

- **En 3 pasos** (`lib/propiedades/pasos.ts`): 1) la propiedad (datos, operación y precio, mandato,
  dirección y características), 2) fotos y 3) antecedentes legales (opcional). "Siguiente" revisa solo
  el paso actual; los pasos ya hechos se pueden volver a abrir. **Nada se guarda hasta el último paso**:
  todo va junto en una transacción. Si el servidor rechaza algo de un paso anterior, el formulario vuelve
  a ese paso y enfoca el campo.
- **Antecedentes legales** (paso 3): inscripción en el Conservador (fojas, número y año, todo junto o
  nada) y avalúo fiscal en `propiedades`; hasta 5 seguros en `seguros_propiedad` (el estado vigente o
  vencido sale de las fechas) y hasta 6 servicios básicos en `servicios_basicos_propiedad`, uno por tipo
  (al día se guarda con deuda 0).
- Al crearla se va a **"Ver inmuebles"** (`GET /{equipo}/corredor/propiedades`): las propiedades del
  corredor en tarjetas, 12 por página, con búsqueda y filtros por tipo, operación y estado del aviso
  (`PropiedadListadoService`). Son "del corredor" las que representa **o** en las que tiene un mandato:
  las cargadas antes del formulario no tienen representante. La lista no muestra notas, comisiones ni
  datos del dueño.
- **Representante = el corredor conectado** (su perfil activo). No hay selector; si el formulario
  enviara otro, se ignora.
- **El dueño se busca por documento exacto**: RUT (persona o empresa) o pasaporte, sin lista de
  todos los propietarios (`POST /{equipo}/corredor/propietarios/buscar`, máx. 30 por minuto).
  `PersonaService::buscarPropietario` busca en `personas` y luego sus perfiles activos de
  `persona_roles` que pueden ser dueños (Corredor, Corredor dependiente u Ofertante). Responde un estado:

    | Estado            | Qué ve el corredor                                                                                           |
    | ----------------- | ------------------------------------------------------------------------------------------------------------ |
    | `encontrado`      | nombre y rol de cada perfil; si hay uno, queda elegido                                                       |
    | `no_existe`       | formulario corto para registrarlo (nombre o razón social, teléfono, correo opcional)                         |
    | `sin_perfil`      | "ya está registrada, pero no es propietaria" **sin su nombre** (privacidad) y botón para agregarle el perfil |
    | `perfil_inactivo` | aviso: su perfil de propietario está desactivado (el corredor no lo reactiva)                                |

- **Registrar al dueño** (`POST /{equipo}/corredor/propietarios`, máx. 10 por minuto): en una
  transacción crea `personas` + `contactos` (teléfono principal y correo) + perfil Ofertante en
  `persona_roles`. Si la persona ya existía, solo agrega el perfil y no cambia sus datos.
- **Crear rápido**: el paso 1 parte con la tarjeta **"Lo esencial"** (propietario, tipo, rol de avalúo,
  superficie total, operación, precio, región, comuna, calle y número). Con eso ya se guarda como
  borrador. Las demás tarjetas (Aviso, Más datos de la propiedad, Más datos de la dirección, Mandato,
  Características y las del paso 3) se pliegan y despliegan con **+ Más / − Menos** (`Seccion plegable`
  en `components/propiedades/campos.tsx`): al crear parten cerradas, al editar abiertas, y si tienen un
  error se abren solas. El mandato viene con valores por defecto. Para **enviar a revisión** se exigen
  además título, descripción y al menos una foto (formulario y `RevisionPublicacionService::enviar`).
- **Operación y precio**: la sección guarda la oferta en `publicaciones_propiedad` (operación, precio,
  moneda, gastos comunes, título y descripción), en la misma transacción que la propiedad, como
  **borrador** o **en revisión** si se marca "Enviar a revisión" (ver "Revisión de avisos"). El precio vive solo ahí, no en `propiedades`:
  una propiedad puede tener varias ofertas (venta y arriendo, o una nueva tras cerrar otra).
  "Está publicada" se calcula (`Propiedad::estaPublicada()`, scope `publicadas()`), no se guarda.
- **Mandato**: la sección "Mandato" guarda en `mandatos_propiedad`, en la misma transacción que la
  propiedad, lo acordado con el dueño: tipo (abierto o exclusivo), comisión, canje con otros
  corredores y su porcentaje, vigencia, código interno y notas confidenciales. El corredor del
  mandato es el representante.
- **Editar** (botón en cada tarjeta de "Ver inmuebles", `GET /{equipo}/corredor/propiedades/{id}/editar`):
  abre el mismo formulario de 3 pasos lleno con los datos (`PropiedadEdicionService::datosEdicion`) y
  se puede ir a cualquier paso. Al guardar (`PUT`, en una transacción) se actualizan la propiedad, la
  dirección, el mandato y el aviso más recientes; características, seguros y servicios se reemplazan por
  lo que muestra el formulario. Las fotos guardadas se pueden reordenar o quitar y se suman nuevas
  (`orden_fotos`: `g:<id>` guardada, `n:<i>` nueva); las quitadas se borran del disco al confirmar.
  Solo edita el corredor de la propiedad (si no es suya responde 404, antes de validar). Una propiedad
  sin aviso pide completar "Operación y precio" y se le crea uno.
- **Eliminar = dar de baja** (botón "Dar de baja" en la tarjeta, `DELETE /{equipo}/corredor/propiedades/{id}`):
  no se borra nada, porque borrar arrastraría en cascada contratos y mesas de negociación. En una
  transacción (`PropiedadBajaService`) la propiedad queda con `activa = 0`, `fecha_baja` y un motivo
  opcional, y sus avisos en borrador, activos o pausados pasan a `cancelada`. El mandato no se toca.
  No se puede si tiene un contrato de arriendo vigente (activo, en mora o en negociación) o una mesa
  abierta. "Ver inmuebles" muestra las activas; la pestaña "Dadas de baja" muestra las otras con
  **Reactivar** (`PATCH .../reactivar`), que la vuelve a activar y deja su último aviso en borrador.
  Una propiedad dada de baja no se puede editar hasta reactivarla.
- Pendiente (vistas del propietario): el dueño publica sin corredor (representante vacío) y, cuando
  acepta a un corredor en una mesa de **captación**, ese corredor queda como representante y se crea el mandato.

## Revisión de avisos (Administrador, rol 6, hecho)

Ningún aviso sale en la vitrina sin que lo apruebe un **Administrador** (equipo TuCorredor, vista
`admin`, rutas en `routes/admin.php` con `perfil:admin`).

    borrador ─[enviar]─► en_revision ─[aprobar]─► activa (vitrina)
                              └─[rechazar + motivo]─► rechazada ─[corregir y reenviar]─► en_revision

- **Enviar**: casilla "Enviar a revisión al guardar" en el formulario, o el botón de la tarjeta en
  "Ver inmuebles" (`POST /{equipo}/corredor/propiedades/{id}/enviar-revision`). Necesita al menos una foto.
- **Revisar** (`/{equipo}/admin/revisiones`): fila de avisos, el más antiguo primero. El detalle muestra
  el aviso como se verá en la vitrina, más la dirección y el corredor. **Aprobar** lo deja `activa`,
  con `fecha_publicacion` y `slug` (su URL pública). **Rechazar** pide un motivo (10 a 500 caracteres)
  que el corredor ve en su tarjeta y en el formulario. Cada decisión queda en `revisiones_publicacion`.
- **Editar un aviso publicado**: el precio y los gastos comunes se actualizan al tiro; si cambia el
  título, la descripción o las fotos, vuelve a `en_revision` y sale de la vitrina hasta que lo aprueben.
- Lógica: `RevisionPublicacionService`. Los avisos ya activos antes de este cambio se dieron por aprobados.

## Vitrina pública (portada `/`, hecho, versión básica)

Cualquiera la ve, sin iniciar sesión (`VitrinaController`, `VitrinaService`, `pages/vitrina/index.tsx`).
Muestra solo avisos **aprobados** (`activa`) de propiedades **no dadas de baja**, del más reciente al
más antiguo, 12 por página, con filtro por operación, tipo y comuna (en la URL: `?operacion=venta&comuna=13`).
Nunca muestra el corredor, el dueño ni el número de la dirección; la calle solo si el corredor lo autorizó.

- **Ficha** (`/propiedades/{slug}`): galería, precio, datos, descripción y características. Si el aviso
  ya no está publicado responde 404 con "Este aviso ya no está disponible". La galería y las
  características son los mismos componentes que usa la vista previa del Administrador.
- **Contactar al corredor**: formulario sin cuenta (nombre, correo, teléfono opcional, mensaje y
  aceptar compartir los datos), máx. 5 envíos por minuto. Se guarda en `consultas_aviso`.
- **Consultas** (menú del corredor, `/{equipo}/corredor/consultas`): las consultas de los avisos de sus
  propiedades, con pestañas Todas / Sin leer, marcar leída y responder por correo o teléfono.
  Todavía no se envía correo al corredor (llegará con el VPS).

Pendiente: mapa, SEO y agenda de visitas.

## Mandatos: exclusivo y abierto

Un mandato (`mandatos_propiedad`) es lo que el dueño acordó con un corredor. Una propiedad puede
tener varios en el tiempo (`id_propiedad` se repite).

|                  | Exclusivo                                                      | Abierto                                                            |
| ---------------- | -------------------------------------------------------------- | ------------------------------------------------------------------ |
| Qué significa    | Solo ese corredor vende o arrienda hasta la fecha de término   | El dueño puede trabajar con varios corredores; cobra el que cierra |
| Fecha de término | **Obligatoria, sin máximo** (hecho)                            | Opcional                                                           |
| Otros corredores | Solo participan por canje (`permite_canje`, `split_canje_pct`) | Pueden tener su propio mandato, uno por corredor                   |

**Hecho:**

- El formulario exige el término si el mandato es exclusivo (`reglas.ts` ↔ `StorePropiedadRequest`,
  `required_if:tipo_mandato,exclusivo`). No hay plazo máximo para no apurar a los corredores.
- Atajos "3 meses / 6 meses / 1 año" desde la fecha de inicio y el plazo escrito ("6 meses y 3 días"):
  `resources/js/lib/propiedades/plazo.ts`.
- Sin canje (`permite_canje = 0`), `split_canje_pct` queda en **null**: no hay reparto que guardar.
  Lo hace `PropiedadService::guardarMandato`; la migración `2026_12_18_000001` dejó la columna
  aceptando null y pasó a null los mandatos sin canje que ya existían.

**Decidido, pendiente (al hacer "agregar mandato a una propiedad existente"):**

- **Vigencia se calcula al leer**, no con una tarea diaria: un mandato está vigente si
  `estado_mandato = 'activo'` y (sin término o término ≥ hoy). No se cambia el estado en la base
  ni se envían recordatorios: el corretaje es lento y no se apura a los corredores.
- Donde se listen los mandatos se mostrará su estado según el plazo que queda (vigente, por vencer,
  vencido), solo como información.
- **Un exclusivo vigente bloquea** a otros corredores: no pueden agregar su mandato, solo ofrecer canje.
- **Crear un exclusivo revoca los abiertos** de otros corredores (`estado_mandato = 'revocado'`), pero
  **antes se avisa con un popup** que dice cuántos mandatos se revocarán y pide confirmar.
- La lógica de vigencia y conflictos irá en un `MandatoService` (se usa al crear propiedad y al
  agregar mandato).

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
- [ ] **Registro ("Regístrate")**: está **desactivado** (`config/fortify.php`), porque creaba la cuenta solo
      con correo, sin RUT, y esa cuenta no podía iniciar sesión. Decidir si el registro pide RUT o si las
      cuentas las crea un administrador, y entonces volver a activarlo.
- [ ] **Login sin RUT** (extranjeros con pasaporte): entrar con pasaporte o con correo.
- [ ] **Agencia del corredor dependiente**: reemplazar `corredores.rut_agencia` (texto) por una llave a la empresa.
- [ ] **Dashboard por perfil**: qué ve un corredor, un propietario y un comprador.
