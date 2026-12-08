# Especificación de funcionalidad: Portafolio de proyectos y motor de fases

**Rama**: `003-portafolio-fases`
**Creada**: 2026-12-07
**Estado**: Borrador clarificado (listo para plan)
**Entrada**: El Superadmin necesita registrar los proyectos de software de la organización y asignar a cada uno un gerente responsable, y consultar el portafolio completo con filtros por fase, gerente y estado. Cada proyecto recorre en orden las fases Inicio, Planificación, Ejecución, Seguimiento y control y Cierre. Cada fase tiene entregables obligatorios configurables por el Superadmin. El gerente solo puede solicitar el paso a la siguiente fase cuando todos los entregables obligatorios de la fase actual están completos; el paso queda registrado con fecha, responsable y comentario de aprobación. La interfaz debe mostrar en todo momento en qué fase está el proyecto y qué falta para avanzar.

## Clarificaciones

### Sesión 2026-12-07

- P: ¿Quién aprueba el paso de fase que solicita el gerente? → R: El Superadmin (líder de la PMO). Puede aprobar o rechazar; en ambos casos el comentario es obligatorio.
- P: ¿Cómo se marca un entregable como completo en esta spec, si los formularios reales (acta, interesados, etc.) llegan en las specs 004 a 009? → R: En esta spec el gerente lo marca manualmente con una nota de evidencia. Cada entregable configurado tiene una clave estable para que las specs posteriores lo marquen de forma automática.
- P: Si el Superadmin cambia la configuración de entregables, ¿afecta a los proyectos en curso? → R: Solo a las fases que el proyecto todavía no ha empezado. La fase actual conserva la lista que tenía al entrar en ella.
- P: ¿Se puede retroceder de fase? → R: Sí, solo el Superadmin, una fase cada vez, con justificación obligatoria. Nunca se puede saltar una fase.
- P: ¿Qué estados tiene un proyecto (para el filtro)? → R: Activo, En pausa y Cancelado. El estado Cerrado lo asigna la spec 009. Un proyecto en pausa o cancelado no puede solicitar paso de fase.
- P: ¿Qué pasa al aprobar la fase Cierre? → R: Fuera de alcance. Cierre es la última fase; su aprobación final llega con la spec 009.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia 1 - Registrar proyectos y asignar gerente (Prioridad: P1)

Como Superadmin, quiero registrar los proyectos de la organización y asignar a cada uno un gerente responsable, para que cada gerente empiece a gestionar su proyecto.

**Por qué esta prioridad**: Sin proyectos registrados no existe portafolio ni fases que gestionar.

**Prueba independiente**: Con un Superadmin y un gerente de datos semilla, crear un proyecto, asignarle el gerente y comprobar que el gerente lo ve y otro gerente no.

**Escenarios de aceptación**:

1. **Dado** un Superadmin autenticado, **cuando** registra un proyecto con código, nombre, descripción, fechas previstas y gerente, **entonces** el proyecto queda creado en la fase Inicio, en estado Activo.
2. **Dado** un proyecto existente, **cuando** el Superadmin cambia su gerente, **entonces** el nuevo gerente obtiene acceso, el anterior lo pierde y el cambio queda en la auditoría.
3. **Dado** un gerente autenticado, **cuando** intenta crear o editar los datos generales de un proyecto, **entonces** el sistema lo deniega.
4. **Dado** un código de proyecto ya usado, **cuando** el Superadmin intenta registrar otro con el mismo código, **entonces** el sistema lo rechaza con un mensaje claro.

---

### Historia 2 - Consultar el portafolio con filtros (Prioridad: P1)

Como Superadmin, quiero ver el portafolio completo y filtrarlo por fase, gerente y estado, para saber cómo está cada proyecto.

**Por qué esta prioridad**: Es la visión consolidada que necesita la PMO y la base del CMI de la spec 005.

**Prueba independiente**: Con varios proyectos semilla en distintas fases, aplicar cada filtro y comprobar que el resultado coincide con los datos.

