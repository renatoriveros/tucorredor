# Validaciones en TuCorredor

**Regla principal: todo dato que entra al sistema se valida dos veces: en el frontend y en el backend.**

| Dónde                 | Para qué                                                                                 | ¿Se puede saltar?                                                                                |
| --------------------- | ---------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------ |
| **Frontend** (React)  | Avisar al usuario **al instante**, bajo el campo, sin esperar al servidor. Es comodidad. | Sí: cualquiera puede enviar datos sin pasar por la pantalla (Postman, la consola del navegador). |
| **Backend** (Laravel) | Decidir si el dato **se acepta o no**. Es la seguridad.                                  | No. Es la validación que manda.                                                                  |
| **Base de datos**     | Última barrera: largo de columnas, `UNIQUE`, llaves foráneas, `NOT NULL`.                | No, pero sus errores no son amigables: el backend debe atajarlos antes.                          |

Nunca se valida solo en el frontend. Si hay que elegir uno, el backend es obligatorio.

## Dónde vive cada validación

| Qué                                            | Frontend                                                           | Backend                                                |
| ---------------------------------------------- | ------------------------------------------------------------------ | ------------------------------------------------------ |
| Reglas de un formulario                        | `resources/js/lib/<modulo>/` (ej. `lib/propiedades/reglas.ts`)     | `app/Http/Requests/` (ej. `StorePropiedadRequest.php`) |
| Cuándo validar (al salir del campo, al enviar) | `resources/js/hooks/<modulo>/` (ej. `use-formulario-propiedad.ts`) | —                                                      |
| Cálculos compartidos (RUT)                     | `resources/js/lib/rut.ts`                                          | `app/Support/Rut.php`                                  |
| Mensajes de login                              | —                                                                  | `lang/es/auth.php`                                     |

Las reglas del frontend y del backend son **las mismas, con el mismo mensaje**. Si cambias una, cambias
la otra. Cada `Request` y cada archivo de `lib/` indica en su comentario inicial cuál es su par.

## Cómo se escribe una validación

### 1. Mensajes en español, uno por regla y por campo

Nunca el mensaje genérico de Laravel ("The field is required"). Cada regla tiene su mensaje en
`messages()` del Request:

```php
'calle.required' => 'Ingresa la calle.',
'calle.max'      => 'La calle no puede superar los 150 caracteres.',
'calle.regex'    => "La calle solo puede tener letras, números, espacios y . , ' ° - /",
```

El mensaje dice **qué hacer**, no solo qué está mal ("Ingresa la calle", no "Calle inválida").

### 2. Largo máximo igual al de la columna

El límite del formulario es el tamaño de la columna en la base (`varchar(150)` → `max:150`). En el
front se usa en `maxLength` del input y en el contador `0/150`.

### 3. Caracteres permitidos con lista blanca

Se dice **qué se permite**, no qué se prohíbe. Así se bloquean `#`, `$`, `%`, `&`, `<script>` y lo
que no se haya pensado:

| Uso                | Permite                                                 | Expresión (PHP)                |
| ------------------ | ------------------------------------------------------- | ------------------------------ |
| Texto de dirección | letras con tildes y ñ, números, espacios, `. , ' ° - /` | `/^[\pL\pN\s.,\'°\/-]+$/u`     |
| Número de calle    | letras, números, espacios, `- /` (ej. `S/N`)            | `/^[\pL\pN\s\/-]+$/u`          |
| Texto libre        | lo anterior más `; : ( )`                               | `/^[\pL\pN\s.,;:\'()°\/-]+$/u` |

En JavaScript es la misma expresión con `\p{L}\p{N}` y la bandera `u`.

### 4. Datos con dígito verificador (RUT)

- Se escribe con formato (`21.763.279-K`), pero se guarda **como texto separado**:
  `numero_documento = '21763279'`, `digito_verificador = 'K'`.
- El front formatea mientras se escribe y valida el dígito al salir del campo (`lib/rut.ts`).
- El back vuelve a validar con `Rut::esValido()` y compara texto con texto en la base.

### 5. Validaciones que dependen de la base

Que un id exista, esté activo o pertenezca a otro dato **solo se puede validar en el backend**:

```php
Rule::exists('comunas', 'id_comuna')->where('activo', true)->where('id_region', $this->integer('id_region'))
```

El front solo ofrece las opciones válidas (listas desplegables cargadas desde la base).

## Cómo se muestran los errores

| Tipo de error                                            | Cómo se muestra                                                                                          |
| -------------------------------------------------------- | -------------------------------------------------------------------------------------------------------- |
| De un campo (validación)                                 | En rojo **bajo el campo**, el campo con borde rojo, y la pantalla se lleva al primer error.              |
| De login                                                 | Bajo el campo RUT, con el **mismo mensaje** si el RUT no existe o la clave está mal (no se revela cuál). |
| Del servidor o de conexión (500, 419, 413, sin internet) | Aviso general (toast) en español. **El formulario conserva lo escrito.**                                 |
| Error inesperado al guardar                              | Se registra en el log (`report($e)`), no se guarda nada a medias (transacción) y se avisa al usuario.    |

## Tests obligatorios

Cada regla del backend tiene al menos un test en `tests/Feature/<Rol>/<Modulo>/` que comprueba:

1. Que un dato válido se acepta y se guarda.
2. Que un dato inválido se rechaza **con el mensaje exacto en español**.
3. Que al rechazarse **no se guarda nada** en la base.

Ejemplo: `tests/Feature/Corredor/Propiedades/DireccionTest.php`, `tests/Feature/Auth/LoginRutTest.php`.

## Checklist al agregar un campo nuevo

- [ ] Regla y mensaje en el `Request` del backend.
- [ ] Misma regla y mensaje en `lib/<modulo>/` del frontend.
- [ ] `maxLength` del input igual al largo de la columna.
- [ ] Test del caso válido y del inválido.
- [ ] Si el campo es nuevo en la base: migración nueva (nunca editar una antigua).
