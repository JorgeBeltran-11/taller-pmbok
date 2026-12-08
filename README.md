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
| Gerente | `gerente@pmbok.test` | Administrador: solo sus proyectos |

Contraseña de ambos: `Pmbok2026!`. Funciones: proyectos, fases PMBOK, dominios de desempeño, cuadro de mando integral, usuarios y auditoría. Pruebas: `docker compose exec app php artisan test`.

### Observabilidad (spec 004)

| Servicio | Dirección |
|---|---|
| Sitio | http://localhost:8000 |
| Métricas del sitio (Prometheus) | http://localhost:8000/metrics |
| Prometheus | http://localhost:9090 |
| Grafana (panel «PMBOK · Gestor de proyectos») | http://localhost:3000 (usuario `admin`, contraseña `admin`) |
