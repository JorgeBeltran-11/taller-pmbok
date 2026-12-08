---

description: "Lista de tareas de la spec 003: portafolio de proyectos y motor de fases"
---

# Tareas: Portafolio de proyectos y motor de fases

**Entrada**: documentos en `specs/003-portafolio-fases/`
**Requisitos**: plan.md, spec.md, research.md, data-model.md, contracts/rutas.md
**Pruebas**: obligatorias y antes de la implementación (constitución IV). Se usa PHPUnit, como en la 001.

## Formato: `[ID] [P?] [Historia] Descripción`

- **[P]**: se puede hacer en paralelo (archivos distintos, sin dependencias)
- **[US1..US6]**: historia de usuario de la spec

---

## Fase 1: Preparación

- [ ] T001 Confirmar con la persona responsable de la spec 002 la interfaz de `plan.md` (rol, `activo`, `AuditoriaService`, tipo de id de `users`)
- [ ] T002 Si la 002 no está fusionada, crear un stub temporal de `AuditoriaService` y los métodos `esSuperadmin()`/`esGerente()` en `User`, marcados `// TODO(002)` para reemplazar al fusionar

---

## Fase 2: Fundamentos (bloquean todas las historias)

### Tests primero

- [ ] T003 [P] Test unitario de `Fase` (orden, `siguiente()`, `anterior()`, límites en Inicio y Cierre, etiquetas en español) en `tests/Unit/FaseTest.php`

### Implementación

- [ ] T004 [P] Crear los enums `Fase`, `EstadoProyecto`, `EstadoSolicitud` y `DominioDesempeno` en `app/Enums/`
- [ ] T005 [P] Crear el modelo `Proyecto` (MongoDB, casts de enums y fechas, relación `gerente`, scope `visiblesPara(User)`) en `app/Models/Proyecto.php`
- [ ] T006 [P] Crear el modelo `PlantillaEntregable` en `app/Models/PlantillaEntregable.php`
- [ ] T007 [P] Crear el modelo `SolicitudFase` en `app/Models/SolicitudFase.php`
- [ ] T008 Crear la migración de índices de MongoDB (únicos y el parcial de solicitudes pendientes) según `data-model.md`
- [ ] T009 [P] Crear `ProyectoFactory` y `PlantillaEntregableFactory` en `database/factories/`
- [ ] T010 Crear `PlantillaEntregableSeeder` con la configuración por defecto de las 5 fases (RF-017)

**Punto de control**: `php artisan migrate` crea los índices y `db:seed` carga las plantillas.

---

## Fase 3: Historia 1 - Registrar proyectos y asignar gerente (P1) 🎯 MVP

**Meta**: el Superadmin crea y edita proyectos; cada gerente ve solo los suyos.

### Tests primero

- [ ] T011 [P] [US1] Test unitario de `ProyectoService` (crear en Inicio y Activo con snapshot de Inicio, cambiar gerente, cambiar estado, auditoría llamada con antes y después) en `tests/Unit/ProyectoServiceTest.php`
- [ ] T012 [P] [US1] Test de `ProyectoPolicy` (SA todo; G solo sus proyectos; G no crea ni edita; proyecto ajeno → 404) en `tests/Feature/AislamientoProyectoTest.php`
- [ ] T013 [P] [US1] Test de funcionalidad de crear y editar (validación, código duplicado, gerente inactivo) en `tests/Feature/ProyectoCrudTest.php`

### Implementación

- [ ] T014 [US1] Implementar `app/Services/ProyectoService.php`
- [ ] T015 [US1] Implementar `app/Policies/ProyectoPolicy.php` con `denyAsNotFound` para proyectos ajenos
- [ ] T016 [US1] Implementar `GuardarProyectoRequest` (mensajes en español)
- [ ] T017 [US1] Implementar `ProyectoController` (create, store, edit, update) y registrar las rutas en `routes/web.php`
- [ ] T018 [US1] Crear las vistas `proyectos/create` y `proyectos/edit` (etiquetas, errores junto al campo, WCAG 2.2 AA)

**Punto de control**: tests de US1 en verde.

---

## Fase 4: Historia 2 - Portafolio con filtros (P1)

### Tests primero

- [ ] T019 [P] [US2] Test de funcionalidad del portafolio (SA ve todo, G solo lo suyo, filtros fase/gerente/estado combinados, estado vacío) en `tests/Feature/PortafolioTest.php`

### Implementación

- [ ] T020 [US2] Implementar `ProyectoController@index` con filtros validados y paginación
- [ ] T021 [US2] Crear la vista `proyectos/index` (tabla accesible con encabezados, filtros con etiquetas, estado vacío con "Quitar filtros")

---

## Fase 5: Historia 3 - Fase actual y entregables pendientes (P1)

### Tests primero

- [ ] T022 [P] [US3] Test unitario de `MotorFasesService`: `marcarEntregable` (completar con evidencia, reabrir, clave inexistente, entregable de otra fase), `pendientesObligatorios()` y `progreso()` en `tests/Unit/MotorFasesServiceTest.php`
- [ ] T023 [P] [US3] Test de funcionalidad del detalle y de marcar entregables (G propio sí, G ajeno 404, SA solo lectura 403) en `tests/Feature/EntregablesTest.php`

