---

description: "Lista de tareas de la spec 001: base técnica y pipeline de calidad"
---

# Tareas: Base técnica y pipeline de calidad

**Entrada**: documentos en `specs/001-base-y-ci/`
**Requisitos**: plan.md, spec.md, research.md, data-model.md, contracts/estado.md
**Nota**: se usa PHPUnit en lugar de Pest, porque ya viene configurado en Laravel.
**Pruebas**: obligatorias. La constitución exige escribirlas antes de la implementación.

## Formato: `[ID] [P?] [Historia] Descripción`

- **[P]**: se puede hacer en paralelo (archivos distintos, sin dependencias)
- **[US1..US3]**: historia de usuario de la spec

---

## Fase 1: Preparación

- [x] T001 Crear el esqueleto de Laravel en la raíz del repositorio siguiendo `quickstart.md` (sin sobrescribir `CLAUDE.md`, `plan.md`, `prompt.md` ni `.specify/`)
- [x] T002 Instalar `mongodb/laravel-mongodb` y configurar la conexión a MongoDB en `config/database.php` y `.env.example`
- [x] T003 [P] Usar PHPUnit (incluido en Laravel) en `tests/` y `phpunit.xml`; la constitución permite Pest o PHPUnit
- [x] T004 [P] Configurar Laravel Pint en `pint.json`
- [x] T005 [P] Instalar y configurar Larastan en `phpstan.neon`

---

## Fase 2: Fundamentos (bloquean todas las historias)

- [x] T006 Crear `docker/php/Dockerfile` con PHP, extensión de MongoDB y PCOV
- [x] T007 Crear `docker-compose.yml` con los servicios `app` y `mongodb`
- [x] T008 Documentar variables de entorno en `.env.example`
- [x] T009 Crear `README.md` con requisitos previos y el comando de arranque (RF-009)

**Punto de control**: `docker compose up --build` levanta app y MongoDB.

---

## Fase 3: Historia 1 - Levantar el sistema con un comando (P1) 🎯 MVP

**Meta**: abrir la página de estado en el navegador tras un solo comando.
**Prueba independiente**: en un equipo limpio, ejecutar el comando y abrir `http://localhost:8000/estado`.

### Tests (escribirlos primero y verificar que fallan)

- [x] T010 [P] [US1] Test unitario del servicio de salud (operativo, MongoDB caído, versión) en `tests/Unit/HealthServiceTest.php`
- [x] T011 [P] [US1] Test de funcionalidad de `GET /estado` en HTML y JSON, con 200 y con 503, en `tests/Feature/EstadoTest.php`

### Implementación

- [x] T012 [US1] Implementar `app/Services/HealthService.php` (comprobación de aplicación y MongoDB)
- [x] T013 [US1] Implementar `app/Http/Controllers/EstadoController.php` (delgado, usa el servicio)
- [x] T014 [US1] Registrar la ruta `GET /estado` en `routes/web.php`
- [x] T015 [US1] Crear `resources/views/estado.blade.php` en español, con contraste y estado también en texto (WCAG 2.2 AA)
- [x] T016 [US1] Añadir la variable de versión de compilación y mostrarla en la página

**Punto de control**: los tests de US1 pasan y la página se ve con el comando único.

---

## Fase 4: Historia 2 - Verificación automática en cada PR (P1)

**Meta**: cada PR ejecuta análisis estático, tests con cobertura y Quality Gate.
**Prueba independiente**: abrir un PR de prueba y ver las tres verificaciones.

- [x] T017 [P] [US2] Crear `sonar-project.properties` (fuentes, informe de cobertura Clover, exclusiones del código generado)
- [x] T018 [US2] Crear `.github/workflows/ci.yml` con el disparador `pull_request` y el trabajo de análisis estático (Pint y Larastan)
- [x] T019 [US2] Añadir al workflow el trabajo de tests con cobertura (MongoDB como servicio, informe `coverage.xml`)
- [x] T020 [US2] Añadir al workflow el trabajo de SonarQube con espera del Quality Gate
- [x] T021 [US2] Configurar en GitHub los secretos `SONAR_TOKEN` y `SONAR_HOST_URL` (paso manual, ver `quickstart.md`)
- [x] T022 [US2] Proteger `main` y marcar como obligatoria la verificación del Quality Gate (paso manual)

**Punto de control**: un PR con el umbral incumplido queda marcado como no integrable.

---

## Fase 5: Historia 3 - Comentario automático con resultados (P2)

**Meta**: un único comentario en el PR con tests, cobertura y estado del umbral.
**Prueba independiente**: en un PR de prueba, ver un solo comentario que se actualiza.

- [x] T023 [US3] Añadir al workflow el trabajo que arma el resumen (tests aprobados, cobertura, estado del Quality Gate con enlace)
- [x] T024 [US3] Publicar el comentario con marcador oculto y actualizarlo en cada ejecución, sin duplicarlo
- [x] T025 [US3] Hacer que el comentario se publique también cuando un paso falle e indique cuál

**Punto de control**: el PR muestra un solo comentario actualizado.

---

## Fase final: Cierre

- [x] T026 [P] Actualizar `CLAUDE.md` con el estado real del proyecto (ya hay código, comandos de build y tests)
- [x] T027 Ejecutar la validación completa de `quickstart.md` con un PR de prueba (falla, corrige, pasa)
- [x] T028 Comprobar que la cobertura de `HealthService` supera el 80 % (constitución IV)

---

## Dependencias y orden de ejecución

- **Preparación (Fase 1)**: puede empezar de inmediato.
- **Fundamentos (Fase 2)**: depende de la Fase 1 y bloquea las historias.
- **US1 (Fase 3)**: depende de la Fase 2.
- **US2 (Fase 4)**: depende de US1, porque el pipeline necesita tests y código que analizar.
- **US3 (Fase 5)**: depende de US2, porque comenta los resultados de las verificaciones.
- **Cierre**: depende de todas las historias.

Dentro de cada historia: tests primero, luego servicios, luego controlador y vista.

### Oportunidades de paralelismo

- T003, T004 y T005 se hacen a la vez.
- T010 y T011 se escriben a la vez.
- T017 se puede adelantar mientras se termina US1.

## Estrategia de implementación

1. Completar Preparación y Fundamentos.
2. Completar US1 y validar la página de estado (MVP).
3. Añadir US2 y comprobar el bloqueo con un PR de prueba.
4. Añadir US3 y comprobar el comentario.
5. Cerrar con la validación del `quickstart.md`.

## Notas

- Haz commit después de cada tarea o grupo lógico.
- T021 y T022 son pasos manuales en GitHub; coordínalos con el equipo antes de abrir el primer PR.
