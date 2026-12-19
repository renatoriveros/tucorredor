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

### Por módulo y por rol

Las reglas son de la **funcionalidad** (un nombre de persona se valida igual lo registre quien lo
registre), así que viven en la carpeta del módulo. Lo que es **de cada rol** son las pantallas que
las usan y sus tests:

| Módulo                                                          | Frontend (`lib/`)                    | Backend (`Requests/`)         | Lo usa (rol) | Tests                                          |
| --------------------------------------------------------------- | ------------------------------------ | ----------------------------- | ------------ | ---------------------------------------------- |
| Propiedades (datos, dirección, mandato, características, fotos) | `lib/propiedades/`                   | `StorePropiedadRequest`       | Corredor     | `tests/Feature/Corredor/Propiedades/`          |
| Personas: buscar al dueño por documento                         | `lib/personas/documento.ts`          | `BuscarPropietarioRequest`    | Corredor     | `.../Corredor/Propiedades/PropietarioTest.php` |
| Personas: registrar al dueño                                    | `lib/personas/reglas-propietario.ts` | `RegistrarPropietarioRequest` | Corredor     | `.../Corredor/Propiedades/PropietarioTest.php` |
| Login                                                           | `lib/rut.ts`                         | `Auth/LoginRequest`           | todos        | `tests/Feature/Auth/`                          |

Cuando otro rol (ej. Propietario) necesite registrar personas, reutiliza los mismos archivos de
`lib/personas/` y `Requests/`; solo agrega su página y sus tests en su carpeta.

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

En "Crear propiedad", los campos de dirección además **quitan mientras se escribe** lo que no está en su
lista (`= ? ¡ " $ % # &`…), con `filtrarTextoDireccion`, `filtrarNumeroCalle` y `filtrarReferencia`
de `lib/propiedades/filtros.ts`. El código postal deja solo 7 dígitos y la latitud/longitud solo
dígitos, un `-` inicial y un punto (la coma pasa a punto).

### 3 b. Datos de personas (nombres, teléfono, correo)

Nunca se aceptan símbolos como `! " # $ % & / ( ) = ? ¡`. Además de validar, **el campo no deja
escribirlos**: cada input pasa por un filtro (`limpiarNombre`, `limpiarTelefono`, `limpiarEmail`
en `lib/personas/reglas-propietario.ts`). El filtro es comodidad; el backend vuelve a validar.

