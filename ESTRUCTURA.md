# Estructura del proyecto TuCorredor

> Otros documentos: `README.md` (puesta en marcha), `VALIDACIONES.md`, `ROLES_Y_PERFILES.md`, `CLAUDE.md`.

Laravel 13 + Inertia + React (TypeScript) + MySQL. Es un proyecto **MVC**: la ruta llama a un
controlador, el controlador usa servicios y modelos, y responde con una vista hecha en React.

```
Navegador ──► routes/web.php ──► Controller ──► Service ──► Model ──► MySQL
                                     │
                                     └──► Inertia::render('propiedades/create')
                                              └──► resources/js/pages/propiedades/create.tsx
```

## Regla de orden: un módulo, el mismo nombre en cada capa

Cada módulo del negocio (Propiedades, Personas, Corredores…) usa **el mismo nombre** en todas las
carpetas. En el backend las carpetas son planas (como pide Laravel) y el archivo lleva el nombre del
módulo; en el frontend cada capa tiene una subcarpeta con el nombre del módulo en plural.

Ejemplo con el módulo **Propiedades**:

| Capa           | Carpeta                                | Archivo(s) del módulo                                                     |
| -------------- | -------------------------------------- | ------------------------------------------------------------------------- |
| Ruta           | `routes/web.php`                       | `propiedades.create`, `propiedades.store`                                 |
| Controlador    | `app/Http/Controllers/`                | `PropiedadController.php`                                                 |
| Validación     | `app/Http/Requests/`                   | `StorePropiedadRequest.php`                                               |
| Servicio       | `app/Services/`                        | `PropiedadService.php`                                                    |
| Modelos        | `app/Models/`                          | `Propiedad.php`, `PropiedadCaracteristica.php`, `PropiedadMultimedia.php` |
| Vista (página) | `resources/js/pages/propiedades/`      | `create.tsx`                                                              |
| Componentes    | `resources/js/components/propiedades/` | `seccion-*.tsx`, `campos.tsx`, `selector-imagenes.tsx`                    |
| Hooks          | `resources/js/hooks/propiedades/`      | `use-formulario-propiedad.ts`                                             |
| Utilidades     | `resources/js/lib/propiedades/`        | `reglas.ts`, `tipos.ts`, `validar-*.ts`                                   |
| Tests          | `tests/Feature/Propiedades/`           | un archivo por sección del formulario                                     |

## Inicio de sesión (RUT + contraseña)

| Capa          | Archivo                                                                                                              |
| ------------- | -------------------------------------------------------------------------------------------------------------------- |
| Configuración | `config/fortify.php` (`'username' => 'rut'`) y `app/Providers/FortifyServiceProvider.php`                            |
| Validación    | `app/Http/Requests/Auth/LoginRequest.php` (usa `app/Support/Rut.php`)                                                |
| Servicio      | `app/Services/LoginService.php`: busca `personas` por RUT (tipo `RUT`) → `users` → compara la contraseña             |
| Redirección   | `app/Http/Responses/LoginResponse.php`: siempre al dashboard                                                         |
| Mensajes      | `lang/es/auth.php` ("El RUT o la contraseña son incorrectos.", exceso de intentos)                                   |
| Vista         | `resources/js/pages/auth/login.tsx`                                                                                  |
| Campo RUT     | `resources/js/components/rut-input.tsx` + `resources/js/lib/rut.ts` (puntos y guion automáticos, máx. 12 caracteres) |
| Tests         | `tests/Feature/Auth/LoginRutTest.php`                                                                                |

Las empresas (`RUT_EMPRESA`) no inician sesión. Usuarios locales de desarrollo: `database/seeders/UsuariosSeeder.php`.

## Perfil activo

Después del login se elige el perfil (Corredor, Propietario…): `PerfilService`, `PerfilController`,
middleware `RequierePerfil` (`'perfil'` y `'perfil:corredor'` en `routes/web.php`),
`pages/perfiles/elegir.tsx` y `components/perfiles/`. Detalle en `ROLES_Y_PERFILES.md`.

## Qué va en cada carpeta

### Backend (`app/`)

| Carpeta            | Qué contiene                                                                                                          | Regla                                             |
| ------------------ | --------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------- |
| `Http/Controllers` | Recibe la petición, llama al servicio y decide qué responder (vista, redirección, aviso).                             | Corto. Sin consultas largas ni lógica de negocio. |
| `Http/Requests`    | Validación de un formulario y sus mensajes en español.                                                                | Uno por formulario (`Store…`, `Update…`).         |
| `Services`         | Lógica del negocio: guardar, calcular, armar listas. Se puede reutilizar desde otros controladores, comandos o tests. | Un servicio por módulo (`PropiedadService`).      |
| `Models`           | Un modelo Eloquent por tabla, con sus relaciones (`$propiedad->direccion`, `$persona->roles`).                        | Nombre en singular. Llave `id_<tabla>`.           |
| `Support`          | Utilidades sin estado que usa cualquier módulo: `Rut` (dígito verificador y formato), `LimitesSubida`.                | Sin acceso a la petición web.                     |

