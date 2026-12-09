# Plan de implementación: Filtros del portafolio y comentario obligatorio

**Rama**: `003-portafolio-fases` | **Fecha**: 2026-12-08 | **Spec**: [spec.md](spec.md)

## Resumen

Ampliar el portafolio existente (`ProyectoController@index`) con filtros por fase, estado y gerente, y exigir un comentario al aprobar, rechazar o retroceder una fase. Se modifica el código de la 002 y la 004 sin añadir dependencias, colecciones ni índices.

## Contexto técnico

**Lenguaje/Versión**: PHP 8.3, Laravel 13
**Almacenamiento**: MongoDB (`mongodb/laravel-mongodb`); colecciones `proyectos` y `solicitudes_fase` sin cambios de esquema
**Pruebas**: PHPUnit sobre `Tests\MongoTestCase`, escritas antes de la implementación
**Restricciones**: cobertura ≥ 80 % del código nuevo (Quality Gate)

## Verificación de la constitución

| Principio | Estado | Nota |
|---|---|---|
| I. Marco PMBOK 7 | Cumple | Cada decisión de fase queda con su comentario |
| II. Aislamiento por proyecto | Cumple | El filtro de gerente se ignora para administradores; test dedicado |
| III. Trazabilidad | Cumple | La justificación del retroceso se escribe en la auditoría |
| IV. Test-first | Cumple | `PortafolioFiltrosTest` y `ComentarioFaseTest` antes del código |
| V. Calidad continua | Cumple | Sin cambios en el pipeline |
| VI. Usabilidad y accesibilidad | Cumple | Etiquetas en cada filtro y campo, estado vacío con salida, conteo con `role="status"` |
| VII. MVC simple | Cumple | Dos Form Requests nuevos; la lógica sigue en los Services |
| VIII. Specs pequeñas | Cumple | Dos historias, demostrables con los datos semilla |

## Diseño

| Pieza | Cambio |
|---|---|
| `FiltrarProyectosRequest` (nuevo) | Valida `fase` y `estado` con `Rule::enum`, `gerente` como texto; `filtros()` devuelve solo los que tienen valor |
| `ComentarioFaseRequest` (nuevo) | `comentario` obligatorio, 3 a 300 caracteres; se usa en aprobar, rechazar y retroceder |
| `ProyectoService::visiblesPara(User, array $filtros = [])` | Aplica fase y estado; gerente solo si el usuario es Superadmin |
| `ProyectoService::retrocederFase(..., string $justificacion)` | Exige justificación y la añade al detalle de la auditoría |
| `SolicitudFaseService::aprobar/rechazar` | El comentario pasa a ser obligatorio (`exigirComentario`) |
| `ProyectoController@index` | Recibe los filtros y pasa fases, estados y gerentes a la vista |
| `ProyectoController@retroceder`, `SolicitudController@aprobar/rechazar` | Usan `ComentarioFaseRequest` |
| Vistas | `proyectos/index`: formulario GET de filtros y estado vacío; `solicitudes/index` y `proyectos/mostrar`: campos obligatorios con etiqueta |

**Por qué validar en el Request y en el Service**: el Request da el mensaje al usuario; el Service protege la regla si otra parte del código (seeders, specs futuras) lo llama directamente.

## Archivos

```text
app/Http/Requests/FiltrarProyectosRequest.php     (nuevo)
app/Http/Requests/ComentarioFaseRequest.php       (nuevo)
app/Services/ProyectoService.php
app/Services/SolicitudFaseService.php
app/Http/Controllers/ProyectoController.php
app/Http/Controllers/SolicitudController.php
resources/views/proyectos/index.blade.php
resources/views/proyectos/mostrar.blade.php
resources/views/solicitudes/index.blade.php
tests/Feature/PortafolioFiltrosTest.php           (nuevo)
tests/Feature/ComentarioFaseTest.php              (nuevo)
tests/Feature/ProyectoTest.php                    (envía comentario al retroceder)
tests/Feature/SolicitudFaseTest.php               (envía comentario al aprobar y rechazar)
```

## Seguimiento de complejidad

Sin violaciones de la constitución.
