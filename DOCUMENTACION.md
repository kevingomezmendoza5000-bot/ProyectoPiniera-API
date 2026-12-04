# Documentación técnica - API Piñera

Proyecto 01 de ITI-621 Tecnologías y Sistemas Web III. API REST para administrar la
estructura organizacional y productiva de una empresa dedicada al cultivo de piña:

```
Finca -> Lote -> Sección -> Unidad productiva -> Etapa productiva (con historial)
```

## 1. Estado de implementación

| Módulo | Estado |
|---|---|
| Modelo de datos (migraciones, modelos, seeders, diagrama ER) | Hecho |
| RF-01 Gestión de fincas | Hecho |
| Seguridad (tokens, roles, límite de solicitudes) | Hecho (Fase 2) |
| RF-02 Lotes y RF-03 Secciones | Hecho (Fase 3) |
| RF-04 Áreas | Pendiente |
| RF-05 Etapas productivas y RF-06 Reportes | Pendiente |

## 2. Modelo de datos

El diagrama entidad-relación está en `docs/diagrama-er.md` (Mermaid) y
`docs/diagrama-er.png`.

| Tabla | Campos | Restricciones |
|---|---|---|
| `users` | id, name, email, password, rol | `email` único. Rol por defecto `consulta` |
| `fincas` | id, nombre, codigo, ubicacion, area_total_ha, estado, fecha_registro | `codigo` único. `estado` por defecto `activa` |
| `lotes` | id, finca_id, codigo, nombre, area_total_ha, estado | FK a `fincas`. `codigo` único dentro de cada finca. `estado` por defecto `activo` |
| `secciones` | id, lote_id, codigo, nombre, area_total_ha, estado_utilizacion, fecha_registro, area_sin_preparar_ha, area_preparada_ha, area_sembrada_ha, area_disponible_ha | FK a `lotes`. `codigo` único dentro de cada lote. Las áreas por defecto son 0 |
| `etapas_productivas` | id, nombre | `nombre` único |
| `unidades_productivas` | id, seccion_id, area_ha, fecha_siembra | FK a `secciones` |
| `historial_etapas` | id, seccion_id, unidad_productiva_id, etapa_productiva_id, fecha_inicio, fecha_fin, observaciones, estado | FK a `secciones`, `unidades_productivas` y `etapas_productivas`. `fecha_fin` vacía = etapa actual |

Las áreas son columnas `decimal(10,2)` y se expresan en hectáreas.

El mecanismo de creación de la base de datos son las migraciones y los seeders:

```bash
php artisan migrate:fresh --seed
```

## 3. Formato general de la API

- Prefijo: `/api`. Todas las respuestas son JSON, incluidos los errores.
- Las respuestas de recursos vienen envueltas en `data`.
- Los valores de área se devuelven como número y las fechas como `YYYY-MM-DD`.
- Zona horaria de la aplicación: `America/Costa_Rica`.

### Códigos HTTP

| Código | Cuándo se usa |
|---|---|
| 200 | Consulta, actualización y eliminación lógica correctas |
| 201 | Recurso creado |
| 401 | Credenciales inválidas, token ausente, inválido o revocado |
| 403 | Sin permisos para la acción |
| 404 | El recurso no existe: `{"message": "Recurso no encontrado"}` |
| 422 | Datos inválidos: `{"message": "...", "errors": {"campo": ["..."]}}` |
| 429 | Límite de solicitudes excedido |

## 4. Endpoints implementados: fincas (RF-01)

| Método | Endpoint | Descripción |
|---|---|---|
| GET | `/api/fincas` | Lista las fincas. Por defecto solo las activas |
| POST | `/api/fincas` | Registra una finca |
| GET | `/api/fincas/{id}` | Consulta una finca (también si está inactiva) |
| PUT / PATCH | `/api/fincas/{id}` | Actualiza una finca |
| DELETE | `/api/fincas/{id}` | Eliminación lógica: la deja `inactiva` |
| GET | `/api/fincas/{id}/lotes` | Lista los lotes de la finca. Por defecto solo los activos |
| GET | `/api/fincas/{id}/resumen` | Resumen productivo de la finca |

