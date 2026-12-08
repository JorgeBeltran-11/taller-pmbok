# Plan de implementación: Portafolio de proyectos y motor de fases

**Rama**: `003-portafolio-fases` | **Fecha**: 2026-12-07 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación en `specs/003-portafolio-fases/spec.md`

## Resumen

Registrar proyectos, asignarles gerente y consultarlos en un portafolio filtrable, y construir un motor genérico de fases (Inicio → Planificación → Ejecución → Seguimiento y control → Cierre) con entregables configurables por fase, solicitud de paso por el gerente y aprobación o rechazo por el Superadmin. El motor expone una clave por entregable para que las specs 004 a 009 marquen sus entregables sin tocar el motor.

## Contexto técnico

**Lenguaje/Versión**: PHP 8.3+, Laravel 13 (base de la spec 001)
**Dependencias principales**: `mongodb/laravel-mongodb` (ya instalado), Tailwind CSS vía Vite. No se añaden dependencias nuevas
**Almacenamiento**: MongoDB. Colecciones nuevas: `proyectos`, `plantillas_entregables`, `solicitudes_fase`
**Pruebas**: PHPUnit (como en 001), escritos antes de la implementación
**Análisis estático**: Pint y Larastan (pipeline de 001)
**Plataforma objetivo**: Docker Compose en local; GitHub Actions en CI
**Tipo de proyecto**: aplicación web monolítica MVC
**Metas de rendimiento**: portafolio de 50 proyectos con filtros en < 2 s (CE-005)
**Restricciones**: cobertura ≥ 80 % en Services y Policies (el Quality Gate exige 80 % en código nuevo, así que también Controllers y Form Requests necesitan tests de funcionalidad)
**Alcance**: CRUD de proyectos, portafolio, configuración de entregables, motor de fases, vistas Blade y datos semilla

## Dependencia con la spec 002 (coordinar con su responsable)

Esta spec necesita de la 002 tres cosas. Se acuerda esta interfaz mínima; si 002 aún no está fusionada, 003 la usa igual y los tests crean los usuarios con factories:

| Necesidad | Interfaz acordada |
|---|---|
| Rol del usuario | `User::esSuperadmin(): bool` y `User::esGerente(): bool` (atributo `rol` con valores `superadmin` y `gerente`) |
| Usuario activo | `User::$activo` (bool) |
| Auditoría | `AuditoriaService::registrar(User $actor, string $accion, string $entidad, string $entidadId, ?array $antes, ?array $despues): void` |
| Autenticación | middleware `auth` de Laravel |

Si la 002 elige otros nombres, se ajusta solo `ProyectoPolicy`, `PlantillaEntregablePolicy` y las llamadas a la auditoría. **Acción**: confirmar esta tabla con la persona responsable de la spec 002 antes de implementar.

## Verificación de la constitución

*Puerta: debe pasar antes de la investigación. Se revisa de nuevo tras el diseño.*

| Principio | Estado | Nota |
|---|---|---|
| I. Marco PMBOK 7 | Cumple | 5 fases en orden; no se avanza sin entregables obligatorios ni aprobación registrada; cada entregable lleva su dominio de desempeño |
| II. Aislamiento por proyecto | Cumple | `ProyectoPolicy` en cada acción y scope `visiblesPara($user)` en el portafolio; tests de acceso denegado |
| III. Trazabilidad | Cumple | Cada cambio pasa por `AuditoriaService`; historial de fases embebido en el proyecto |
| IV. Test-first | Cumple | Las tareas ponen los tests antes de cada implementación |
| V. Calidad continua | Cumple | Usa el pipeline de 001 sin cambios |
| VI. Usabilidad y accesibilidad | Cumple | Indicador de ciclo de vida con texto, estados vacíos, mensajes de error junto al campo, navegación por teclado |
| VII. MVC simple | Cumple | Controllers delgados, Form Requests, Policies y 3 Services; sin repositorios ni capas extra |
| VIII. Specs pequeñas | Cumple | Demostrable con datos semilla: 1 superadmin, 2 gerentes, 4 proyectos en fases distintas |

Sin violaciones; no se requiere tabla de complejidad.

## Decisiones clave

