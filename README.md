# Gestor de proyectos de software (PMBOK 7.ª edición)

Aplicación web para gestionar proyectos de software siguiendo el PMBOK 7.ª edición. Proyecto académico de Arquitectura de Software (UTPL), desarrollado con Spec-Driven Development (Spec Kit).

Estado actual: **spec 001** (base técnica y pipeline de calidad). Hoy la aplicación muestra una página de estado en `/estado`.

## Requisitos previos

- Docker Desktop (con Docker Compose)
- Git

## Arrancar el sistema (un solo comando)

```bash
docker compose up --build
```

La primera vez tarda varios minutos: construye la imagen de PHP, instala las dependencias con Composer y genera `composer.lock`. Cuando termine, abre:

- Página de estado: <http://localhost:8000/estado>
- Estado en JSON: `curl -H "Accept: application/json" http://localhost:8000/estado`

> Después del primer arranque, haz commit de `composer.lock`. El pipeline lo necesita para instalar las mismas versiones.

## Tests y calidad en local

```bash
docker compose exec app vendor/bin/pint --test
docker compose exec app vendor/bin/phpstan analyse --memory-limit=1G
docker compose exec app vendor/bin/phpunit --coverage-text
```

## SonarQube local (opcional)

```bash
docker compose --profile quality up -d
```

Queda en <http://localhost:9000>. El análisis oficial del equipo corre en el pipeline.

## Pipeline de calidad (GitHub Actions)

Cada Pull Request hacia `main` ejecuta, en este orden:

1. `estatico`: Laravel Pint y Larastan.
2. `tests`: tests con informe de cobertura.
3. `quality-gate`: análisis de SonarQube y espera del Quality Gate.
4. `comentario`: publica (o actualiza) un único comentario en el PR con los resultados.

### Configuración única en GitHub