### GET /api/fincas

Parámetro opcional `estado`: `activa` (por defecto), `inactiva` o `todas`. Cualquier otro
valor responde 422.

```json
{
  "data": [
    {
      "id": 1,
      "nombre": "Finca El Pinar",
      "codigo": "FIN-001",
      "ubicacion": "Pital, San Carlos, Alajuela",
      "area_total_ha": 120,
      "estado": "activa",
      "fecha_registro": "2026-01-15"
    }
  ]
}
```

### POST /api/fincas

| Campo | Regla |
|---|---|
| `nombre` | Obligatorio, texto, máximo 255 |
| `codigo` | Obligatorio, texto, máximo 50, único |
| `ubicacion` | Obligatorio, texto, máximo 255 |
| `area_total_ha` | Obligatorio, numérico, mayor que 0 |
| `estado` | Opcional: `activa` o `inactiva`. Por defecto `activa` |
| `fecha_registro` | Opcional, fecha. Por defecto la fecha de hoy |

Solicitud:

```json
{
  "nombre": "Finca Prueba",
  "codigo": "FIN-003",
  "ubicacion": "Sarapiquí, Heredia",
  "area_total_ha": 60
}
```

Respuesta `201`:

```json
{
  "data": {
    "id": 3,
    "nombre": "Finca Prueba",
    "codigo": "FIN-003",
    "ubicacion": "Sarapiquí, Heredia",
    "area_total_ha": 60,
    "estado": "activa",
    "fecha_registro": "2026-12-02"
  }
}
```

Respuesta `422` (ejemplo, código repetido):

```json
{
  "message": "The codigo has already been taken.",
  "errors": { "codigo": ["The codigo has already been taken."] }
}
```

### PUT / PATCH /api/fincas/{id}

Usa las mismas reglas que el registro, pero todos los campos son opcionales
(`PATCH` actualiza solo los campos enviados). El `codigo` debe seguir siendo único,
ignorando la propia finca. Responde `200` con la finca actualizada.

### DELETE /api/fincas/{id}

Eliminación lógica: no borra la fila, cambia el `estado` a `inactiva`. Responde `200`:

```json
{ "message": "Finca desactivada correctamente (eliminación lógica)" }
```

### GET /api/fincas/{id}/lotes

Parámetro opcional `estado`: `activo` (por defecto), `inactivo` o `todos`.

```json
{
  "data": [
    { "id": 1, "finca_id": 1, "codigo": "L-01", "nombre": "Lote Norte", "area_total_ha": 50, "estado": "activo" },
    { "id": 2, "finca_id": 1, "codigo": "L-02", "nombre": "Lote Sur", "area_total_ha": 40, "estado": "activo" }
  ]
}
```

### GET /api/fincas/{id}/resumen

Versión inicial del resumen productivo. Considera solo los lotes activos y las secciones
cuyo estado de utilización no es `inactiva`.

```json
{
  "data": {
    "finca": { "id": 1, "nombre": "Finca El Pinar", "codigo": "FIN-001", "...": "..." },
    "cantidad_lotes": 2,
    "cantidad_secciones": 5,
    "secciones_en_produccion": 2,
    "areas_ha": {
      "total_secciones": 90,
      "sin_preparar": 28,
      "preparada": 15,
      "sembrada": 27,
      "disponible": 20
    }
  }
}
```

`secciones_en_produccion` cuenta las secciones con área sembrada mayor que 0.

## 5. Endpoints del enunciado pendientes

