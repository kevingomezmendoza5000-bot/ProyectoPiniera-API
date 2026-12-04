# API Piñera - Proyecto 01 (ITI-621)

API REST para la gestión de fincas, lotes, secciones, áreas y etapas productivas
de una empresa productora de piña. Desarrollada con Laravel, SQLite y Sanctum.

## Integrantes

- Kevin Gomez
- Samuel Aguilar
- Trilce Pérez
- Jonathan Hurtado
- Darío Fernández


## Tecnologías

- PHP 8.3 o superior y Composer
- Laravel (API REST bajo el prefijo `/api`)
- SQLite (la base de datos es el archivo `database/database.sqlite`)
- Laravel Sanctum (autenticación mediante tokens)
- Bruno (colección de pruebas en la carpeta `APIpinna-bruno/`)

## Estado de implementación

| Módulo | Estado |
|---|---|
| Modelo de datos y seeders | Implementado |
| RF-01 Gestión de fincas | Implementado |
| Seguridad y autenticación | Implementado |
| RF-02 Gestión de lotes | Implementado |
| RF-03 Gestión de secciones | Implementado |
| RF-04 Gestión de áreas | Implementado |
| RF-05 Etapas productivas | Implementado |
| RF-06 Reportes | Implementado |

## Cómo ejecutar el proyecto

```bash
git clone https://github.com/kevingomezmendoza5000-bot/ProyectoPiniera-API.git
cd ProyectoPiniera-API

composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite

# Crea las tablas y carga los datos de ejemplo en una base nueva
php artisan migrate --seed

# Levanta el servidor en http://127.0.0.1:8000
php artisan serve
```

Si ya tienes datos locales, aplica las migraciones pendientes con `php artisan migrate`.

Para reconstruir una base de pruebas con los datos de ejemplo, ejecuta:

```bash
php artisan migrate:fresh --seed
```

Este comando elimina y reconstruye las tablas existentes.
Debe utilizarse únicamente en ambientes de desarrollo y pruebas.

> Las peticiones a la API deben enviar el encabezado `Accept: application/json`.
> Para los errores de `/api/*` la API responde siempre en JSON.

## Datos de ejemplo (seeders)

| Tabla | Registros |
|---|---|
| Etapas productivas (catálogo del enunciado) | 9 |
| Fincas | 2 |
| Lotes | 4 |
| Secciones | 8 |
| Unidades productivas | 4 |
| Historial de etapas | 11 |
| Usuarios | 3 |

Usuarios de prueba (solo para desarrollo, contraseña `password123`):

| Correo | Rol |
|---|---|
| admin@pinera.test | admin |
| operador@pinera.test | operador |
| consulta@pinera.test | consulta |

## Gestión de áreas (RF-04)

La API permite consultar y actualizar las áreas clasificadas de las
secciones, así como obtener resúmenes productivos de lotes y fincas.

| Método | Endpoint | Descripción |
|---|---|---|
| PATCH | `/api/secciones/{id}/areas` | Actualizar áreas de una sección |
| GET | `/api/secciones/{id}/areas` | Consultar áreas de una sección |
| GET | `/api/lotes/{id}/resumen` | Resumen productivo del lote |
| GET | `/api/fincas/{id}/resumen` | Resumen productivo de la finca |

### Reglas de negocio

- Las áreas se expresan en hectáreas con dos decimales.
- No se permiten valores negativos.
- La suma de las áreas clasificadas no puede superar el área total.
- Se permite que la suma sea exactamente igual al área total.
- PATCH conserva los valores de los campos no enviados.
- El estado de utilización se actualiza automáticamente.
- No se permite actualizar las áreas de secciones inactivas.
- Los resúmenes excluyen las secciones inactivas.
- El resumen de finca considera únicamente los lotes activos.

### Permisos

Los roles admin, operador y consulta pueden consultar las áreas
y los resúmenes productivos.

Únicamente los roles admin y operador pueden actualizar las áreas.

Todas las solicitudes requieren un token de autenticación válido.

## Pruebas

### Colección Bruno

