# API Piñera - Proyecto 01 (ITI-621)

API REST para la gestión de fincas, lotes, secciones, áreas y etapas productivas
de una empresa productora de piña. Desarrollada con Laravel, SQLite y Sanctum.

## Integrantes

- Kevin Gomez
- Samuel Aguilar
- Trilce Pérez
- Darío Fernández
- Jonathan Hurtado

## Tecnologías

- PHP 8.3 o superior y Composer
- Laravel (API REST bajo el prefijo `/api`)
- SQLite (la base de datos es el archivo `database/database.sqlite`)
- Laravel Sanctum (autenticación con tokens, se implementa en la Fase 2)
- Bruno (colección de pruebas en la carpeta `bruno/`)

## Cómo ejecutar el proyecto

```bash
git clone https://github.com/kevingomezmendoza5000-bot/ProyectoPiniera-API.git
cd ProyectoPiniera-API

composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite

# Crea las tablas y carga los datos de ejemplo
php artisan migrate:fresh --seed

# Levanta el servidor en http://127.0.0.1:8000
php artisan serve
```

Cada vez que se quiera volver a los datos de ejemplo originales se repite:

```bash
php artisan migrate:fresh --seed
```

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

## Pruebas

**Colección Bruno.** Abrir en Bruno la carpeta `bruno/`, seleccionar el ambiente
`Local` y ejecutar la carpeta `01_Fincas` con **Run**. El nombre de cada request
indica el código HTTP esperado. Requiere el servidor corriendo y los datos de
`migrate:fresh --seed`.

**Pruebas automáticas.** Usan una base de datos en memoria, por lo que no modifican
`database.sqlite`:

```bash
php artisan test
```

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
| `bruno/` | Colección de peticiones |
| `tests/` | Pruebas automáticas |
| `DOCUMENTACION.md` | Documentación técnica y de endpoints |

## Documentación

Ver [DOCUMENTACION.md](DOCUMENTACION.md): modelo de datos, endpoints, códigos HTTP y
decisiones de diseño. El diagrama entidad-relación está en `docs/diagrama-er.md` y
`docs/diagrama-er.png`.