1. **Fases como enum PHP** (`App\Enums\Fase`, backed string) con `orden()`, `siguiente()`, `anterior()` y `etiqueta()`. Las fases son fijas por la constitución; no necesitan colección.
2. **Entregables del proyecto embebidos** en el documento `proyectos`, agrupados por fase (`entregables.inicio[]`, etc.). Se leen siempre junto con el proyecto y son pocos (< 20 por fase). Se copian de la plantilla al entrar en la fase (snapshot, RF-006).
3. **Historial de fases embebido** (`historial_fases[]`): crece como máximo con unas pocas entradas por proyecto.
4. **Solicitudes de paso en colección propia** (`solicitudes_fase`): el Superadmin necesita listar las pendientes de todo el portafolio, y conviene conservar las rechazadas y anuladas sin inflar el proyecto.
5. **Una sola solicitud pendiente por proyecto**: índice único parcial en `solicitudes_fase` sobre `proyecto_id` con `estado = pendiente`.
6. **Concurrencia en la aprobación**: el avance se hace con una actualización condicional (`where _id = X and fase_actual = origen`). Si no modifica ningún documento, la aprobación falla con un error controlado (caso límite de aprobaciones simultáneas). Se evitan transacciones de MongoDB, que exigen replica set.
7. **Clave estable por entregable** (`clave`, por ejemplo `acta_constitucion`): `MotorFasesService::marcarEntregable($proyecto, $clave, ...)` es el punto de integración para 004 a 009.
8. **Rutas anidadas bajo `/proyectos/{proyecto}`** con route model binding y `authorize()` en cada acción. Un gerente que pide un proyecto ajeno recibe 404 (no revela si existe), implementado con `Response::denyAsNotFound()` en la Policy.

## Services

| Service | Responsabilidad |
|---|---|
| `ProyectoService` | Crear (fase Inicio, estado Activo, snapshot de entregables de Inicio), editar, cambiar gerente, cambiar estado; auditar |
| `MotorFasesService` | Marcar/reabrir entregables, `pendientesObligatorios()`, `progreso()`, solicitar, aprobar, rechazar, anular y retroceder; auditar |
| `PlantillaEntregableService` | Alta, edición y desactivación de plantillas; `paraFase(Fase)`; auditar |

## Estructura del proyecto

### Documentación (esta spec)

```text
specs/003-portafolio-fases/
├── spec.md
├── plan.md              # Este archivo
├── research.md
├── data-model.md
├── quickstart.md
├── contracts/
│   └── rutas.md
└── tasks.md
```

### Código fuente (raíz del repositorio)

```text
app/
├── Enums/Fase.php
├── Enums/EstadoProyecto.php
├── Enums/EstadoSolicitud.php
├── Enums/DominioDesempeno.php
├── Models/Proyecto.php
├── Models/PlantillaEntregable.php
├── Models/SolicitudFase.php
├── Services/ProyectoService.php
├── Services/MotorFasesService.php
├── Services/PlantillaEntregableService.php
├── Policies/ProyectoPolicy.php
├── Policies/PlantillaEntregablePolicy.php
├── Http/Controllers/ProyectoController.php
├── Http/Controllers/EntregableController.php
├── Http/Controllers/SolicitudFaseController.php
├── Http/Controllers/PlantillaEntregableController.php
└── Http/Requests/ (GuardarProyectoRequest, MarcarEntregableRequest, SolicitarFaseRequest,
                    ResolverSolicitudRequest, RetrocederFaseRequest, GuardarPlantillaRequest)
resources/views/proyectos/ (index, create, edit, show, _ciclo-vida)
resources/views/configuracion/entregables/ (index, form)
database/seeders/ (PlantillaEntregableSeeder, ProyectoDemoSeeder)
database/factories/ (ProyectoFactory, PlantillaEntregableFactory)
tests/Unit/ (FaseTest, MotorFasesServiceTest, ProyectoServiceTest, PlantillaEntregableServiceTest)
tests/Feature/ (PortafolioTest, ProyectoCrudTest, EntregablesTest, PasoFaseTest,
                ConfiguracionEntregablesTest, AislamientoProyectoTest)
```

**Decisión de estructura**: se sigue el MVC de la 001; los enums van en `app/Enums` porque los usan modelos, servicios y vistas.

## Seguimiento de complejidad

Sin violaciones de la constitución que justificar.