| Campo                  | Largo                       | Permite                                                               | Mientras se escribe                  | Expresión (PHP)                          |
| ---------------------- | --------------------------- | --------------------------------------------------------------------- | ------------------------------------ | ---------------------------------------- |
| Nombres / apellidos    | **50**, con contador `0/50` | letras con tildes y ñ, espacios, `'` y `-` (O'Higgins, Pérez-Cotapos) | se borra lo demás                    | `/^[\pL\s'-]+$/u`                        |
| Razón social (empresa) | **50**, con contador        | lo anterior más números, `.` y `,`                                    | se borra lo demás                    | `/^[\pL\pN\s.,'-]+$/u`                   |
| Teléfono               | `+` y de 8 a 15 dígitos     | **solo números**; el `+` se agrega solo                               | letras, espacios y guiones se borran | `/^\+[0-9]{8,15}$/`                      |
| Correo                 | **50**, con contador        | letras, números y `. _ + -` antes de la `@`                           | se borran espacios y símbolos        | ver `RegistrarPropietarioRequest::EMAIL` |

El teléfono se guarda tal como se ve (`+56912345678`), con el código de país.

### 3 c. Datos de la propiedad y del mandato

Mismo enfoque: un filtro impide escribir lo que nunca sirve (`lib/propiedades/filtros.ts`, lo aplica
`campo()` del hook) y las reglas de `reglas.ts` ↔ `StorePropiedadRequest` revisan al enviar.

| Campo                   | Regla                                                                                                                                                                                      | Mientras se escribe                                                                                               |
| ----------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ----------------------------------------------------------------------------------------------------------------- |
| Rol de avalúo (SII)     | **obligatorio**; `123456-1234`: hasta 6 dígitos, guion, hasta 4 dígitos (máx. 11). **No se repite en la misma comuna** (solo backend; ignora ceros a la izquierda: `04182-003` = `4182-3`) | solo números y un guion; con más de 6 números seguidos el guion se pone solo                                      |
| Año de construcción     | entre 1800 y el año actual + 5                                                                                                                                                             | no se escribe: se elige en `components/selector-anio.tsx` (grilla de 12 años con flechas), así nunca es inválido  |
| Estado de conservación  | opcional; `nueva`, `usada` o `para_remodelar` (`Propiedad::CONSERVACION`)                                                                                                                  | botones; tocar el elegido lo quita (queda sin informar)                                                           |
| Ocupación actual        | opcional; `habitada_dueno`, `arrendada` o `desocupada` (`Propiedad::OCUPACION`)                                                                                                            | botones; tocar el elegido lo quita (queda sin informar)                                                           |
| Superficie total / útil | número > 0, máx. 999.999,99 y 2 decimales; la útil no supera la total                                                                                                                      | solo números y un separador; la coma se cambia por punto (`75,5` → `75.5`); la unidad `m²` se ve dentro del campo |
| Comisión pactada        | número > 0, hasta 100 y 2 decimales                                                                                                                                                        | selector de números (`type="number"`, flechas de 0,5); no deja escribir `e + -`                                   |
| Código interno          | solo números, máx. 50 (es la numeración propia de cada corredor; opcional)                                                                                                                 | solo números                                                                                                      |
| Notas confidenciales    | máx. 1.000; texto libre salvo `% = !`                                                                                                                                                      | se quitan `% = !`                                                                                                 |

### 3 d. Operación y precio (publicaciones_propiedad)

Reglas en `lib/propiedades/reglas-publicacion.ts` ↔ `Requests/Concerns/ReglasPublicacion.php` (un trait
que usa `StorePropiedadRequest`, para que no pase de 300 líneas).

| Campo                                | Regla                                                                                                                                          | Mientras se escribe                                                                                              |
| ------------------------------------ | ---------------------------------------------------------------------------------------------------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------- |
| Operación                            | venta, arriendo o arriendo con opción de compra (sin valor por defecto)                                                                        | botones                                                                                                          |
| Moneda                               | CLP o UF (la columna admite USD, pero no se ofrece)                                                                                            | botones `UF` / `$`; se sugiere UF en venta y $ en arriendo mientras el precio está vacío                         |
| Precio                               | > 0, máx. 99.999.999.999; en CLP sin decimales, en UF hasta 2                                                                                  | se escribe a la chilena (`650.000`, `5.250,50`): punto de miles y coma decimal; muestra "Se verá como $ 650.000" |
| Gastos comunes                       | opcional, pesos enteros, de 0 a 9.999.999 (vacío se guarda 0)                                                                                  | solo números                                                                                                     |
| Título                               | obligatorio solo para enviar a revisión (o si ya está publicado); 10 a 200, letras, números y `. , ; : ' ( ) ° - /`                            | quita lo demás; contador                                                                                         |
| Descripción                          | obligatoria solo para enviar a revisión (o si ya está publicado); 30 a 3.000; admite `¡! ¿? " % $ +`, no `< > { } [ ] # & * = \| ~ ^ @ _ \ \`` | quita lo no permitido; contador                                                                                  |
| Dirección exacta / Enviar a revisión | Sí o No                                                                                                                                        | casillas                                                                                                         |

### 3 e. Características (catalogo_caracteristicas)

Cada característica se valida y se muestra según su `tipo_dato` (`validar-caracteristica.ts` ↔
`StorePropiedadRequest::reglasCaracteristicas()`; control en `seccion-caracteristicas.tsx`):

| tipo_dato  | Regla                                               | Control                                                          |
| ---------- | --------------------------------------------------- | ---------------------------------------------------------------- |
| `entero`   | 0 a 99                                              | número con flechas; no deja escribir `e + - . ,`                 |
| `decimal`  | 0 a 9.999,99, 2 decimales                           | número con flechas (0,01)                                        |
| `booleano` | `si` o `no`                                         | botones **Sí / No** (tocar el elegido lo quita)                  |
| `opciones` | uno de la lista `catalogo_caracteristicas.opciones` | hasta 3 opciones, botones pegados; más, chips (todas a la vista) |
| `texto`    | texto libre (máx. 255)                              | campo de texto                                                   |

Vacío es válido: la característica no se guarda. Las listas de opciones (Orientación Solar, Amoblado,
Cocina, Calefacción) están en `CatalogoCaracteristica` (`::ORIENTACIONES`, `::AMOBLADO`, `::COCINA`,
`::CALEFACCION`).

El catálogo completo, con id fijo, está en `database/seeders/Datos/Caracteristicas.php`: lo usan
`CatalogosSeeder` y la migración que lo completa en las bases que ya existen. Categorías: Distribución,
Equipamiento, Seguridad, Edificio o condominio y Reglas. Para agregar una característica basta una fila
nueva ahí (y una migración que la cargue): el formulario y la validación la toman solos según su `tipo_dato`.

### 3 f. Antecedentes legales (paso 3 de "Crear inmueble")

`Requests/Concerns/ReglasLegal.php` ↔ `lib/propiedades/reglas-legal.ts`. Todo es opcional.

| Campo                           | Regla                                                                                             |
| ------------------------------- | ------------------------------------------------------------------------------------------------- |
| Conservador, fojas, número, año | todo junto o nada (`required_with`); fojas hasta 6 dígitos, número hasta 7, año 1850–hoy          |
| Avalúo fiscal                   | pesos sin decimales, 1 a 99.999.999.999 (se escribe `85.000.000`)                                 |
| Seguros (hasta 5)               | tipo, compañía, póliza, cobertura (CLP sin decimales, UF hasta 2), inicio y vencimiento posterior |
| Servicios (hasta 6)             | uno por tipo (`distinct`), empresa, n° de cliente, estado; monto solo si hay deuda                |

En las listas el mensaje dice la fila: "Seguro 2: ingresa el número de póliza." (`:position` en Laravel).
Las claves de error son las de Laravel (`seguros.1.numero_poliza`) y son también el `id` del campo,
así el formulario puede enfocarlo.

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
- [ ] `maxLength` del input igual al largo de la columna (o menor, si el negocio lo pide: nombres y correos 50).
- [ ] Si hay caracteres que nunca sirven, un filtro que impida escribirlos (además de la regla).
- [ ] Test del caso válido y del inválido.
- [ ] Si el campo es nuevo en la base: migración nueva (nunca editar una antigua).
