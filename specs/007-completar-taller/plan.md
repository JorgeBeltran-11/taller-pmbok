# Plan 007
1. Modelo: `linea_base`, `tareas` y `raci` incrustados en `proyectos`; colección `solicitudes_cambio`.
2. Servicios: `CambioService`, `TareaService` (tablero y Gantt), `RaciService`, `XlsxService`, `PdfService`.
3. `ProyectoPolicy` registrada en `AppServiceProvider` y usada en `encontrarVisible` y con `@can`.
4. Vistas: `proyectos/planificacion`, `proyectos/_cambios`; botones de exportación en el CMI.
5. Métricas: histograma de latencia y memoria en `/metrics`.
6. CI: job `monitoreo` (app efímera, Prometheus en Docker, `scripts/carga.py`, `scripts/resumen_prometheus.py`), comentario ampliado y job `imagen`.
7. Alertas: `docker/prometheus/alertas.yml` y paneles nuevos en el dashboard de Grafana.

## Limitaciones conocidas
- Las alertas son reglas de Prometheus (no reglas nativas de Grafana).
- El «despliegue» a producción es la publicación de la imagen; no hay servidor de producción.
- El Gantt es una vista CSS de solo lectura (no se arrastra).
