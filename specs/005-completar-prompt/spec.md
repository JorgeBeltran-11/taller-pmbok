# Especificación: Cerrar brechas con el enunciado (riesgos, solo lectura, exportación, datos de demostración)

**Rama**: `005-completar-prompt` · **Estado**: Implementada · **Depende de**: 004-completar-gestor

## Historias de usuario

1. **US1 (P1) Registro de riesgos.** El administrador registra riesgos con probabilidad e impacto (1 a 5), respuesta y responsable; se calcula el puntaje y el nivel (alto, medio, bajo) y se ordenan de mayor a menor.
2. **US2 (P1) Aprobación registrada.** Al aprobar o rechazar un cambio de fase queda el responsable, la fecha y el comentario.
3. **US3 (P1) Archivo en solo lectura.** Un proyecto cerrado no admite cambios en entregables, dominios, indicadores ni riesgos; solo el Superadmin puede reabrirlo.
4. **US4 (P2) Exportación del CMI.** Descarga en Excel (CSV) y versión imprimible para guardar en PDF; gráfica de cumplimiento por perspectiva.
5. **US5 (P2) Datos de demostración completos.** 1 superadmin, 3 gerentes y 5 proyectos en distintas fases y niveles de salud.
6. **US6 (P3) Índices y documentación.** Comando `pmbok:indices`, diagrama de arquitectura y modelo de datos en el README.

## Requisitos funcionales

- RF-01 Puntaje de riesgo = probabilidad × impacto; alto ≥ 15, medio ≥ 8, bajo en otro caso.
- RF-02 Los cambios sobre un proyecto cerrado responden con un mensaje de error y no se guardan.
- RF-03 La exportación solo incluye los proyectos visibles para el usuario (aislamiento por proyecto).
- RF-04 `pmbok:indices` es idempotente.

## Fuera de alcance (trabajo futuro)

Gantt y Kanban, matriz RACI, solicitudes de cambio de línea base, prueba de carga en el pipeline con métricas de Prometheus en el comentario del PR, alertas de Grafana, migración a Tailwind CSS.