La colección `APIpinna-bruno/` reúne las pruebas de autenticación y de RF-01 a RF-06. Selecciona el entorno `Local` para probar contra Laravel en el puerto 8000.

La colección está organizada de la siguiente manera:

| Carpeta | Contenido |
|---|---|
| `00_Auth/` | Autenticación y seguridad |
| `01_Fincas/` | Gestión de fincas |
| `02_Lotes/` | Gestión de lotes |
| `03_Secciones/` | Gestión de secciones |
| `04_Areas/` | Gestión de áreas y resúmenes productivos |

El nombre de cada solicitud indica el código HTTP esperado.

Para ejecutar las pruebas se recomienda preparar previamente
la base de datos local mediante:

```bash
php artisan migrate:fresh --seed
```

Iniciar el servidor:

```bash
php artisan serve
```

Ejecutar primero las solicitudes de autenticación y posteriormente
las solicitudes de cada módulo en el orden establecido.

Consultar `DOCUMENTACION.md` para conocer las dependencias
y el orden detallado de ejecución de las fases anteriores.

### Pruebas de RF-04 en Bruno

1. Seleccionar el ambiente Local.
2. Ejecutar Login Admin 200 de la carpeta `00_Auth`.
3. Abrir la carpeta `04_Areas`.
4. Ejecutar las nueve solicitudes en orden.

| Solicitud | HTTP esperado |
|---|---|
| Setup Finca RF04 | 201 |
| Setup Lote RF04 | 201 |
| Setup Seccion RF04 | 201 |
| Areas Update 200 | 200 |
| Areas Update 422 suma excedida | 422 |
| Areas Update 422 negativas | 422 |
| Areas Show 200 | 200 |
| Lote Resumen 200 | 200 |
| Finca Resumen 200 | 200 |

Resultado de las pruebas de RF-04: 9 de 9 solicitudes correctas.

### Colección completa en Bruno

Abre `APIpinna-bruno/` y selecciona el entorno `Local`. La colección reúne 108 solicitudes para autenticación, permisos, CRUD de fincas, lotes y secciones, gestión de áreas, etapas, unidades, historial y reportes.

Ejecuta las carpetas desde `00_Auth` hasta `08_Revocacion` con una base de pruebas sembrada. Para ejecutar toda la colección con el límite de 60 solicitudes por usuario por minuto, deja 1100 ms entre solicitudes. Desde la carpeta de la colección, puedes hacerlo con Bruno CLI:

```bash
bru run -r --env Local --delay 1100
```

### Pruebas automáticas

Usan una base de datos en memoria, por lo que no modifican
`database.sqlite`.

Ejecutar todas las pruebas del proyecto:

```bash
php artisan test
```

Ejecutar únicamente las pruebas de gestión de áreas y resúmenes:

```bash
php artisan test --filter=AreasApiTest
```

RF-04 incorpora 17 pruebas automatizadas para verificar las
actualizaciones, validaciones, permisos, estados de utilización
y resúmenes productivos.

## Estructura del repositorio

| Ruta | Contenido |
|---|---|
| `app/Models/` | Modelos Eloquent (Finca, Lote, Seccion, EtapaProductiva, UnidadProductiva, HistorialEtapa) |
| `app/Http/Controllers/Api/` | Controladores de la API |
| `app/Http/Resources/` | Formato JSON de las respuestas |
| `database/migrations/` | Creación de las tablas (mecanismo de creación de la base de datos) |
| `database/seeders/` | Datos de ejemplo |
| `routes/api.php` | Rutas de la API |
| `docs/` | Diagrama entidad-relación |
| `APIpinna-bruno/` | Colección completa de autenticación y RF-01 a RF-06 con entorno Local |
| `tests/` | Pruebas automáticas |
| `DOCUMENTACION.md` | Documentación técnica y de endpoints |

## Documentación

Ver [DOCUMENTACION.md](DOCUMENTACION.md): modelo de datos, endpoints,
códigos HTTP y decisiones de diseño.

La documentación específica de gestión de áreas (RF-04) se encuentra
en la sección 10 del documento técnico.

El diagrama entidad-relación está en `docs/diagrama-er.md` y
`docs/diagrama-er.png`.