**Escenarios de aceptación**:

1. **Dado** un Superadmin, **cuando** abre el portafolio, **entonces** ve todos los proyectos con código, nombre, gerente, fase actual, estado y progreso del ciclo de vida.
2. **Dado** el portafolio, **cuando** filtra por fase, gerente o estado (o combinaciones), **entonces** solo ve los proyectos que cumplen todos los filtros.
3. **Dado** un gerente, **cuando** abre el portafolio, **entonces** solo ve sus proyectos asignados.
4. **Dado** un filtro sin resultados, **cuando** se aplica, **entonces** se muestra un estado vacío que explica que no hay coincidencias y cómo quitar los filtros.

---

### Historia 3 - Ver la fase actual y qué falta para avanzar (Prioridad: P1)

Como gerente, quiero ver en todo momento en qué fase está mi proyecto y qué entregables obligatorios me faltan, para saber qué hacer a continuación.

**Por qué esta prioridad**: Es la navegación guiada por fases que exige la constitución (principio VI).

**Prueba independiente**: Abrir un proyecto con entregables completos y pendientes y comprobar que el indicador y la lista coinciden con los datos.

**Escenarios de aceptación**:

1. **Dado** un proyecto, **cuando** su gerente abre el detalle, **entonces** ve las 5 fases en orden, la actual resaltada, las anteriores como completadas y las siguientes como pendientes.
2. **Dado** la fase actual, **cuando** el gerente revisa los entregables, **entonces** ve cada entregable obligatorio con su estado, su dominio de desempeño de PMBOK 7 y cuántos faltan.
3. **Dado** un entregable pendiente, **cuando** el gerente lo marca como completo con una nota de evidencia, **entonces** el contador de pendientes baja y queda registrado quién y cuándo.
4. **Dado** un entregable completo por error, **cuando** el gerente lo reabre antes de solicitar el paso de fase, **entonces** vuelve a pendiente y el cambio se audita.

---

### Historia 4 - Solicitar y aprobar el paso de fase (Prioridad: P1)

Como gerente, quiero solicitar el paso a la siguiente fase cuando tenga los entregables completos; como Superadmin, quiero aprobarlo o rechazarlo con un comentario, para que el proyecto avance con control.

**Por qué esta prioridad**: Es la regla central del flujo estricto del PMBOK de la constitución (principio I).

**Prueba independiente**: Con un proyecto en Inicio, intentar solicitar con pendientes (se rechaza), completar todo, solicitar y aprobar; el proyecto queda en Planificación con el registro de la aprobación.

**Escenarios de aceptación**:

1. **Dado** un proyecto con entregables obligatorios pendientes, **cuando** el gerente intenta solicitar el paso, **entonces** el sistema lo impide e indica qué entregables faltan.
2. **Dado** un proyecto con todos los obligatorios completos, **cuando** el gerente solicita el paso con un comentario, **entonces** queda una solicitud pendiente y el proyecto no puede recibir otra solicitud hasta resolverla.
3. **Dado** una solicitud pendiente, **cuando** el Superadmin la aprueba con un comentario, **entonces** el proyecto pasa a la siguiente fase y queda registrado: fase de origen y de destino, quién solicitó, quién aprobó, fecha y comentario.
4. **Dado** una solicitud pendiente, **cuando** el Superadmin la rechaza con un comentario, **entonces** el proyecto sigue en la misma fase y el gerente ve el motivo.
5. **Dado** una solicitud pendiente, **cuando** el gerente reabre un entregable, **entonces** la solicitud se anula automáticamente y queda registrado.
6. **Dado** cualquier usuario, **cuando** intenta mover el proyecto a una fase que no es la siguiente, **entonces** el sistema lo impide.

---

### Historia 5 - Configurar los entregables obligatorios por fase (Prioridad: P2)