1. Crea el proyecto en SonarQube Cloud (<https://sonarcloud.io>) importando este repositorio. Comprueba que `sonar.projectKey` y `sonar.organization` de `sonar-project.properties` coinciden con los de tu cuenta.
2. En el repositorio: Settings → Secrets and variables → Actions → **Secrets** → crea `SONAR_TOKEN`.
3. (Solo si usas un SonarQube propio) en **Variables** crea `SONAR_HOST_URL`. Por defecto se usa `https://sonarcloud.io`.
4. Settings → Rules → Rulesets → New branch ruleset sobre `main`: exige Pull Request y marca como verificaciones obligatorias `estatico`, `tests` y `quality-gate`. Así un PR con el Quality Gate en rojo no se puede integrar.

## Desarrollo con Spec Kit (Spec-Driven Development)

El proyecto se construye con [GitHub Spec Kit](https://github.com/github/spec-kit): primero se escribe la especificación y, a partir de ella, el plan, las tareas y el código.

| Elemento | Dónde está |
|---|---|
| Constitución del proyecto | `.specify/memory/constitution.md` |
| Plantillas y scripts de Spec Kit | `.specify/` |
| Comandos de Spec Kit para Claude Code | `.claude/skills/speckit-*` (se invocan como `/speckit-specify`, `/speckit-plan`, etc.) |
| Especificaciones | `specs/NNN-nombre/` |
| Roadmap de specs | `plan.md` |

Ciclo de cada spec: `specify` → `clarify` → `plan` → `tasks` → `analyze` → `implement`. Cada spec vive en su propia rama `NNN-nombre` y termina en un Pull Request que debe pasar el pipeline. La plantilla de PR incluye el checklist del ciclo.

| Spec | Responsable | Estado |
|---|---|---|
| 001 Base técnica y pipeline de calidad | Jorge | Integrada en `main` ([documentos](specs/001-base-y-ci/)) |
| 002 Usuarios, roles y auditoría | Julio | En curso |
| 003 Portafolio de proyectos y fases | David | En curso |
| 011 Observabilidad (Prometheus y Grafana) | Leonardo | En curso |

Documentos de la spec 001: `spec.md`, `plan.md`, `research.md`, `data-model.md`, `quickstart.md`, `contracts/`, `tasks.md`, `checklists/requirements.md` y `analysis.md`.

## Estructura

```text
app/Http/Controllers/EstadoController.php   Controller delgado
app/Services/HealthService.php              Lógica de salud del sistema
resources/views/estado.blade.php            Página de estado
tests/                                      Tests unitarios y de funcionalidad
docker-compose.yml, docker/                 Entorno local
.github/workflows/ci.yml                    Pipeline de calidad
specs/                                      Especificaciones de Spec Kit
```

## Documentación del proceso

- `plan.md`: roadmap de especificaciones.
- `prompt.md`: enunciado completo de la aplicación.
- `.specify/memory/constitution.md`: principios del proyecto.

## Sitio funcional (spec 002)

Tras `docker compose up` el sitio queda en http://localhost:8000 con datos de demostración:

| Usuario | Correo | Rol |
|---|---|---|
| PMO | `superadmin@pmbok.test` | Superadmin: portafolio completo, usuarios, auditoría |
| Gerentes | `julio@pmbok.test`, `david@pmbok.test`, `leonardo@pmbok.test` | Administrador: solo sus proyectos |

Contraseña de ambos: `Pmbok2026!`. Funciones: proyectos, fases PMBOK, dominios de desempeño, cuadro de mando integral, usuarios y auditoría. Pruebas: `docker compose exec app php artisan test`.

### Observabilidad (spec 004)

| Servicio | Dirección |
|---|---|
| Sitio | http://localhost:8000 |
| Métricas del sitio (Prometheus) | http://localhost:8000/metrics |
| Prometheus | http://localhost:9090 |
| Grafana (panel «PMBOK · Gestor de proyectos») | http://localhost:3000 (usuario `admin`, contraseña `admin`) |

## Estilos y accesibilidad (spec 006)
- Estilos con **Tailwind CSS 4** (`resources/css/app.css`), compilados a `public/css/app.css`.
- Revisión **WCAG 2.2 AA** documentada en [`docs/accesibilidad.md`](docs/accesibilidad.md).

## Planificación, línea base y exportaciones (spec 007)
- **Tablero Kanban, cronograma Gantt y matriz RACI** por proyecto (`/proyectos/{id}/planificacion`): las tareas e hitos alimentan a la vez el tablero (por estado) y el Gantt (por fechas). Cada actividad RACI exige exactamente un Aprobador (A) y al menos un Responsable (R).
- **Línea base y solicitudes de cambio:** presupuesto y fecha de fin aprobados, con versión. El gerente solicita un cambio; el Superadmin lo aprueba o rechaza; al aprobarse se actualiza la línea base y la auditoría guarda el valor anterior y el nuevo.
- **Exportaciones del CMI:** Excel (.xlsx) y PDF generados en el servidor sin dependencias externas, además del CSV.
- **Policies:** `ProyectoPolicy` centraliza `ver`, `gestionar` y `aprobar`.

## Monitoreo en el pipeline y alertas
- En cada PR, el job `monitoreo` despliega la app en un entorno efímero, ejecuta una prueba de carga de 30 s (`scripts/carga.py`), consulta **Prometheus** (latencia p95 con el histograma `pmbok_http_request_duration_seconds_bucket`, tasa de errores 5xx, peticiones por segundo y memoria pico) y publica el artefacto `monitoreo` con `panel-grafana.svg`, `monitoreo.json` y `grafana-dashboard.json`. El comentario automático del PR incluye esas métricas y el enlace al artefacto.
- **Alertas básicas** (`docker/prometheus/alertas.yml`): sistema no disponible, MongoDB caído, tasa de errores alta, latencia p95 alta y CMI en rojo. Se ven en `http://localhost:9090/alerts` y en el dashboard de Grafana (panel «Alertas activas»).
- Al hacer merge a `main`, el job `imagen` construye el `Dockerfile` de producción y publica la imagen en GitHub Container Registry (`ghcr.io/<owner>/<repo>`).

## Arquitectura

```mermaid
flowchart LR
    Navegador["Navegador<br/>(Blade + CSS)"] -->|HTTP| Laravel
    subgraph Laravel["Laravel 13 (MVC simple)"]
        direction TB
        Rutas["Rutas + Middleware<br/>auth · rol · MedirPeticiones"] --> Controladores["Controladores delgados"]
        Controladores --> Requests["Form Requests<br/>(validación)"]
        Controladores --> Servicios["Servicios<br/>Proyecto · Cmi · Evm · Riesgo<br/>SolicitudFase · Usuario · Auditoria · Metricas"]
        Servicios --> Modelos["Modelos Eloquent-MongoDB"]
    end
    Modelos --> Mongo[("MongoDB 7")]
    Prometheus["Prometheus :9090"] -->|scrape /metrics| Laravel
    Grafana["Grafana :3000"] --> Prometheus
    GitHub["GitHub Actions<br/>Pint · Larastan · PHPUnit · SonarQube"] -.->|Quality Gate bloquea el merge| Laravel
```

**Decisiones de arquitectura**

- MVC simple de Laravel: los controladores solo coordinan; las reglas de negocio (fases, EVM, CMI, riesgos) viven en servicios, por eso se prueban sin HTTP.
- Autorización por rol con un middleware (`rol:superadmin`) y aislamiento por proyecto con la **Policy** `ProyectoPolicy` (`ver`, `gestionar`, `aprobar`), aplicada en `ProyectoService::encontrarVisible` y en las vistas con `@can` (un proyecto ajeno responde 404).
- Un proyecto cerrado queda archivado en solo lectura (`Proyecto::exigirEditable`).
- MongoDB: los datos que siempre se leen junto con el proyecto se **incrustan**; lo que tiene vida propia se **referencia**.

## Modelo de datos en MongoDB

```mermaid
erDiagram
    USERS ||--o{ PROYECTOS : "gerente_id (referencia)"
    PROYECTOS ||--o{ SOLICITUDES_FASE : "proyecto_id (referencia)"
    PROYECTOS ||--o{ SOLICITUDES_CAMBIO : "proyecto_id (referencia)"
    USERS ||--o{ AUDITORIAS : "usuario_id (referencia)"
    PROYECTOS {
        string codigo UK
        string nombre
        string gerente_id
        string fase
        string estado
        float presupuesto
        float costo_real
        float avance_planificado
        float avance_real
        object dominios "incrustado"
        array indicadores "incrustado (CMI)"
        array entregables "incrustado"
        array riesgos "incrustado"
        array tareas "incrustado (Kanban y Gantt)"
        array raci "incrustado"
        object linea_base "incrustado (version, presupuesto, fecha_fin)"
    }
    USERS {
        string name
        string email UK
        string password
        string rol
        bool activo
    }
    SOLICITUDES_FASE {
        string proyecto_id
        string fase_origen
        string fase_destino
        string estado
        string resuelto_por
        string comentario
    }
    SOLICITUDES_CAMBIO {
        string proyecto_id
        string tipo "presupuesto o fecha_fin"
        string valor_anterior
        string valor_nuevo
        string estado
    }
    AUDITORIAS {
        string usuario_nombre
        string accion
        string entidad
        string detalle
    }
```

| Colección | Qué se incrusta y por qué | Qué se referencia |
|---|---|---|
| `proyectos` | `dominios`, `indicadores`, `entregables`, `riesgos`, `tareas`, `raci` y `linea_base`: se leen siempre con el proyecto y nunca solos | `gerente_id` → `users` |
| `solicitudes_fase` | — | `proyecto_id` → `proyectos` (tiene su propio ciclo: pendiente, aprobada, rechazada) |
| `solicitudes_cambio` | — | `proyecto_id` → `proyectos` (cambios de línea base con su propio ciclo; al aprobarse actualizan `linea_base`) |
| `auditorias` | — | `usuario_id` → `users` (más una copia del nombre en el momento de la acción) |

**Índices** (se crean con `php artisan pmbok:indices`, que `docker compose up` ejecuta solo): `users.email` (único), `proyectos.codigo` (único), `proyectos.gerente_id`, `proyectos.{fase, estado}`, `solicitudes_fase.{proyecto_id, estado}`, `solicitudes_cambio.{proyecto_id, estado}`, `auditorias.created_at` (descendente).

## Guía breve de uso

**Superadmin / PMO** (`superadmin@pmbok.test`): crea proyectos y asigna gerente; aprueba o rechaza las solicitudes de cambio de fase (con responsable, fecha y comentario); gestiona usuarios; consulta la auditoría y el cuadro de mando de todo el portafolio, que puede exportar a Excel (.xlsx), PDF o CSV; aprueba o rechaza las solicitudes de cambio de la línea base.

**Administrador / gerente** (`julio@pmbok.test`, `david@pmbok.test`, `leonardo@pmbok.test`): ve solo sus proyectos; completa los entregables de la fase, evalúa los dominios PMBOK 7, registra riesgos e indicadores del CMI, sigue el valor ganado y solicita el paso a la siguiente fase, planifica con el tablero Kanban, el cronograma Gantt y la matriz RACI, y pide cambios de la línea base (presupuesto o fecha de fin).

Contraseña de todos los usuarios de demostración: `Pmbok2026!`. Datos de demostración: 1 superadmin, 3 gerentes y 5 proyectos (en Inicio, Planificación, Ejecución, Monitoreo y Cierre, con salud verde, ámbar y roja).
