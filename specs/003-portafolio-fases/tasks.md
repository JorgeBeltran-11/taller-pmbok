# Tareas 003: Filtros del portafolio y comentario obligatorio

**Pruebas**: obligatorias y antes de la implementación (constitución IV).

## US1: Filtrar el portafolio

- [x] T1 [US1] Tests de filtros por fase, estado, gerente, combinados, aislamiento del gerente, estado vacío, valores inválidos y selección persistente en `tests/Feature/PortafolioFiltrosTest.php`
- [x] T2 [US1] `FiltrarProyectosRequest` con mensajes en español
- [x] T3 [US1] Filtros en `ProyectoService::visiblesPara` (gerente solo para el Superadmin)
- [x] T4 [US1] `ProyectoController@index` con filtros, fases, estados y gerentes
- [x] T5 [US1] Formulario de filtros, conteo y estado vacío con "Quitar filtros" en `proyectos/index`

## US2: Comentario obligatorio

- [x] T6 [P] [US2] Tests de aprobar, rechazar y retroceder sin comentario, longitud, auditoría y servicios en `tests/Feature/ComentarioFaseTest.php`
- [x] T7 [P] [US2] Ajustar `ProyectoTest` y `SolicitudFaseTest` para enviar el comentario
- [x] T8 [US2] `ComentarioFaseRequest`
- [x] T9 [US2] Comentario obligatorio en `SolicitudFaseService::aprobar/rechazar`
- [x] T10 [US2] Justificación obligatoria en `ProyectoService::retrocederFase` y en la auditoría
- [x] T11 [US2] Controladores con `ComentarioFaseRequest`
- [x] T12 [US2] Campos obligatorios con etiqueta en `solicitudes/index` y `proyectos/mostrar`

## Cierre

- [ ] T13 Ejecutar Pint, Larastan y PHPUnit en Docker
- [ ] T14 Probar a mano: filtrar como Superadmin y como gerente; aprobar sin comentario; retroceder con justificación
- [ ] T15 Abrir el PR hacia `main` y revisar el comentario automático del pipeline
