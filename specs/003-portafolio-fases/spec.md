# Especificación: Filtros del portafolio y comentario obligatorio en las decisiones de fase

**Rama**: `003-portafolio-fases` · **Estado**: Implementada · **Depende de**: 002-gestor-funcional, 004-completar-gestor

> La spec 002 ya entregó el registro de proyectos, las cinco fases y la aprobación de paso de fase.
> Esta spec completa lo que faltaba del bloque 003 del roadmap (`plan.md` §4): filtrar el portafolio
> y registrar siempre el motivo de cada decisión de fase.

## Clarificaciones

### Sesión 2026-12-08

- P: ¿Qué cubre la 003 si la 002 ya implementó portafolio y fases? → R: Solo los requisitos que faltaban: filtros del portafolio y comentario obligatorio. Acordado con el equipo.
- P: ¿Qué filtros ve un administrador (gerente)? → R: Fase y estado. El filtro de gerente es solo del Superadmin; un gerente nunca ve proyectos ajenos aunque manipule la URL.
- P: ¿Qué decisiones exigen comentario? → R: Aprobar y rechazar una solicitud de paso de fase, y retroceder una fase. Avanzar de forma directa queda igual que en la 002.
- P: ¿Longitud del comentario? → R: Entre 3 y 300 caracteres; los espacios en blanco no cuentan.

## Historias de usuario

### US1 (P1) Filtrar el portafolio

Como Superadmin quiero filtrar el portafolio por fase, gerente y estado, combinando los filtros, para saber cómo está cada grupo de proyectos.

**Escenarios de aceptación**

1. **Dado** proyectos en varias fases, **cuando** el Superadmin filtra por una fase, **entonces** solo ve los proyectos de esa fase.
2. **Dado** el portafolio, **cuando** combina fase, estado y gerente, **entonces** solo ve los proyectos que cumplen los tres.
3. **Dado** un gerente, **cuando** filtra el portafolio, **entonces** solo puede filtrar por fase y estado, y siempre dentro de sus proyectos.
4. **Dado** un filtro sin resultados, **cuando** se aplica, **entonces** se muestra un mensaje que lo explica y un enlace para quitar los filtros.
5. **Dado** un valor de filtro que no existe, **cuando** se envía, **entonces** el sistema lo rechaza con un mensaje en español.

### US2 (P1) Comentario obligatorio en las decisiones de fase

Como Superadmin quiero que toda aprobación, rechazo o retroceso de fase lleve un comentario, para que la bitácora explique cada decisión (constitución, principios I y III).

**Escenarios de aceptación**

1. **Dado** una solicitud pendiente, **cuando** el Superadmin intenta aprobarla o rechazarla sin comentario, **entonces** el sistema lo impide y la solicitud sigue pendiente.
2. **Dado** un proyecto fuera de Inicio, **cuando** el Superadmin intenta retrocederlo sin justificación, **entonces** el sistema lo impide y la fase no cambia.
3. **Dado** un retroceso con justificación, **cuando** se guarda, **entonces** la auditoría registra la justificación junto al cambio de fase.

### Casos límite

- Un comentario formado solo por espacios cuenta como vacío.
- El botón de retroceso no aparece en la fase Inicio.
- Si la regla se salta en el controlador, los servicios también exigen el comentario.

## Requisitos funcionales

- **RF-001**: `/proyectos` acepta los filtros opcionales `fase`, `estado` y `gerente`, combinables.
- **RF-002**: El filtro `gerente` solo se aplica al Superadmin y solo a él se le muestra.
- **RF-003**: Valores de `fase` o `estado` que no existen se rechazan con un mensaje en español.
- **RF-004**: La lista indica cuántos proyectos se muestran; sin resultados, ofrece "Quitar filtros".
- **RF-005**: Aprobar o rechazar una solicitud de paso de fase exige un comentario de 3 a 300 caracteres.
- **RF-006**: Retroceder de fase exige una justificación de 3 a 300 caracteres, que se guarda en la auditoría.
- **RF-007**: Los servicios `SolicitudFaseService` y `ProyectoService` rechazan un comentario vacío aunque se llamen sin pasar por el formulario.
- **RF-008**: Los formularios están en español, con etiqueta para cada campo (WCAG 2.2 AA).

## Criterios de éxito

- **CE-001**: El 100 % de los intentos de aprobar, rechazar o retroceder sin comentario se bloquean (tests).
- **CE-002**: Ningún filtro permite a un gerente ver proyectos ajenos (test).
- **CE-003**: Cobertura ≥ 80 % del código nuevo y Quality Gate en verde.

## Supuestos

- Se reutilizan los índices de MongoDB existentes `gerente_id` y `fase + estado` (comando `pmbok:indices`).
- Fuera de alcance: entregables configurables por el Superadmin, que quedan para una iteración siguiente.