Como Superadmin, quiero configurar qué entregables son obligatorios en cada fase, para adaptar el método a la organización (tailoring de PMBOK 7).

**Por qué esta prioridad**: El sistema funciona con la configuración por defecto de los datos semilla; personalizarla es valioso pero no bloquea el MVP.

**Prueba independiente**: Añadir un entregable obligatorio a Planificación y comprobar que lo exige un proyecto que entra después en Planificación, pero no uno que ya estaba en ella.

**Escenarios de aceptación**:

1. **Dado** un Superadmin, **cuando** añade, edita o desactiva un entregable de una fase (nombre, descripción, dominio de desempeño, obligatorio o no), **entonces** el cambio queda guardado y auditado.
2. **Dado** un cambio en la configuración, **cuando** un proyecto entra después en esa fase, **entonces** recibe la lista nueva; los proyectos que ya estaban en ella conservan la suya.
3. **Dado** un gerente, **cuando** intenta abrir la configuración, **entonces** el sistema lo deniega.
4. **Dado** una fase, **cuando** el Superadmin intenta dejarla sin ningún entregable obligatorio, **entonces** el sistema lo advierte y pide confirmación.

---

### Historia 6 - Retroceder de fase con justificación (Prioridad: P3)

Como Superadmin, quiero devolver un proyecto a la fase anterior con una justificación, para corregir un avance que no correspondía sin perder la trazabilidad.

**Por qué esta prioridad**: Es un caso de excepción; el flujo normal funciona sin él.

**Prueba independiente**: Retroceder un proyecto de Planificación a Inicio y comprobar el historial.

**Escenarios de aceptación**:

1. **Dado** un proyecto que no está en Inicio, **cuando** el Superadmin lo devuelve a la fase anterior con justificación, **entonces** el proyecto cambia de fase y el historial registra el retroceso con quién, cuándo y por qué.
2. **Dado** un gerente, **cuando** intenta retroceder la fase, **entonces** el sistema lo deniega.
3. **Dado** un retroceso sin justificación, **cuando** se envía, **entonces** el sistema lo rechaza.

---

### Casos límite

- Un gerente intenta ver, por URL directa, un proyecto que no es suyo: acceso denegado y el intento no revela si el proyecto existe.
- Se desactiva el gerente de un proyecto: el proyecto sigue en el portafolio marcado "sin gerente activo" hasta que el Superadmin asigne otro.
- Dos aprobaciones simultáneas de la misma solicitud: solo una surte efecto; el proyecto avanza una sola fase.
- El Superadmin cambia la configuración mientras hay una solicitud pendiente: la solicitud se evalúa con la lista de la fase actual del proyecto, no con la nueva.
- Un proyecto en pausa o cancelado: se puede consultar, pero no admite solicitudes de paso de fase.
- Una fase sin entregables obligatorios configurados: se puede solicitar el paso directamente.

## Requisitos *(obligatorio)*

### Requisitos funcionales

