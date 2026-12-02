# Diagrama entidad-relación

```mermaid
erDiagram
    FINCAS ||--o{ LOTES : "tiene"
    LOTES ||--o{ SECCIONES : "tiene"
    SECCIONES ||--o{ UNIDADES_PRODUCTIVAS : "tiene"
    SECCIONES ||--o{ HISTORIAL_ETAPAS : "registra"
    UNIDADES_PRODUCTIVAS ||--o{ HISTORIAL_ETAPAS : "registra"
    ETAPAS_PRODUCTIVAS ||--o{ HISTORIAL_ETAPAS : "clasifica"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        string rol
    }
    FINCAS {
        bigint id PK
        string nombre
        string codigo UK
        string ubicacion
        decimal area_total_ha
        string estado "activa o inactiva"
        date fecha_registro
    }
    LOTES {
        bigint id PK
        bigint finca_id FK
        string codigo "unico dentro de la finca"
        string nombre
        decimal area_total_ha
        string estado
    }
    SECCIONES {
        bigint id PK
        bigint lote_id FK
        string codigo "unico dentro del lote"
        string nombre
        decimal area_total_ha
        string estado_utilizacion
        date fecha_registro
        decimal area_sin_preparar_ha
        decimal area_preparada_ha
        decimal area_sembrada_ha
        decimal area_disponible_ha
    }
    ETAPAS_PRODUCTIVAS {
        bigint id PK
        string nombre UK
    }
    UNIDADES_PRODUCTIVAS {
        bigint id PK
        bigint seccion_id FK
        decimal area_ha
        date fecha_siembra
    }
    HISTORIAL_ETAPAS {
        bigint id PK
        bigint seccion_id FK
        bigint unidad_productiva_id FK
        bigint etapa_productiva_id FK
        date fecha_inicio
        date fecha_fin "vacia si es la etapa actual"
        string observaciones
        string estado
    }
```
