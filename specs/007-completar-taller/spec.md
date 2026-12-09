# Spec 007 — Completar los requisitos pendientes del taller

## Objetivo
Cubrir lo que quedó como trabajo futuro en la spec 005, según `prompt.md`.

## Requisitos
- R1. Tareas por proyecto con tablero Kanban (por Hacer, En curso, Hecha) y cronograma Gantt con hitos.
- R2. Matriz RACI por actividad: exactamente un Aprobador y al menos un Responsable.
- R3. Línea base (presupuesto y fecha de fin) con versión; solicitudes de cambio con flujo de aprobación que actualiza la línea base y deja el valor anterior y el nuevo en la auditoría.
- R4. Autorización con una Policy de Laravel (`ProyectoPolicy`), cubierta con tests.
- R5. Exportación del CMI a Excel (.xlsx) y a PDF, respetando el aislamiento por gerente.
- R6. Pipeline: prueba de carga con métricas de Prometheus (p95, errores, rps, memoria), panel de Grafana exportado, resumen en el comentario del PR y alertas básicas.
- R7. Al hacer merge a `main`: imagen publicada en GHCR.

## Criterios de aceptación
- Aprobar un cambio de línea base sube su versión y actualiza el proyecto; rechazarlo no cambia nada.
- Un gerente no puede ver ni modificar tareas, RACI ni cambios de proyectos ajenos.
- Los archivos .xlsx y .pdf se abren en Excel y en un visor de PDF.
- El comentario del PR muestra las métricas de la prueba de carga.