- **RF-001**: El Superadmin DEBE poder registrar proyectos con código único, nombre, descripción, fechas de inicio y fin previstas y gerente asignado.
- **RF-002**: El Superadmin DEBE poder editar los datos generales de un proyecto, cambiar su gerente y cambiar su estado (Activo, En pausa, Cancelado).
- **RF-003**: Un proyecto nuevo DEBE empezar en la fase Inicio y en estado Activo.
- **RF-004**: El sistema DEBE manejar 5 fases en orden fijo: Inicio, Planificación, Ejecución, Seguimiento y control, Cierre.
- **RF-005**: El Superadmin DEBE poder configurar, para cada fase, los entregables con nombre, descripción, dominio de desempeño de PMBOK 7, clave estable y si son obligatorios.
- **RF-006**: Al entrar en una fase, el proyecto DEBE recibir una copia de los entregables configurados para esa fase en ese momento.
- **RF-007**: El gerente asignado DEBE poder marcar un entregable de la fase actual como completo (con nota de evidencia) o reabrirlo.
- **RF-008**: El gerente DEBE poder solicitar el paso a la siguiente fase solo si todos los entregables obligatorios de la fase actual están completos y el proyecto está Activo.
- **RF-009**: Un proyecto DEBE tener como máximo una solicitud de paso pendiente.
- **RF-010**: El Superadmin DEBE poder aprobar o rechazar una solicitud pendiente con comentario obligatorio.
- **RF-011**: Cada paso de fase aprobado DEBE registrar fase de origen y destino, solicitante, aprobador, fecha y comentario.
- **RF-012**: El sistema NO DEBE permitir saltar fases. El retroceso solo lo puede hacer el Superadmin, una fase cada vez, con justificación.
- **RF-013**: El portafolio DEBE listar los proyectos visibles para el usuario y permitir filtrar por fase, gerente y estado, combinables.
- **RF-014**: El detalle del proyecto DEBE mostrar un indicador del ciclo de vida (fase actual, fases completadas y pendientes) y los entregables que faltan para avanzar.
- **RF-015**: Un gerente DEBE ver y gestionar solo los proyectos que tiene asignados; el Superadmin ve todos.
- **RF-016**: Toda creación, edición, cambio de gerente, cambio de estado, cambio de entregable, solicitud, aprobación, rechazo, retroceso y cambio de configuración DEBE quedar en la bitácora de auditoría con valores anterior y nuevo.
- **RF-017**: Los datos semilla DEBEN incluir la configuración por defecto de entregables de las 5 fases y proyectos de ejemplo en distintas fases.
- **RF-018**: La interfaz DEBE estar en español y cumplir WCAG 2.2 AA (el estado de cada fase y entregable se comunica con texto, no solo con color).

### Entidades clave

- **Proyecto**: código, nombre, descripción, fechas previstas, gerente asignado, estado, fase actual, entregables de cada fase iniciada e historial de fases.
- **Fase**: una de las 5 fases del ciclo de vida, con un orden fijo.
- **Plantilla de entregable**: entregable configurado por el Superadmin para una fase (clave, nombre, descripción, dominio de desempeño, obligatorio, activo).
- **Entregable del proyecto**: copia de la plantilla dentro de un proyecto, con su estado (pendiente o completo), nota de evidencia, quién lo completó y cuándo.
- **Solicitud de paso de fase**: pedido del gerente para avanzar, con su resolución (pendiente, aprobada, rechazada o anulada), comentarios, personas y fechas.
- **Registro del historial de fases**: cada avance o retroceso efectivo del proyecto.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **CE-001**: El 100 % de los intentos de avanzar con entregables obligatorios pendientes se bloquean (cubierto por tests).
- **CE-002**: El 100 % de los accesos de un gerente a proyectos ajenos se deniegan (cubierto por tests).
- **CE-003**: Cada paso de fase aprobado tiene fecha, solicitante, aprobador y comentario en el 100 % de los casos.
- **CE-004**: Un gerente identifica la fase actual y qué le falta para avanzar en menos de 10 segundos desde que abre el proyecto.
- **CE-005**: El portafolio con 50 proyectos carga y filtra en menos de 2 segundos en local.
- **CE-006**: La cobertura de los Services y las Policies de esta spec es igual o mayor al 80 %.

## Supuestos

- La spec 002 aporta la autenticación, los roles Superadmin y Administrador (gerente) en el usuario y el servicio de bitácora de auditoría. Esta spec los usa; no los implementa. Si 002 no está fusionada, 003 trabaja contra la interfaz acordada con su responsable.
- Los formularios de cada entregable (acta, interesados, cronograma, etc.) llegan en las specs 004 a 009, que marcarán los entregables por su clave.
- La aprobación del cierre y el estado Cerrado pertenecen a la spec 009.
- No hay notificaciones por correo en esta spec; el gerente y el Superadmin ven las solicitudes pendientes en la interfaz.
- Los indicadores de salud y el CMI pertenecen a la spec 005.
