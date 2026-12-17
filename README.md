# TuCorredor

Plataforma de gestión inmobiliaria: propiedades, corredores, propietarios, compradores, negociaciones
y contratos.

**Tecnologías:** Laravel 13 (PHP 8.4) · Inertia 3 · React 19 con TypeScript · Tailwind 4 · MySQL.

## Documentación del proyecto

| Archivo                    | Qué explica                                                                 |
| -------------------------- | --------------------------------------------------------------------------- |
| `README.md`                | Este archivo: cómo levantar el proyecto y entrar.                           |
| `docs/ESTRUCTURA.md`       | Carpetas, MVC, dónde va cada cosa y cómo agregar un módulo.                 |
| `docs/VALIDACIONES.md`     | Reglas de validación (siempre en frontend y backend) y mensajes.            |
| `docs/ROLES_Y_PERFILES.md` | Personas, empresas, roles y cómo se elige el perfil al entrar.              |
| `CLAUDE.md`                | Reglas del proyecto para Claude Code (y para cualquiera que programe aquí). |

## Requisitos

| Herramienta        | Para qué        | Mac                              | Windows                            |
| ------------------ | --------------- | -------------------------------- | ---------------------------------- |
| PHP 8.4 + Composer | Backend         | [Herd](https://herd.laravel.com) | Herd para Windows o PHP + Composer |
| MySQL 9            | Base de datos   | [DBngin](https://dbngin.com)     | DBngin, XAMPP o MySQL Installer    |
| Node 22 + npm      | Frontend (Vite) | nodejs.org (o desde Herd)        | nodejs.org                         |
| Git                | Código          | incluido en macOS                | git-scm.com                        |

## Puesta en marcha (primera vez)

```bash
# 1. Bajar el código
git clone https://github.com/renatoriveros/tucorredor.git
cd tucorredor

# 2. Dependencias
composer install
npm install

# 3. Configuración
cp .env.example .env          # en Windows: copy .env.example .env
php artisan key:generate
```

**4. Base de datos.** En DBngin (o tu MySQL) crea la base `tucorredor_db`. El `.env.example` ya apunta a:

```
DB_HOST=127.0.0.1
DB_PORT=3307        # cambia a 3306 si tu MySQL usa el puerto por defecto
DB_DATABASE=tucorredor_db
DB_USERNAME=root
DB_PASSWORD=
```

```bash
# 5. Tablas y datos
php artisan migrate --seed    # crea las tablas, catálogos, datos demo y usuarios de prueba
php artisan storage:link      # para ver las fotos subidas de las propiedades
```

**6. Levantar el sitio**

- **Mac con Herd:** agrega la carpeta del proyecto en Herd (o deja el proyecto dentro de `~/Herd`).
  El sitio queda en **http://tucorredor.test**. En el panel de Herd presiona **Start** en
  `php artisan dev` (levanta Vite, la cola y los logs).
- **Sin Herd (Windows u otro):** en dos terminales:
    ```bash
    php artisan serve    # backend en http://127.0.0.1:8000
    npm run dev          # frontend (Vite)
    ```
    y en `.env` usa `APP_URL=http://127.0.0.1:8000`.

## Entrar al sistema

El inicio de sesión es con **RUT y contraseña** (el RUT se escribe con o sin puntos).

| Usuario         | RUT          | Contraseña   | Perfil                  |
| --------------- | ------------ | ------------ | ----------------------- |
| Renato Riveros  | 21.763.279-K | `Tucorredor` | Corredor y Propietario  |
| Carla Muñoz     | 16.234.567-2 | `password`   | Corredor                |
| Diego Fuentes   | 13.876.543-1 | `password`   | Corredor                |
| Andrea Soto     | 10.987.654-2 | `password`   | Propietaria (Ofertante) |
| Jorge Navarro   | 9.345.678-5  | `password`   | Propietario (Ofertante) |
| Valentina Reyes | 20.123.456-5 | `password`   | Demandante              |

Son datos de desarrollo: vienen de `database/seeders/DemoSeeder.php` y `UsuariosSeeder.php`.

## Comandos del día a día

| Comando                                                                     | Para qué                                                           |
| --------------------------------------------------------------------------- | ------------------------------------------------------------------ |
| `git pull` y luego `composer install`, `npm install`, `php artisan migrate` | Traer los cambios del equipo                                       |
| `php artisan test`                                                          | Correr todos los tests (no tocan tu MySQL: usan SQLite en memoria) |
| `composer ci:check`                                                         | Todo lo que revisa GitHub antes de aceptar un cambio               |
| `vendor/bin/pint`                                                           | Formatear el PHP                                                   |
| `npx vp check --fix`                                                        | Formatear y revisar el TypeScript                                  |
| `php artisan migrate:status`                                                | Ver qué migraciones faltan por aplicar                             |

## Problemas frecuentes

| Síntoma                                       | Causa y solución                                                                         |
| --------------------------------------------- | ---------------------------------------------------------------------------------------- |
| `tucorredor.test` no carga                    | El servidor de Herd está detenido: abre Herd o ejecuta `herd restart`.                   |
| La página se ve sin estilos o en inglés       | Vite no está corriendo: **Start** en el panel de Herd (o `npm run dev`).                 |
| `SQLSTATE[HY000] [2002] Connection refused`   | MySQL no está encendido en DBngin, o el puerto del `.env` no coincide.                   |
| Las fotos de propiedades no se ven            | Falta `php artisan storage:link`.                                                        |
| "Las imágenes suman X MB y el máximo es 8 MB" | Límite de PHP: súbelo en Herd → Settings → PHP (`upload_max_filesize`, `post_max_size`). |
| Error 419 al enviar un formulario             | La sesión expiró: recarga la página.                                                     |
