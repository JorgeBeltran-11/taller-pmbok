# Especificación: Completar el gestor (gobierno de fases, EVM, observabilidad)

**Rama**: `004-completar-gestor` · **Estado**: Implementada · **Depende de**: 002-gestor-funcional

## Historias de usuario

1. **US1 (P1) Aprobación de cambio de fase.** Como administrador quiero *solicitar* el paso a la fase siguiente y como Superadmin quiero aprobarlo o rechazarlo con un motivo, para que el gobierno del portafolio quede bajo la PMO.
2. **US2 (P1) Entregables por fase.** Como administrador quiero marcar los entregables de cada fase; no se puede avanzar con entregables pendientes en la fase actual.
3. **US3 (P2) Valor ganado (EVM).** Como administrador quiero ver PV, EV, AC, CPI, SPI y EAC con semáforo para saber si el proyecto va bien en costo y plazo.
4. **US4 (P2) Edición de usuarios.** Como Superadmin quiero editar nombre, rol y contraseña de un usuario (sin poder cambiar mi propio rol).
5. **US5 (P1) Observabilidad.** Como equipo quiero que el sitio exponga métricas de Prometheus y un panel de Grafana con las métricas clave.

## Requisitos funcionales

- RF-01 Solo el Superadmin cambia de fase directamente (avanzar o retroceder); el administrador solicita y solo puede haber una solicitud pendiente por proyecto.
- RF-02 Aprobar una solicitud avanza el proyecto; si el proyecto ya cambió de fase la solicitud no se aprueba.
- RF-03 Cada proyecto nuevo trae entregables por defecto para las cinco fases; se pueden agregar más.
- RF-04 `PV = presupuesto × avance planificado`, `EV = presupuesto × avance real`, `CPI = EV/AC`, `SPI = EV/PV`, `EAC = presupuesto/CPI`; semáforo: ≥ 1 verde, ≥ 0,9 ámbar, menor rojo.
- RF-05 `GET /metrics` en formato Prometheus: `pmbok_up`, `pmbok_mongodb_up`, `pmbok_http_requests_total`, `pmbok_http_errors_total`, duración de peticiones, `pmbok_proyectos{fase}`, `pmbok_cmi_cumplimiento_promedio{perspectiva}`, `pmbok_usuarios_activos`, `pmbok_solicitudes_pendientes`.
- RF-06 Prometheus (puerto 9090) recoge `/metrics` y Grafana (puerto 3000) carga el panel «PMBOK · Gestor de proyectos» ya provisionado.

## Criterios de éxito

- Pruebas y Quality Gate aprobados en CI.
- Con `docker compose up -d`, el panel de Grafana muestra datos sin configuración manual.