| Método | Endpoint | Módulo |
|---|---|---|
| PATCH | `/api/secciones/{id}/areas` | RF-04 |
| GET | `/api/secciones/{id}/areas` | RF-04 |
| POST | `/api/etapas-productivas` | RF-05 |
| POST | `/api/unidades-productivas` | RF-05 |
| PATCH | `/api/unidades-productivas/{id}/etapa` | RF-05 |
| GET | `/api/unidades-productivas/{id}/historial` | RF-05 |
| GET | `/api/reportes/areas-por-finca` | RF-06 |
| GET | `/api/reportes/produccion-por-etapa` | RF-06 |

## 6. Decisiones de diseño y reglas de negocio

1. **Tecnología.** El enunciado menciona JSON Server en "Endpoints esperados". Se
   aclaró con el profesor que la API se desarrolla con Laravel, por lo que se usa
   Laravel con SQLite y Sanctum, manteniendo las rutas del enunciado.
2. **Eliminación lógica con el campo `estado`.** El enunciado ya define un estado en
   finca, lote y sección, y pide eliminarlos lógicamente. `DELETE` cambia el estado a
   inactivo y no borra la fila. Los listados muestran por defecto solo los registros
   activos y la finca inactiva se puede consultar por id. En secciones, "inactiva" es
   un valor de `estado_utilizacion`.
3. **Áreas de la sección.** Se guardan cuatro columnas: sin preparar, preparada,
   sembrada y disponible sin preparación ni siembra. La regla es que su suma no puede
   superar el área total de la sección (422). El enunciado describe "sin preparar" y
   "disponible" de forma muy parecida; con cuatro columnas el modelo funciona con
   cualquier interpretación.
4. **Etapas y unidades productivas.** Las etapas se asocian a la unidad productiva,
   que es una subdivisión sembrada de una sección. Así una sección puede tener
   superficies sembradas en fechas distintas. El historial guarda también la sección,
   porque el enunciado la incluye entre los datos mínimos del registro. La etapa
   actual de una unidad es la fila del historial sin `fecha_fin`. Una sección sin área
   sembrada no se considera en producción.
5. **Códigos únicos.** El código de finca es único en el sistema, el de lote es único
   dentro de su finca y el de sección dentro de su lote. El nombre de la etapa es
   único.
6. **Sin `created_at` ni `updated_at`.** El enunciado no los pide. La fecha de
   registro existe solo en finca y sección, como indica el enunciado.
7. **Usuarios.** La tabla `users` no se relaciona con las demás: sirve para la
   autenticación y para los permisos por rol (`admin`, `operador`, `consulta`). Los
   roles se definen en la Fase 2.
8. **Resumen de finca.** Cuenta solo lotes activos y secciones no inactivas.
9. **Zona horaria.** `America/Costa_Rica`, para que la fecha de registro por defecto
   sea la del día local.

## 7. Pruebas

- **Bruno (`bruno/`).** 20 solicitudes sobre fincas, con aserciones del código HTTP y
  del cuerpo. Resultado: 20 de 20 correctas.
- **Pruebas automáticas (`tests/Feature/FincaApiTest.php`).** 20 pruebas sobre el
  CRUD de fincas, la eliminación lógica, los lotes y el resumen. Resultado:
  20 aprobadas.


### Pruebas de la Fase 3

- **Pruebas automaticas (`tests/Feature/LoteSeccionApiTest.php`).** 24 pruebas sobre el CRUD de lotes y secciones, unicidad de codigos, eliminacion logica, filtros y permisos por rol.
- **Pruebas de seguridad (`tests/Feature/LoteSeccionSeguridadTest.php`).** 5 pruebas: rutas sin token (401), consulta sin permisos de escritura (403), cambio de estado de lote solo para admin, campos protegidos de la seccion y filtro `disponible`.
- **Bruno (`bruno/02_Lotes/` y `bruno/03_Secciones/`).** 20 y 21 solicitudes, con aserciones de codigo HTTP y cuerpo.
- **Resultado general:** `php artisan test` con 64 pruebas aprobadas (285 aserciones).

Orden recomendado en Bruno: `migrate:fresh --seed`, `00_Auth`, un `05 Login Consulta` suelto, `01_Fincas`, `02_Lotes` y `03_Secciones`. El Logout de `00_Auth` revoca el token de consulta y el login permite 5 intentos por minuto.

