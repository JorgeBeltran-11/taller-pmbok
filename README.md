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
