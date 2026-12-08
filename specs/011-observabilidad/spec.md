# Feature Specification: Observabilidad en CI/CD

**Feature Branch**: `011-observabilidad`

**Created**: 2026-12-07

**Status**: Draft

**Input**: User description: "Como equipo necesitamos ver el comportamiento en ejecución de la aplicación en cada Pull Request y en producción. En cada PR se despliega un entorno temporal, se ejecuta una prueba de carga corta y se recogen métricas de latencia (p95), tasa de errores, peticiones por segundo y consumo de memoria. El comentario automático del PR se amplía con esas métricas y con un enlace o captura del panel de monitoreo. En producción, el panel de monitoreo está siempre disponible y se generan alertas cuando la tasa de errores o la latencia superan los umbrales definidos."

## Clarifications

### Session 2026-12-07

- Q: ¿Qué plataforma o servidor ya aprobado por el equipo recibirá el despliegue de producción? → A: Se utilizará un servidor de producción previamente aprobado por el equipo; esta especificación no selecciona un proveedor nuevo.
- Q: ¿Qué método debe proteger las credenciales del despliegue y autorizar su ejecución en producción? → A: Entorno protegido de GitHub Actions con credenciales restringidas.
- Q: ¿Qué duración e intensidad fija debe tener la prueba de carga de cada Pull Request? → A: 60 segundos con 5 solicitudes concurrentes.
- Q: ¿Qué límite de tasa de errores y de latencia p95, sostenido durante qué periodo, debe disparar las alertas de producción? → A: Utilizar los límites y periodos definidos en los objetivos de servicio aprobados por el equipo; no se inventan cifras para esta especificación.
- Q: ¿Qué consumo de memoria deben mostrar y comparar las métricas de los Pull Requests y producción? → A: Memoria actual del contenedor de la aplicación.

#### Aclaración posterior sobre SC-002

La autorización de `conditional_evidence` se registró durante CLARIFY para resolver la condición de evidencia de SC-002: las ejecuciones completas incluyen evidencia válida del panel; cuando falla la captura, el comentario declara su ausencia y enlaza los diagnósticos/run disponibles. Una captura inválida nunca se presenta como correcta. Esta aclaración documenta la decisión sobre SC-002 y no añade ni modifica los cinco acuerdos anteriores.

## User Scenarios & Testing *(mandatory)*

### User Story 1 - Revisar métricas de cada Pull Request (Priority: P1)

Como integrante del equipo, quiero que cada Pull Request tenga un entorno temporal sometido a una prueba de carga breve y que sus métricas estén disponibles en el comentario, para evaluar el comportamiento del cambio antes de integrarlo.

**Why this priority**: Permite detectar regresiones de rendimiento y errores antes de integrar cambios.

**Independent Test**: Ejecutar el flujo de un Pull Request y comprobar que los resultados completos incluyen las cuatro métricas y evidencia validada del panel; si la ejecución queda incompleta, verificar que el comentario identifica valores/evidencia ausentes y enlaza diagnósticos disponibles.

**Acceptance Scenarios**:

1. **Given** un Pull Request actualizado, **When** termina la prueba de carga de su entorno temporal, **Then** se obtienen las cuatro métricas requeridas y se asocian a ese Pull Request.
2. **Given** que las métricas están completas y la captura del dashboard es válida, **When** se publica el resumen automático, **Then** el comentario existente se amplía con las métricas y un enlace o captura del panel, sin duplicarse. Si la captura no está disponible, se declara la ausencia de evidencia del panel y se enlaza el diagnóstico/run cuando exista.
3. **Given** dos Pull Requests que se verifican a la vez, **When** ambos flujos terminan, **Then** cada uno muestra únicamente sus propias métricas y su propio panel.
4. **Given** que la prueba, la recopilación o la captura no se completa, **When** se publica el resumen del Pull Request, **Then** el comentario identifica qué métricas/evidencia faltan, no presenta valores ausentes ni capturas inválidas como válidos y enlaza diagnósticos disponibles.

---

### User Story 2 - Consultar el monitoreo de producción (Priority: P1)

Como responsable de la aplicación, quiero consultar el panel de monitoreo de producción después de integrar cambios, para observar el comportamiento del sistema en ejecución.

**Why this priority**: La visibilidad continua en producción permite detectar degradaciones que no aparecen durante una prueba breve de Pull Request.

**Independent Test**: Después de integrar un cambio en la rama principal, comprobar que el monitoreo de producción está disponible y presenta las métricas requeridas.

**Acceptance Scenarios**:

1. **Given** un cambio integrado en la rama principal, **When** termina el proceso de entrega a producción, **Then** el panel de monitoreo de producción queda disponible.
2. **Given** que la aplicación está en producción, **When** una persona autorizada consulta el panel, **Then** puede ver la latencia p95, la tasa de errores, las peticiones por segundo y el consumo de memoria.

