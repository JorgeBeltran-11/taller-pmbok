# Investigación: Portafolio de proyectos y motor de fases

## 1. ¿Fases en base de datos o en código?

- **Decisión**: enum PHP `Fase`.
- **Por qué**: la constitución fija las 5 fases y su orden; una colección permitiría cambiarlas sin control. El enum da tipado para Larastan y métodos `siguiente()` / `anterior()` fáciles de probar.
- **Alternativa descartada**: colección `fases` editable.

## 2. ¿Embeber o referenciar los entregables del proyecto?

- **Decisión**: embeber, agrupados por fase.
- **Por qué**: siempre se leen con el proyecto, son pocos y no se consultan solos. Una sola lectura para el detalle y el indicador.
- **Riesgo**: si las specs 004 a 009 necesitan documentos grandes por entregable (acta, riesgos), esos documentos van en sus propias colecciones y el entregable embebido solo guarda el estado. Esto queda como regla para las specs siguientes.

## 3. ¿Snapshot o configuración viva?

- **Decisión**: snapshot al entrar en la fase (aclarado en la spec).
- **Por qué**: si el Superadmin añade un obligatorio, un proyecto que ya iba a solicitar el paso no queda bloqueado de forma inesperada; y el historial refleja lo que realmente se exigió.

## 4. ¿Cómo evitar dobles aprobaciones sin transacciones?

- **Decisión**: actualización condicional sobre `fase_actual` y estado de la solicitud, más el índice único parcial de solicitudes pendientes.
- **Por qué**: las transacciones de MongoDB necesitan replica set; el `docker-compose.yml` de la 001 levanta un nodo único. La actualización condicional es atómica a nivel de documento.
- **Riesgo**: si falla el guardado de la solicitud tras mover el proyecto, quedarían desalineados. Mitigación: primero se marca la solicitud como aprobada con condición `estado=pendiente`; si eso funciona, se mueve el proyecto con condición `fase_actual=desde`; si lo segundo falla, se revierte la solicitud a pendiente. Se cubre con un test.

## 5. Dependencia con la spec 002

- **Decisión**: acordar una interfaz mínima (ver `plan.md`) y desarrollar en paralelo.
- **Riesgo**: hoy `users` es una migración SQL del esqueleto de Laravel. Si la 002 cambia `User` a modelo de MongoDB, las referencias `gerente_id` deben ser ObjectId; si no, string. Confirmar con la 002 antes de escribir las factories.

## 6. 404 o 403 para proyectos ajenos

- **Decisión**: 404 cuando el gerente no tiene asignado el proyecto; 403 cuando ve el proyecto pero la acción no le corresponde.
- **Por qué**: no revelar la existencia de proyectos ajenos (caso límite de la spec).