### Frontend (`resources/js/`)

| Carpeta       | Qué contiene                                                                                                                                   |
| ------------- | ---------------------------------------------------------------------------------------------------------------------------------------------- |
| `pages/`      | Las **vistas**: una página por ruta. Solo arman los componentes.                                                                               |
| `components/` | Piezas visuales (`.tsx`). `components/ui/` son los componentes base (botón, input…); no se editan salvo para cambiar el estilo de toda la app. |
| `hooks/`      | Funciones `use…` con el estado y el comportamiento de una pantalla (validar, enviar, mostrar errores).                                         |
| `lib/`        | JavaScript puro, sin React: reglas de validación, tipos, formatos. Equivale a `Utils`.                                                         |
| `layouts/`    | El marco de la página: menú lateral, cabecera, layout del login.                                                                               |
| `types/`      | Tipos de TypeScript compartidos por toda la app.                                                                                               |

## Carpetas que NO se editan a mano

| Carpeta                                                                    | Por qué                                                                                                                                |
| -------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------- |
| `resources/js/routes/`, `resources/js/actions/`, `resources/js/wayfinder/` | Las genera **Wayfinder** desde las rutas de Laravel: `store(team)` en React = `POST /{team}/propiedades`. Se regeneran solas con Vite. |
| `vendor/`, `node_modules/`                                                 | Dependencias de Composer y npm.                                                                                                        |
| `public/build/`                                                            | Resultado de `npm run build`.                                                                                                          |

## Carpetas que vienen del kit de inicio de Laravel

Estas carpetas las trajo el kit **React + equipos** y sirven para el login, el perfil de usuario y
los equipos. No son parte de los módulos del negocio:

`app/Actions/Fortify`, `app/Actions/Teams`, `app/Concerns`, `app/Data`, `app/Enums`,
`app/Policies`, `app/Rules`, `app/Http/Responses`, `app/Http/Controllers/Teams`,
`app/Http/Controllers/Settings`, `app/Models/{User,Team,Membership,TeamInvitation}.php`.

Pendiente: si los **equipos** se reemplazan por los perfiles de `persona_roles`, la mayoría de estas
carpetas se elimina.

## Base de datos

- **Llaves:** la primaria es `id_<tabla en singular>` (`id_region`, `id_persona`); la foránea es
  `id_<relación>` (`id_comuna`, `id_propietario`). Excepción: las tablas de Laravel (`users`,
  `teams`…) y `personas.user_id`.
- **Región:** no se guarda en `direcciones`; se obtiene desde la comuna (`comunas.id_region`).
- **Documentos:** `personas.numero_documento` guarda solo el número (`12345678`) y
  `personas.digito_verificador` el dígito (`5`, `K`). En pasaporte el dígito queda vacío.
  Para mostrarlo: `$persona->documento_formateado` → `12.345.678-5`.
- **Empresas:** son filas de `personas` con documento `RUT_EMPRESA`.
- **Roles:** `persona_roles` une una persona con un rol de `entidades_roles` (Corredor, Ofertante…).
  Las acciones del negocio guardan el `id_persona_rol` de quien las hizo.
- Los cambios al esquema se hacen con **migraciones nuevas**, nunca editando las antiguas.

## Reglas de código

- Archivos de **300 líneas como máximo**. Si crece, se divide (por sección, por responsabilidad).
- Validación en el **front y en el back** con los mismos mensajes en español
  (`lib/<modulo>/` ↔ `Http/Requests/`). El back es el que manda.
- Todo lo que guarda en varias tablas va en una **transacción** dentro del servicio.

## Cómo agregar un módulo nuevo (ej. Corredores)

1. Modelos en `app/Models/` (`Corredor.php`…) con `#[Table(name, key)]` y sus relaciones.
2. `app/Services/CorredorService.php` con la lógica.
3. `app/Http/Requests/StoreCorredorRequest.php` con la validación.
4. `app/Http/Controllers/CorredorController.php` y sus rutas en `routes/web.php`.
5. Vista en `resources/js/pages/corredores/`, componentes en `components/corredores/`,
   hook en `hooks/corredores/`, reglas en `lib/corredores/`.
6. Tests en `tests/Feature/Corredores/`.
7. Opción en el menú: `resources/js/components/app-sidebar.tsx`.

## Comandos

| Comando                                        | Para qué                                                  |
| ---------------------------------------------- | --------------------------------------------------------- |
| `php artisan test`                             | Todos los tests (usan SQLite en memoria, no tocan MySQL). |
| `vendor/bin/pint`                              | Formatea el PHP.                                          |
| `vendor/bin/phpstan analyse --memory-limit=1G` | Revisa tipos en PHP.                                      |
| `npx vp check --fix`                           | Formatea y revisa el TypeScript.                          |
| `npx tsc --noEmit`                             | Revisa tipos en TypeScript.                               |
| `php artisan migrate`                          | Aplica migraciones nuevas.                                |

El servidor de desarrollo (`php artisan dev`: Vite, cola y logs) lo inicia Herd. La base MySQL
corre en DBngin, puerto 3307 (ver `.env.example`).