---

### User Story 3 - Recibir alertas por degradación (Priority: P1)

Como responsable de la aplicación, quiero recibir una alerta cuando la tasa de errores o la latencia superen los umbrales acordados, para investigar una degradación de producción.

**Why this priority**: Una alerta oportuna permite responder a problemas que afectan a quienes usan el sistema.

**Independent Test**: Producir una condición de prueba que supere cada umbral acordado y comprobar que se genera la alerta correspondiente.

**Acceptance Scenarios**:

1. **Given** que la tasa de errores supera el umbral acordado, **When** se evalúan las métricas de producción, **Then** se genera una alerta por tasa de errores.
2. **Given** que la latencia supera el umbral acordado, **When** se evalúan las métricas de producción, **Then** se genera una alerta por latencia.

---

### User Story 4 - Ejecutar el monitoreo en local (Priority: P2)

Como integrante del equipo, quiero levantar localmente la aplicación y sus servicios de monitoreo con el entorno documentado del proyecto, para revisar y demostrar la funcionalidad sin configurar servicios por separado.

**Why this priority**: El entorno local reproducible permite desarrollar y verificar la integración antes de usarla en CI o producción.

**Independent Test**: Levantar el entorno local siguiendo la documentación y comprobar que la aplicación, MongoDB, SonarQube, Prometheus y Grafana están disponibles.

**Acceptance Scenarios**:

1. **Given** un entorno local con Docker Compose, **When** se inicia la composición documentada, **Then** están disponibles la aplicación, MongoDB, SonarQube, Prometheus y Grafana.

---

### Edge Cases

- Si el entorno temporal de un Pull Request no inicia o Prometheus no puede recopilar métricas, el comentario debe indicar que el resultado de monitoreo está incompleto y no presentar datos ausentes como válidos (FR-013).
- Si Grafana no está disponible, los paneles no se pueden consultar. Si Prometheus continúa activo, la recopilación puede seguir, pero la indisponibilidad del panel debe quedar visible; el método de recuperación se definirá en Plan.
- Si Prometheus no está disponible en producción, no se recogen métricas nuevas durante la interrupción. La política de recuperación y la persistencia que permitiría consultar datos históricos se definirán técnicamente en Plan, sujetos a la política de retención aprobada.
- Si el servicio o canal de alertas no está disponible, las notificaciones no se entregan por ese canal. No existe un mecanismo alternativo aprobado; el canal principal y su alternativa requieren decisión del equipo.
- La indisponibilidad de Prometheus, Grafana o alertas no tiene actualmente un comportamiento de bloqueo de merge o despliegue definido. En Plan se evaluará cómo evitar que un fallo de observabilidad afecte a la aplicación, sin asumir que debe bloquearse un merge o despliegue; esa política requiere aprobación del equipo.
- Los datos de pruebas de Pull Request deben mantenerse diferenciados de los datos de producción.

## Requirements *(mandatory)*

### Functional Requirements

- **FR-001**: Cada Pull Request debe contar con un entorno temporal aislado para observar la aplicación mientras se realiza su verificación.
- **FR-002**: Para cada Pull Request debe ejecutarse una prueba de carga de 60 segundos con 5 solicitudes concurrentes sobre su entorno temporal.
- **FR-003**: Para cada prueba de carga deben recogerse latencia p95, tasa de errores, peticiones por segundo y memoria actual del contenedor de la aplicación.
- **FR-004**: Los resultados completos de cada Pull Request deben asociarse a su ejecución y consultarse mediante un panel o captura validada. Si la ejecución queda incompleta, el comentario debe indicar que la evidencia del panel falta y enlazar los diagnósticos/run disponibles.
- **FR-005**: El comentario automático existente del Pull Request debe conservar el resumen de tests, cobertura y Quality Gate, actualizarse sin duplicados e incluir las cuatro métricas y evidencia validada del panel cuando la ejecución sea completa. Si la captura o las métricas fallan, debe identificar la evidencia/valores ausentes y enlazar diagnósticos disponibles, sin presentar capturas inválidas o datos faltantes como correctos.
- **FR-006**: Al integrar cambios en la rama principal, el proceso de entrega debe construir la imagen de la aplicación, desplegarla en producción y dejar disponible su monitoreo.
- **FR-007**: El panel de producción debe permanecer disponible para consultar las cuatro métricas mientras la aplicación esté operativa.
- **FR-008**: En producción debe generarse una alerta cuando la tasa de errores supere su umbral definido.
- **FR-009**: En producción debe generarse una alerta cuando la latencia supere su umbral definido.
- **FR-010**: La prueba de carga de cada Pull Request debe utilizar el mismo perfil de 60 segundos con 5 solicitudes concurrentes para permitir resultados repetibles.
- **FR-011**: Las alertas de producción deben comparar la tasa de errores y la latencia p95 con los límites y periodos definidos en los objetivos de servicio aprobados por el equipo; estos valores deben estar disponibles antes de activar las alertas.
- **FR-012**: El proceso de entrega a producción debe desplegar la aplicación en un servidor previamente aprobado por el equipo, sin seleccionar un proveedor de infraestructura nuevo en esta especificación.
- **FR-013**: Si la prueba de carga, la recopilación de métricas o la captura no se completa, el comentario del Pull Request debe identificar el monitoreo como incompleto, indicar la evidencia/valores ausentes, no presentar datos ausentes ni capturas inválidas como resultados válidos y enlazar diagnósticos disponibles.
- **FR-014**: El despliegue de producción debe ejecutarse mediante un entorno protegido de GitHub Actions y utilizar credenciales restringidas.
- **FR-015**: Prometheus debe recopilar las cuatro métricas de las pruebas de carga de Pull Request y de la aplicación en producción.
- **FR-016**: Grafana debe presentar paneles para las métricas de las pruebas de carga de Pull Request y de la aplicación en producción; su configuración debe mantenerse versionada junto con el proyecto.
- **FR-017**: El entorno local con Docker Compose debe permitir levantar la aplicación, MongoDB, SonarQube, Prometheus y Grafana.