## 8. Seguridad de la API (Fase 2)

### 8.1. Autenticación mediante Laravel Sanctum

La API utiliza Laravel Sanctum para autenticar usuarios mediante
tokens de acceso personal.

El modelo User incorpora el trait HasApiTokens para generar y
administrar los tokens almacenados en personal_access_tokens.

Las rutas protegidas requieren un Bearer Token válido.

### 8.2. Endpoints de autenticación

| Método | Endpoint | Autenticación | Descripción |
|---|---|---|---|
| POST | `/api/login` | Pública | Genera un token de acceso |
| POST | `/api/logout` | Bearer Token | Revoca el token utilizado |
| GET | `/api/me` | Bearer Token | Devuelve el usuario autenticado |
| GET | `/api/user` | Bearer Token | Devuelve el usuario autenticado |

### 8.3. Inicio de sesión

Solicitud POST `/api/login`:

```json
{
  "email": "admin@pinera.test",
  "password": "password123"
}
```

Respuesta HTTP 200 (ejemplo):

```json
{
  "data": {
    "token": "TOKEN_GENERADO",
    "user": {
      "id": 1,
      "name": "Administrador",
      "email": "admin@pinera.test",
      "rol": "admin"
    }
  }
}
```

El token debe enviarse en las solicitudes protegidas:

```http
Authorization: Bearer TOKEN_GENERADO
Accept: application/json
```

Las credenciales incorrectas devuelven HTTP 401.
Los campos obligatorios ausentes o inválidos devuelven HTTP 422.

### 8.4. Autorización basada en roles (RBAC)

Se implementó el middleware VerificarRol, registrado con el alias
rol en bootstrap/app.php.

Matriz de permisos para los recursos de fincas:

| Método HTTP | Admin | Operador | Consulta |
|---|---|---|---|
| GET | Permitido | Permitido | Permitido |
| POST | Permitido | Permitido | Denegado |
| PUT | Permitido | Permitido | Denegado |
| PATCH | Permitido | Permitido | Denegado |
| DELETE | Permitido | Denegado | Denegado |

Los usuarios autenticados sin permisos reciben HTTP 403.

```json
{
  "message": "No tiene permisos para realizar esta acción"
}
```

Los tres roles pueden consultar su usuario autenticado y cerrar sesión.

### 8.5. Protección de rutas

Las rutas protegidas utilizan los siguientes middleware:

- `auth:sanctum`: autenticación mediante tokens.
- `throttle:api`: límite de solicitudes.
- `rol:admin,operador`: creación y actualización de fincas.
- `rol:admin`: eliminación lógica de fincas.

Las consultas requieren autenticación y están disponibles para
los tres roles.

### 8.6. Rate Limiting

Los límites se configuran en app/Providers/AppServiceProvider.php.

| Tipo | Límite | Identificación |
|---|---|---|
| Login | 5 solicitudes por minuto | Dirección IP |
| API protegida | 60 solicitudes por minuto | Usuario o IP como alternativa |

Al superar estos límites, la API devuelve HTTP 429.

Ambos límites fueron comprobados mediante pruebas automatizadas.

### 8.7. Cierre de sesión

El endpoint POST `/api/logout` revoca el token utilizado en la solicitud.

Respuesta HTTP 200:

```json
{
  "message": "Sesión cerrada correctamente"
}
```

Las solicitudes posteriores que utilicen el token revocado
reciben HTTP 401.

### 8.8. Usuarios de prueba

| Usuario | Correo | Rol |
|---|---|---|
| Administrador | admin@pinera.test | admin |
| Operador | operador@pinera.test | operador |
| Consulta | consulta@pinera.test | consulta |

Contraseña de prueba: `password123`.

Estas credenciales son exclusivamente para desarrollo y pruebas
locales. No deben utilizarse en producción.

