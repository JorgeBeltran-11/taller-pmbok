# Plan técnico

- **Servicios nuevos**: `SolicitudFaseService` (solicitar, aprobar, rechazar), `EvmService` (cálculo puro, sin base de datos), `MetricasService` (texto Prometheus).
- **Middleware `MedirPeticiones`**: cuenta peticiones, errores 5xx y tiempo de respuesta en la caché; el endpoint `/metrics` no se cuenta a sí mismo.
- **Colección nueva** `solicitudes_fase`; entregables incrustados en el proyecto (se leen siempre con él).
- **Reglas de dominio** en `ProyectoService::verificarPuedeAvanzar`: la usan tanto el cambio directo del Superadmin como la solicitud del administrador.
- **Docker Compose**: servicios `prometheus` y `grafana`; el panel y la fuente de datos se aprovisionan desde `docker/grafana/`.
- **Decisión**: métricas calculadas al vuelo desde MongoDB en cada scrape (cada 10 s); suficiente para el alcance del taller y sin dependencias extra.