### Key Entities *(include if feature involves data)*

- **Ejecución de monitoreo de Pull Request**: resultados asociados a un Pull Request y a su prueba de carga, incluidas las cuatro métricas y la referencia al panel.
- **Panel de monitoreo**: vista consultable de las métricas de una ejecución de Pull Request o de la aplicación en producción.
- **Alerta de producción**: aviso generado cuando la tasa de errores o la latencia excede el umbral acordado.

## Success Criteria *(mandatory)*

### Measurable Outcomes

- **SC-001**: El 100 % de los Pull Requests procesados por el flujo de verificación incluye en su comentario las cuatro métricas requeridas o indica claramente que la recopilación no se completó.
- **SC-002**: El 100 % de las ejecuciones completas de Pull Request incluye un enlace o captura validada del panel asociado. En una ejecución incompleta o con fallo de captura, el comentario identifica la ausencia de evidencia del panel y enlaza los diagnósticos/run disponibles; no publica una captura inválida como evidencia correcta.
- **SC-003**: Las ejecuciones simultáneas de Pull Requests mantienen resultados separados y correctamente asociados en el 100 % de los casos de prueba.
- **SC-004**: Después de una integración en la rama principal, el panel de producción puede consultarse y presenta las cuatro métricas.
- **SC-005**: Una prueba controlada por encima de cada umbral acordado genera la alerta correspondiente.
- **SC-006**: El entorno local documentado permite iniciar y consultar la aplicación y los cuatro servicios requeridos sin configuración manual independiente.

## Assumptions

- **Decisiones aprobadas**: se mantienen sin cambios los cinco acuerdos registrados en `Clarifications`: servidor previamente aprobado (sin proveedor seleccionado), entorno protegido de GitHub Actions con credenciales restringidas, perfil de carga de 60 segundos con 5 solicitudes concurrentes, uso de SLO aprobados como fuente de umbrales y memoria actual del contenedor de la aplicación.
- **Decisiones técnicas para Plan**: definir cómo se recopilan y exponen las métricas, cómo se versionan y aprovisionan los paneles, cómo se separan los datos de Pull Request y producción, cómo se conserva el historial usando el almacenamiento que se apruebe, y cómo se detectan y recuperan fallos de Prometheus y Grafana. Estas decisiones deben respetar Laravel MVC, Docker Compose y la CI existente.
- **Pendiente de aprobación del equipo**: identificar el servidor y entorno de producción; proporcionar los valores y periodos oficiales de los SLO; seleccionar canal, destinatarios y mecanismo alternativo para alertas; establecer retención distinta o común para métricas de Pull Request y producción; y decidir si una indisponibilidad de observabilidad bloquea merges o despliegues.
- **Condiciones antes de activar funcionalidades en producción**: el servidor debe estar identificado y aprobado; las credenciales restringidas deben estar configuradas en el entorno protegido acordado; los SLO deben tener valores y periodos documentados; el canal y el mecanismo alternativo de alertas deben estar definidos y probados; y las políticas de retención y de respuesta ante fallos deben estar aprobadas.
- La rama principal es `main`, y ya existe un flujo de integración que ejecuta análisis, tests y publica un comentario automático en el Pull Request.
- La aplicación debe poder ejecutarse en un entorno temporal para las verificaciones de Pull Request y en un entorno de producción después de la integración.
- El monitoreo de Pull Requests y el de producción deben distinguir sus datos y propósitos.
- La funcionalidad se limita a observabilidad y a su integración con el flujo existente; no incluye funcionalidades de negocio de otras especificaciones.
- La solución debe respetar la arquitectura y los principios de calidad del proyecto definidos en la constitución.