### Implementación

- [ ] T024 [US3] Implementar en `MotorFasesService` los métodos de entregables y progreso, con auditoría
- [ ] T025 [US3] Implementar `MarcarEntregableRequest` y `EntregableController@update`
- [ ] T026 [US3] Implementar `ProyectoController@show`
- [ ] T027 [US3] Crear el componente `proyectos/_ciclo-vida` (las 5 fases en orden, estado en texto: "Completada", "Actual", "Pendiente"; `aria-current="step"`) y la vista `proyectos/show` con la lista de entregables y el contador de pendientes

---

## Fase 6: Historia 4 - Solicitar y aprobar el paso de fase (P1)

### Tests primero

- [ ] T028 [P] [US4] Ampliar `tests/Unit/MotorFasesServiceTest.php`: solicitar con pendientes (falla con lista), solicitar en pausa (falla), segunda solicitud (falla), aprobar (avanza, historial, snapshot de la nueva fase), rechazar, anular al reabrir, aprobar con proyecto ya movido (falla y revierte), no hay paso después de Cierre
- [ ] T029 [P] [US4] Test de funcionalidad del flujo completo y permisos en `tests/Feature/PasoFaseTest.php`

### Implementación

- [ ] T030 [US4] Implementar en `MotorFasesService` solicitar, aprobar (actualización condicional), rechazar y anular, con auditoría
- [ ] T031 [US4] Implementar `SolicitarFaseRequest` y `ResolverSolicitudRequest` (comentario obligatorio)
- [ ] T032 [US4] Implementar `SolicitudFaseController` (store, index, aprobar, rechazar) y sus rutas
- [ ] T033 [US4] Añadir a `proyectos/show` el botón "Solicitar paso" (deshabilitado con explicación si faltan obligatorios), la solicitud pendiente, el motivo del último rechazo y el historial; crear la vista `solicitudes/index`

**Punto de control**: el recorrido de `quickstart.md` pasos 1 a 6 funciona. **Aquí el MVP de la spec está completo.**

---

## Fase 7: Historia 5 - Configurar entregables por fase (P2)

### Tests primero

- [ ] T034 [P] [US5] Test unitario de `PlantillaEntregableService` (alta, edición sin cambiar clave, desactivar, clave duplicada) en `tests/Unit/PlantillaEntregableServiceTest.php`
- [ ] T035 [P] [US5] Test de funcionalidad de la configuración (solo SA; un cambio afecta a proyectos que entran después, no a los que ya están en la fase) en `tests/Feature/ConfiguracionEntregablesTest.php`

### Implementación

- [ ] T036 [US5] Implementar `PlantillaEntregableService`, `PlantillaEntregablePolicy` y `GuardarPlantillaRequest`
- [ ] T037 [US5] Implementar `PlantillaEntregableController` y sus rutas
- [ ] T038 [US5] Crear las vistas `configuracion/entregables/index` y `form`, con aviso al dejar una fase sin obligatorios

---

## Fase 8: Historia 6 - Retroceder de fase (P3)

- [ ] T039 [P] [US6] Tests de retroceso (SA con justificación, sin justificación falla, G denegado, en Inicio falla, con solicitud pendiente falla) en `MotorFasesServiceTest` y `PasoFaseTest`
- [ ] T040 [US6] Implementar `MotorFasesService::retroceder`, `RetrocederFaseRequest`, la ruta y el botón con diálogo de confirmación accesible en `proyectos/show`

---

## Fase final: Cierre

- [ ] T041 [P] Crear `ProyectoDemoSeeder` (4 proyectos en fases y estados distintos) y llamarlo desde `DatabaseSeeder`
- [ ] T042 [P] Añadir enlaces "Portafolio", "Solicitudes" y "Configuración" a la navegación según el rol
- [ ] T043 [P] Actualizar `CLAUDE.md` con la estructura de fases y el punto de integración `marcarEntregable`
- [ ] T044 Ejecutar Pint, Larastan y PHPUnit; comprobar cobertura ≥ 80 % en Services y Policies
- [ ] T045 Recorrer `quickstart.md` completo y abrir el PR hacia `main`

---

## Dependencias y orden de ejecución

- **Fase 1 → Fase 2 → US1** es obligatorio.
- **US2** y **US3** dependen de US1 y se pueden hacer en paralelo.
- **US4** depende de US3.
- **US5** depende de la Fase 2 (puede adelantarse tras US1).
- **US6** depende de US4.

### Si no alcanza el tiempo (entrega 8 de diciembre)

Prioridad de implementación: Fase 2 → US1 → US3 → US4 → US2. US5 y US6 pueden quedar con su spec y sus tests escritos, y la implementación para una siguiente iteración; indicarlo en la descripción del PR.

### Oportunidades de paralelismo

- T004 a T007 y T009 a la vez.
- En cada historia, los tests marcados [P] se escriben a la vez.

## Notas

- Commit después de cada tarea o grupo lógico, con el prefijo `feat(003)`, `test(003)` o `docs(003)`.
- Cualquier cambio de nombres acordado con la 002 se refleja primero en `plan.md`.
