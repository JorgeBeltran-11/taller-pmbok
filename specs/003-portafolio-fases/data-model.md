# Modelo de datos: Portafolio de proyectos y motor de fases

Base de datos MongoDB con `mongodb/laravel-mongodb`. Se indica qué se embebe, qué se referencia y los índices.

## Enums (código, no colecciones)

| Enum | Valores |
|---|---|
| `Fase` | `inicio`, `planificacion`, `ejecucion`, `seguimiento_control`, `cierre` (orden 1 a 5) |
| `EstadoProyecto` | `activo`, `en_pausa`, `cancelado` (`cerrado` lo añade la spec 009) |
| `EstadoSolicitud` | `pendiente`, `aprobada`, `rechazada`, `anulada` |
| `DominioDesempeno` | `interesados`, `equipo`, `enfoque_ciclo_vida`, `planificacion`, `trabajo_proyecto`, `entrega`, `medicion`, `incertidumbre` |

## Colección `proyectos`

| Campo | Tipo | Notas |
|---|---|---|
| `_id` | ObjectId | |
| `codigo` | string | Único, mayúsculas, p. ej. `PRY-2026-001` |
| `nombre` | string | 3 a 150 caracteres |
| `descripcion` | string | Opcional, hasta 2000 |
| `fecha_inicio_prevista` | date | |
| `fecha_fin_prevista` | date | ≥ inicio |
| `gerente_id` | ObjectId | **Referencia** a `users` |
| `estado` | string | `EstadoProyecto` |
| `fase_actual` | string | `Fase` |
| `entregables` | objeto | **Embebido**. Clave = fase; valor = arreglo de entregables (ver abajo). Solo existen las fases ya iniciadas |
| `historial_fases` | arreglo | **Embebido** (ver abajo) |
| `created_at`, `updated_at` | date | |

### Entregable embebido (`entregables.<fase>[]`)

| Campo | Tipo | Notas |
|---|---|---|
| `clave` | string | Copiada de la plantilla; única dentro de la fase |
| `nombre`, `descripcion` | string | Copiados (snapshot) |
| `dominio` | string | `DominioDesempeno` |
| `obligatorio` | bool | |
| `estado` | string | `pendiente` o `completo` |
| `evidencia` | string? | Nota del gerente al completarlo |
| `completado_por` | ObjectId? | Referencia a `users` |
| `completado_en` | date? | |

### Registro de historial embebido (`historial_fases[]`)

| Campo | Tipo | Notas |
|---|---|---|
| `tipo` | string | `avance` o `retroceso` |
| `desde`, `hacia` | string | `Fase` |
| `solicitud_id` | ObjectId? | En los avances |
| `actor_id` | ObjectId | Quien aprobó o retrocedió |
| `comentario` | string | Obligatorio |
| `fecha` | date | |

**Índices**: `{ codigo: 1 }` único; `{ gerente_id: 1, fase_actual: 1, estado: 1 }` para el portafolio del gerente; `{ fase_actual: 1, estado: 1 }` para los filtros del Superadmin.

## Colección `plantillas_entregables`

| Campo | Tipo | Notas |
|---|---|---|
| `_id` | ObjectId | |
| `fase` | string | `Fase` |
| `clave` | string | snake_case; única por fase; no editable tras crearse |
| `nombre` | string | |
| `descripcion` | string? | |
| `dominio` | string | `DominioDesempeno` |
| `obligatorio` | bool | |
| `activo` | bool | Desactivar en lugar de borrar |
| `orden` | int | Orden de presentación |

**Índices**: `{ fase: 1, clave: 1 }` único; `{ fase: 1, activo: 1, orden: 1 }`.

## Colección `solicitudes_fase`

| Campo | Tipo | Notas |
|---|---|---|
| `_id` | ObjectId | |
| `proyecto_id` | ObjectId | **Referencia** a `proyectos` |
| `desde`, `hacia` | string | `Fase`; `hacia` siempre es `desde.siguiente()` |
| `estado` | string | `EstadoSolicitud` |
| `solicitada_por` | ObjectId | Gerente |
| `comentario_solicitud` | string | |
| `resuelta_por` | ObjectId? | Superadmin, o el sistema si se anula |
| `comentario_resolucion` | string? | Obligatorio al aprobar o rechazar |
| `solicitada_en`, `resuelta_en` | date | |

**Índices**: `{ proyecto_id: 1, estado: 1 }`; índice **único parcial** `{ proyecto_id: 1 }` con `partialFilterExpression: { estado: 'pendiente' }` (RF-009); `{ estado: 1, solicitada_en: -1 }` para la bandeja del Superadmin.

## Reglas de transición

```text
solicitar:  estado=activo ∧ sin pendiente ∧ pendientesObligatorios(fase_actual)=∅ ∧ fase_actual≠cierre
aprobar:    solicitud.pendiente ∧ proyecto.fase_actual = solicitud.desde
            → update condicional fase_actual=hacia, push historial, snapshot entregables[hacia]
rechazar:   solicitud.pendiente → rechazada
anular:     al reabrir un entregable con solicitud pendiente → anulada (actor = sistema)
retroceder: Superadmin ∧ fase_actual≠inicio ∧ sin pendiente → fase_actual=anterior, push historial
            (los entregables de la fase anterior se conservan como estaban)
```

## Datos semilla

- Plantillas por defecto (alineadas con `prompt.md` §3): Inicio → acta de constitución (enfoque), registro de interesados (interesados); Planificación → enfoque de desarrollo, EDT/backlog, cronograma, presupuesto, RACI, registro de riesgos, plan de comunicaciones; Ejecución → tablero de tareas, registro de horas y costos, entregables aceptados; Seguimiento y control → informe de valor ganado, registro de cambios, riesgos actualizados; Cierre → informe final, lecciones aprendidas, aceptación del cliente.
- 4 proyectos demo: 2 en Inicio (uno con todo completo), 1 en Planificación, 1 en pausa.