### 8.9. Archivos principales de seguridad

| Archivo | Responsabilidad |
|---|---|
| `app/Models/User.php` | Integración de Sanctum |
| `app/Http/Controllers/Api/AuthController.php` | Login, logout y usuario autenticado |
| `app/Http/Middleware/VerificarRol.php` | Validación de permisos |
| `app/Providers/AppServiceProvider.php` | Rate Limiting |
| `bootstrap/app.php` | Registro del middleware |
| `routes/api.php` | Protección de rutas |
| `tests/Feature/SeguridadApiTest.php` | Pruebas de seguridad |
| `tests/Feature/FincaApiTest.php` | Pruebas de fincas autenticadas |
| `bruno/00_Auth/` | Solicitudes de autenticación |
| `bruno/collection.bru` | Configuración del Bearer Token |

### 8.10. Resultados de las pruebas

| Tipo de prueba | Aprobadas | Fallidas |
|---|---:|---:|
| Laravel - Ejemplos | 2 | 0 |
| Laravel - Fincas | 20 | 0 |
| Laravel - Seguridad | 13 | 0 |
| Bruno - Autenticación | 12 | 0 |
| Bruno - Fincas | 20 | 0 |

Resultados generales:

- Laravel: 35 pruebas aprobadas y 168 aserciones.
- Seguridad: 13 pruebas aprobadas y 94 aserciones.
- Bruno: 32 de 32 solicitudes correctas.

Ejecutar todas las pruebas automatizadas:

```bash
php artisan test
```

Ejecutar únicamente las pruebas de seguridad:

```bash
php artisan test --filter=SeguridadApiTest
```

### 8.11. Ejecución de pruebas en Bruno

1. Preparar la base de datos local con `php artisan migrate:fresh --seed`.
   Este comando elimina y reconstruye las tablas existentes.
2. Iniciar el servidor con `php artisan serve`.
3. Abrir la colección bruno.
4. Seleccionar el ambiente Local.
5. Ejecutar primero la carpeta 00_Auth.
6. Ejecutar posteriormente la carpeta 01_Fincas.

Las solicitudes de fincas heredan el Bearer Token de la colección.

El token del administrador se conserva para las pruebas de fincas.
La revocación se comprueba con el token del usuario consulta.

Al repetir las pruebas de autenticación debe respetarse el límite
de cinco solicitudes de login por minuto.

## 9. Fase 3: lotes y secciones (RF-02 y RF-03)

### 9.1 Endpoints

| Metodo | Endpoint | Descripcion |
|---|---|---|
| POST | `/api/fincas/{id}/lotes` | Registra un lote en una finca |
| GET | `/api/lotes` | Lista lotes. Por defecto solo activos |
| GET | `/api/lotes/{id}` | Consulta un lote (tambien si esta inactivo) |
| PUT | `/api/lotes/{id}` | Actualiza un lote |
| PATCH | `/api/lotes/{id}` | Actualiza parcialmente un lote |
| DELETE | `/api/lotes/{id}` | Eliminacion logica: el lote pasa a `inactivo` |
| GET | `/api/lotes/{id}/secciones` | Secciones del lote. Por defecto sin las inactivas |
| GET | `/api/secciones` | Lista secciones, con filtros |
| POST | `/api/secciones` | Registra una seccion |
| GET | `/api/secciones/{id}` | Consulta una seccion (tambien si esta inactiva) |
| PUT | `/api/secciones/{id}` | Actualiza una seccion |
| PATCH | `/api/secciones/{id}` | Actualiza parcialmente una seccion |
| DELETE | `/api/secciones/{id}` | Eliminacion logica: `estado_utilizacion` pasa a `inactiva` |

Son 13 endpoints contando PUT y PATCH por separado (11 rutas nuevas).

### 9.2 Roles

| Accion | admin | operador | consulta |
|---|---|---|---|
| GET | Si | Si | Si |
| POST, PUT, PATCH | Si | Si | 403 |
| DELETE | Si | 403 | 403 |

