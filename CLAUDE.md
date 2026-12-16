# CLAUDE.md: reglas del proyecto TuCorredor

Instrucciones para Claude Code (y para cualquier persona que programe aquí). Antes de cambiar algo,
lee el documento que corresponda:

- `ESTRUCTURA.md`: carpetas, MVC y cómo agregar un módulo.
- `VALIDACIONES.md`: cómo se valida (frontend + backend) y cómo se muestran los errores.
- `ROLES_Y_PERFILES.md`: personas, empresas, roles y elección de perfil.
- `README.md`: cómo levantar el proyecto y usuarios de prueba.

## Con quién trabajas

- El equipo habla **español**: respuestas, mensajes de la interfaz, comentarios y documentos en español.
- Conocen **React con JSX** y algo de JavaScript, pero **poco TypeScript**. Al explicar código TSX,
  hazlo paso a paso y compáralo con JSX cuando ayude.
- Prefieren un orden **MVC clásico** (como su otro proyecto, Farmaquinta): controladores cortos,
  lógica en `app/Services`, un modelo Eloquent por tabla.
- Si algo se puede hacer más simple, hazlo simple. No agregues capas (clases, carpetas, abstracciones)
  que solo envuelven una línea.

## Reglas de código

1. **Máximo 300 líneas por archivo.** Si crece, divídelo por sección o responsabilidad.
2. **Validar siempre en los dos lados** (ver `VALIDACIONES.md`): frontend en `resources/js/lib/<modulo>/`,
   backend en `app/Http/Requests/`. Mismas reglas, mismo mensaje en español.
3. **Un módulo, el mismo nombre en cada capa** (ver `ESTRUCTURA.md`): `PropiedadController`,
   `PropiedadService`, `Propiedad`, `pages/propiedades/`, `components/propiedades/`, `hooks/propiedades/`,
   `lib/propiedades/`, `tests/Feature/Propiedades/`.
4. **Controladores cortos**: reciben, llaman al service, responden. La lógica va en `app/Services/`.
5. **Todo lo que guarda en varias tablas va en una transacción** dentro del service.
6. **No editar** `resources/js/routes/`, `resources/js/actions/` ni `resources/js/wayfinder/`
   (las genera Wayfinder).

## Comentarios en el código

Cada archivo que se crea o se modifica de forma importante lleva un **comentario inicial en español**
que diga:

- **qué hace** el archivo, en una o dos líneas;
- **qué tablas** toca (si aplica);
- **su par** en la otra capa (el Request del backend ↔ el archivo de `lib/` del frontend; la página ↔ su controlador).

Dentro del archivo, comenta el **por qué** de lo que no es obvio (una regla de negocio, un caso borde),
no lo que el código ya dice. Ejemplo del estilo:

```php
/**
 * Inicio de sesión con RUT y contraseña.
 *
 * Tablas: personas (numero_documento + digito_verificador, tipo RUT) → users (password).
 * Las empresas (RUT_EMPRESA) no inician sesión: entran las personas que trabajan para ellas.
 */
class LoginService
```

```tsx
/**
 * Campo de RUT: agrega puntos y guion mientras se escribe, acepta solo dígitos y K,
 * limita el largo y avisa al salir del campo si el dígito verificador no corresponde.
 */
```

## Base de datos

- MySQL `tucorredor_db` en **DBngin, puerto 3307**, usuario `root` sin contraseña (local).
- **Llaves**: primaria `id_<tabla en singular>` (`id_persona`), foránea `id_<relación>`
  (`id_comuna`, `id_propietario`). Las tablas de Laravel (`users`, `teams`…) y `personas.user_id` no siguen esta regla.
- **RUT**: `numero_documento` (solo dígitos, texto) + `digito_verificador` (0-9 o K). Usa `App\Support\Rut`
  en PHP y `resources/js/lib/rut.ts` en React. Nunca guardes el RUT con puntos.
- **Cambios al esquema: siempre una migración nueva**, nunca editar una ya aplicada.
- **Antes de migrar o modificar datos en MySQL, haz un respaldo** en `storage/app/` con `mysqldump`
  (`/Users/Shared/DBngin/mysql/<versión>/bin/mysqldump -h127.0.0.1 -P3307 -uroot tucorredor_db`).
- No borres datos reales sin preguntar; si encuentras datos inconsistentes, infórmalos y propone qué hacer.

## Entorno local

- El sitio corre en **Herd**: http://tucorredor.test. Vite, la cola y los logs los levanta Herd
  (`php artisan dev`, botón **Start** en su panel). No levantes otro `npm run dev` sin avisar: ocuparía
  el puerto 5173.
- Login de prueba: RUT **21.763.279-K**, contraseña **Tucorredor** (ver `UsuariosSeeder.php`).
- Los tests usan SQLite en memoria y no tocan MySQL.

## Antes de dar algo por terminado

Ejecuta y revisa que todo pase:

```bash
php artisan test
vendor/bin/pint --dirty
vendor/bin/phpstan analyse --memory-limit=1G
npx tsc --noEmit
npx vp check --fix
```

Si el cambio es visible, pruébalo también en el navegador.

## Git

- **No hagas commit ni push sin que lo pidan.** Al terminar, di qué archivos cambiaste.
- `main` es la rama que baja el equipo: no se sube nada a `main` si los tests no pasan.
  GitHub Actions corre `composer ci:check` en cada push.
- Mensajes de commit en español, describiendo qué cambia y por qué.
