# Documentación Técnica: Motor de Reglas y Segmentación

Este documento detalla el funcionamiento lógico del motor de automatización de correos electrónicos, específicamente el sistema de **Reglas de Campaña**.

## 1. Concepto del Motor de Reglas

El sistema permite definir "disparadores" o reglas basadas en el tiempo transcurrido desde que un cliente es dado de alta en la plataforma. Cada regla evalúa a los usuarios y decide si deben recibir una comunicación específica.

### Atributos de una Regla
- **Nombre**: Identificador interno de la regla.
- **Días Offset**: Cuántos días deben pasar desde la `fecha_alta` para que el correo se envíe.
- **Segmento**: Filtro por tipo de cliente (`residencial`, `negocio`, `ggcc` o `todos`).
- **Sufijo Template**: Modificador opcional para el nombre del template en Mandrill (ej: `_dia30`).
- **Estado**: Si la regla está activa o pausada.

## 2. Diagrama de Flujo del Proceso

El siguiente diagrama describe la lógica ejecutada por el `Processor.php` cada vez que se dispara el proceso de envío (vía Cron Job o Manual).

```mermaid
flowchart TD
    Start([Inicio del Proceso]) --> GetRules[Obtener todas las Reglas ACTIVAS]
    GetRules --> LoopRules{Para cada Regla}
    
    LoopRules -- Siguiente --> RuleData[Extraer Días, Segmento y Sufijo]
    RuleData --> QueryUsers[Consultar Usuarios en DB que:]
    
    subgraph "Criterios de Selección"
    QueryUsers --> C1[Fecha Alta <= Hoy - Días Offset]
    C1 --> C2[Status != 'baja']
    C2 --> C3[No hayan recibido ESTA regla antes]
    C3 --> C4[Coincidan con el Segmento de la regla]
    end
    
    C4 --> FoundUsers{¿Usuarios encontrados?}
    
    FoundUsers -- No --> LoopRules
    
    FoundUsers -- Sí --> LoopSend{Para cada Usuario}
    LoopSend --> SendEmail[Construir Template y Enviar vía Mandrill]
    SendEmail --> Success{¿Éxito?}
    
    Success -- Sí --> RecordProgress[Registrar en user_campaign_progress]
    RecordProgress --> UpdateLegacy[Actualizar status y fecha_envio_real]
    UpdateLegacy --> LoopSend
    
    Success -- No --> LoopSend
    
    LoopSend -- Fin Usuarios --> LoopRules
    
    LoopRules -- Fin Reglas --> LogResult[Registrar Log General del Proceso]
    LogResult --> End([Fin])
```

## 3. Lógica de Segmentación y Templates

El sistema utiliza la intersección entre el segmento del cliente y el sufijo de la regla para determinar el template exacto en Mandrill.

### Construcción del Template Name
La función `enviarEmailMandrill` en `MailService.php` construye el nombre del template de la siguiente forma:
`welcome-{sufijo}-{segmento_mapeado}`

**Mapeo de Segmentos:**
- `RES` / `residencial` -> `residencial`
- `NEG` / `negocio` -> `negocios`
- `GC` / `ggcc` -> `corporativo`

*Ejemplo:* Una regla para el día 30 con segmento `negocio` y sufijo `_d30` buscará el template `welcome-d30-negocios`.

## 4. Estructura de Datos (SQLite)

### Tabla: `campaign_rules`
| Columna | Tipo | Descripción |
| :--- | :--- | :--- |
| `id` | INTEGER | PK Auto-incremental |
| `name` | TEXT | Nombre descriptivo |
| `days_offset`| INTEGER | Días disparadores |
| `active` | INTEGER | 1 = Activa, 0 = Inactiva |
| `template_suffix`| TEXT | Sufijo para Mandrill |
| `segmento` | TEXT | 'todos', 'residencial', 'negocio', 'ggcc' |

### Tabla: `user_campaign_progress`
Evita que un usuario reciba el mismo correo de una regla más de una vez.
| Columna | Tipo | Descripción |
| :--- | :--- | :--- |
| `user_id` | INTEGER | FK de la tabla `users` |
| `rule_id` | INTEGER | FK de la tabla `campaign_rules` |
| `sent_at` | DATETIME | Fecha de envío |

---
*Documentación técnica actualizada el 19 de Febrero de 2026.*
