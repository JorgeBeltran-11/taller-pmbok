# Plan de implementación: Base técnica y pipeline de calidad

**Rama**: `001-base-y-ci` | **Fecha**: 2026-12-07 | **Spec**: [spec.md](spec.md)

**Entrada**: especificación en `specs/001-base-y-ci/spec.md`

## Resumen

Entregar un esqueleto ejecutable de la aplicación (Laravel + MongoDB) con una página de estado, un entorno local reproducible con Docker Compose y un pipeline de GitHub Actions que, en cada Pull Request, ejecute análisis estático, tests con cobertura y SonarQube con Quality Gate bloqueante, y publique un comentario automático con los resultados. Prometheus y Grafana quedan para la spec 011.

## Contexto técnico

**Lenguaje/Versión**: PHP 8.3 o superior (el mínimo que exija la última versión estable de Laravel)
**Dependencias principales**: Laravel (última versión estable), `mongodb/laravel-mongodb`, Tailwind CSS (vía Vite)
**Almacenamiento**: MongoDB. Esta spec no define colecciones de negocio; solo comprueba la conexión
**Pruebas**: PHPUnit, que ya viene con Laravel (tests escritos antes de la implementación, según la constitución; la constitución permite Pest o PHPUnit)
**Análisis estático**: Laravel Pint (estilo) y Larastan (tipos)
**Plataforma objetivo**: contenedores Linux con Docker Compose; desarrollo en Windows, macOS o Linux
**Tipo de proyecto**: aplicación web monolítica MVC
**Metas de rendimiento**: página de estado responde en menos de 500 ms en local; el pipeline entrega resultados en menos de 15 minutos (CE-004)
**Restricciones**: cobertura mínima del 80 % en Services y Policies; sin dependencias ni capas que no estén justificadas aquí
**Alcance**: una página de estado, un servicio de comprobación de salud, un pipeline y la configuración de SonarQube

## Verificación de la constitución

*Puerta: debe pasar antes de la investigación. Se revisa de nuevo tras el diseño.*

| Principio | Estado | Nota |
|---|---|---|
| I. Marco PMBOK 7 | N/A | No hay lógica de fases todavía (spec 003) |
| II. Aislamiento por proyecto | N/A | Sin datos de proyectos ni roles (spec 002) |
| III. Trazabilidad | N/A | La bitácora llega con la spec 002 |
| IV. Test-first | Cumple | Las tareas ponen los tests antes de la implementación |
| V. Calidad continua | Cumple | Es el objetivo principal de esta spec |
| VI. Usabilidad y accesibilidad | Cumple | Página de estado en español, con contraste y etiquetas accesibles |
| VII. MVC simple en Laravel | Cumple | Controller delgado + Service de salud, sin capas extra |
| VIII. Specs pequeñas | Cumple | Alcance acotado, demostrable con un comando |

Sin violaciones; no se requiere tabla de complejidad.

**Re-verificación tras el diseño (2026-12-07)**: se mantiene el cumplimiento. El diseño no añadió capas ni dependencias fuera de las justificadas en este plan.

## Decisiones clave

1. **Laravel en la raíz del repositorio**, no en una subcarpeta, para simplificar Docker, CI y SonarQube. Como la raíz ya contiene documentos, el esqueleto se crea en una carpeta temporal y se mueve (ver `quickstart.md`).
2. **Un Service de salud** (`HealthService`) comprueba la aplicación y MongoDB. El Controller solo lo llama y devuelve la vista o el JSON. Esto permite probar la lógica con tests unitarios.
3. **Un solo comando de arranque**: `docker compose up --build`. Levanta la aplicación y MongoDB. SonarQube local va en un perfil aparte (`--profile quality`) para no ralentizar el arranque diario.
4. **Pipeline en un solo workflow** (`.github/workflows/ci.yml`) con trabajos encadenados: estático → tests con cobertura → SonarQube con Quality Gate → comentario. El comentario se publica siempre, incluso si un paso falla.
5. **Comentario único y actualizable**: se identifica con un marcador oculto (`<!-- ci-resumen -->`) y se edita en cada ejecución (RF-008).
6. **SonarQube alcanzable desde GitHub**: los runners de GitHub no ven un SonarQube que corre en el portátil de alguien. Ver `research.md`. Decisión final: SonarQube Cloud, porque el repositorio es público. El workflow lee el token de los secretos del repositorio y la URL de una variable opcional, por lo que también funcionaría con un servidor propio.
7. **Bloqueo de merge**: se logra marcando el trabajo del Quality Gate como verificación obligatoria en la protección de rama de `main`. Es un ajuste manual en GitHub (ver `quickstart.md`).

## Estructura del proyecto

### Documentación (esta spec)

```text
specs/001-base-y-ci/
├── spec.md
├── plan.md              # Este archivo
├── research.md          # Decisiones y riesgos
├── data-model.md        # Sin entidades persistentes
├── quickstart.md        # Cómo arrancar y cómo verificar
├── contracts/
│   └── estado.md        # Contrato de la página y el JSON de estado
└── tasks.md
```

### Código fuente (raíz del repositorio)

```text
app/
├── Http/Controllers/EstadoController.php
└── Services/HealthService.php
resources/views/estado.blade.php
routes/web.php
tests/
├── Feature/EstadoTest.php
└── Unit/HealthServiceTest.php
docker/
└── php/Dockerfile
docker-compose.yml
sonar-project.properties
phpstan.neon
pint.json
.github/workflows/ci.yml
.env.example
README.md
```

**Decisión de estructura**: aplicación Laravel monolítica en la raíz, con Docker en `docker/` y el pipeline en `.github/workflows/`.

## Seguimiento de complejidad

Sin violaciones de la constitución que justificar.
