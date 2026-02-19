# Reporte de Arquitectura y Especificaciones Técnicas

Este documento detalla la estructura actual del proyecto **Welcome Automated Email**, su consumo de recursos y especificaciones de entorno, tras la implementación del **Motor de Reglas Segmentado**.

## 1. Esquema Visual de Arquitectura

```mermaid
graph TD
    subgraph "Cliente (Usuario/Admin)"
        UI["Interfaz Pública / Panel Admin"]
        Cron["Cron Job Externo / Trigger Manual"]
    end

    subgraph "Arquitectura del Servidor (Docker Container)"
        Web["Servidor Apache"]
        API["PHP 7.3 Core"]
        DB[("Base de Datos SQLite")]
        Logs["Logs / Backups"]
    end

    subgraph "Servicios Externos"
        Mandrill["Mandrill API / Mailchimp"]
    end

    UI --> Web
    Cron --> API
    Web --> API
    API --> DB
    API --> Logs
    API --> Mandrill
```

## 2. Análisis de Consumo de "Máquina" (VPS 1GB RAM)

El sistema ha sido optimizado para ejecutarse en entornos con recursos limitados, operando de forma asíncrona mediante un motor de procesamiento ligero.

| Recurso | Consumo Estimado | Capacidad VPS | Estado |
| :--- | :--- | :--- | :--- |
| **Memoria RAM** | **~150MB** (App/Docker) + ~250MB (OS) | 1 GB | ✅ Seguro / Bajo |
| **CPU** | **< 5%** de 1 Core (Picos cortos en ejecución) | 2 Cores | ✅ Casi imperceptible |
| **Disco** | **~6.5GB** (Docker Image + SQLite + Logs/Backups) | 20 GB | ✅ Saludable (~65% libre) |

> [!TIP]
> **Eficiencia de Procesamiento**: La inclusión de reglas segmentadas no incrementa significativamente el consumo de RAM, ya que la lógica de filtrado se delega al motor de SQLite mediante índices y consultas optimizadas.

## 3. Especificidades Técnicas y Funcionalidades

### 🛠 Stack Tecnológico
- **Lenguaje**: PHP 7.3 (Seleccionado por su bajísimo consumo de recursos y compatibilidad).
- **Servidor Web**: Apache con configuración de persistencia mediante volúmenes de Docker.
- **Base de Datos**: SQLite 3. Almacenamiento local rápido sin necesidad de un motor de base de datos pesado (como MySQL) en memoria constante.

### ⚙️ Características del Motor de Automatización
- **Reglas Dinámicas Segmentadas**: El sistema evalúa el tiempo de estancia (`days_offset`) y el segmento del cliente (`Residencial`, `Negocio`, `GGCC`) para decidir qué comunicación enviar.
- **Lógica de No Duplicidad**: Uso de una tabla de progreso (`user_campaign_progress`) para garantizar que cada regla se ejecute una sola vez por usuario.
- **Seguridad**: Autenticación Bearer Token para el panel administrativo y endpoints críticos.
- **Flexibilidad de Templates**: Construcción dinámica de nombres de templates en Mandrill (`welcome-{suffix}-{segmento}`) para personalización total por segmento.

## 4. Estrategia de Mantenimiento

- **Robustez**: Se recomienda mantener el **archivo Swap de 1GB** para prevenir detenciones del contenedor Docker ante picos de carga en otros servicios del mismo VPS.
- **Logs**: Rotación automática para evitar el crecimiento excesivo del archivo de base de datos y archivos de registro.

---
*Documentación técnica actualizada el 19 de Febrero de 2026.*