Regla adicional: solo el admin puede cambiar el campo `estado` de un lote por PUT o PATCH. Si lo intenta un operador, responde 403.

### 9.3 Lotes

`POST /api/fincas/{id}/lotes`

```json
{ "nombre": "Lote Norte", "codigo": "L-05", "area_total_ha": 30 }
```

Reglas:

- `nombre`: obligatorio, texto, maximo 255.
- `codigo`: obligatorio, maximo 50, unico dentro de su finca. El mismo codigo en otra finca se acepta.
- `area_total_ha`: numerico, mayor que 0.
- `estado`: opcional, `activo` o `inactivo`. Por defecto `activo`.
- La finca debe existir (404) y estar activa (422 si esta inactiva).

`GET /api/lotes` acepta `?estado=activo|inactivo|todos`. Otro valor responde 422.

### 9.4 Secciones

`POST /api/secciones`

```json
{ "lote_id": 1, "nombre": "Seccion A", "codigo": "S-05", "area_total_ha": 10 }
```

Reglas:

- `lote_id`: debe existir y estar activo (422 en caso contrario).
- `codigo`: unico dentro de su lote. El mismo codigo en otro lote se acepta.
- `area_total_ha`: numerico, mayor que 0.
- `fecha_registro`: opcional, por defecto hoy.
- Al crearla, las cuatro areas quedan en 0 y `estado_utilizacion` en `sin_utilizar`.

PUT y PATCH actualizan `nombre`, `codigo`, `area_total_ha` y `fecha_registro`. No cambian `lote_id`, las areas ni `estado_utilizacion`: esos campos se descartan en silencio y la API responde 200. El `area_total_ha` no puede bajar de la suma de las cuatro areas clasificadas (422, comparando con redondeo a 2 decimales).

### 9.5 Filtros de GET /api/secciones

| Parametro | Valores | Efecto |
|---|---|---|
| `condicion` | `en_produccion` | Area sembrada mayor que 0 |
| `condicion` | `preparada` | Area preparada mayor que 0 |
| `condicion` | `sin_preparar` | Area sin preparar mayor que 0 |
| `condicion` | `disponible` | Area disponible mayor que 0 |
| `condicion` | `sin_utilizar` | `estado_utilizacion` igual a `sin_utilizar` |
| `lote_id` | numero | Solo las secciones de ese lote |
| `estado` | `activa`, `inactiva`, `todas` | Por defecto `activa` (oculta las inactivas) |

Un valor no permitido en `condicion` o `estado` responde 422. Los filtros se pueden combinar.

### 9.6 Codigos HTTP

| Codigo | Cuando |
|---|---|
| 200 | Consulta, actualizacion y eliminacion logica correctas |
| 201 | Lote o seccion creados |
| 401 | Sin token o token invalido |
| 403 | Rol sin permiso (incluye operador cambiando `estado` de un lote) |
| 404 | Lote, seccion o finca inexistente |
| 422 | Datos invalidos, codigo repetido, finca o lote inactivo, area total menor a lo clasificado, filtro invalido |

### 9.7 Decisiones

1. Eliminacion logica sin cascada: desactivar un lote no toca sus secciones. El resumen de finca ya ignora los lotes inactivos.
2. Codigo unico por padre: lote dentro de su finca, seccion dentro de su lote.
3. No se crean lotes en fincas inactivas ni secciones en lotes inactivos.
4. Las areas de una seccion no se editan en esta fase. Su actualizacion y el recalculo de `estado_utilizacion` corresponden a la Fase 4 (RF-04).
5. Los listados ocultan lo inactivo por defecto y se puede ver con el filtro de estado.

### 9.8 Duda abierta

Una seccion inactiva no se puede reactivar con los endpoints actuales. Queda pendiente decidir con el equipo si hace falta. Ademas, en la Fase 4, actualizar las areas no debe reactivar una seccion inactiva al recalcular `estado_utilizacion`.
