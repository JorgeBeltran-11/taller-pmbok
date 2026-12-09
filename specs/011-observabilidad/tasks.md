---
description: "Tareas de implementación para la observabilidad con Prometheus y Grafana"
---

# Tareas: Observabilidad con Prometheus y Grafana

**Entrada**: documentos en `specs/011-observabilidad/`
**Requisitos**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/metrics.md`, `quickstart.md`
**Pruebas**: obligatorias; se escriben antes de la implementación conforme a la constitución.
**Organización**: tareas agrupadas por historia de usuario para habilitar implementación y validación incremental.

## Formato: `[ID] [P?] [US] Descripción`

- **[P]**: puede ejecutarse en paralelo porque trabaja en archivos diferentes y no depende de tareas incompletas.
- **[US1..US4]**: historia de usuario de `spec.md`.
- Cada tarea indica sus archivos y sus condiciones externas cuando corresponda.

---

## Fase 1: Setup - preparación de infraestructura

**Propósito**: preparar el runtime local/PR sin definir el runtime de producción.

- [ ] T001 [P] Crear la imagen local/PR PHP 8.3-FPM e instalar/habilitar APCu en `docker/php/Dockerfile` y `docker/php/conf.d/apcu.ini`; configurar memoria APCu y el pool reproducible `pm=static`, `pm.max_children=6` en `docker/php/www.conf`.
- [x] T002 [P] Crear la configuración Nginx con `fastcgi_pass` al servicio FPM por el puerto interno 9000, sin publicar FPM al host, en `docker/nginx/default.conf`.
- [x] T003 Integrar PHP-FPM y Nginx en servicios Compose con un contenedor de aplicación por instancia, red interna y puertos HTTP existentes conservados en `docker-compose.yml` (depende de T001 y T002).
- [ ] T004 Añadir perfiles aislados para monitoreo/carga y fijar las imágenes aprobadas `prom/prometheus:v3.16.0`, `grafana/grafana:13.3.2`, `prom/alertmanager:v0.35.1` y `grafana/k6:2.4.0` en `docker-compose.yml`.
- [ ] T005 Validar que los tags fijados existen y son compatibles mediante `docker compose config --images`, pull y smoke tests de versiones, readiness, scrape y consulta; registrar comandos y resultados en `specs/011-observabilidad/quickstart.md` (depende de T004).

---

## Fase 2: Foundational - fundamentos compartidos

**Propósito**: completar los prerrequisitos comunes para instrumentación, local/PR y CI.

- [ ] T006 Añadir `promphp/prometheus_client_php` a `composer.json` y `composer.lock` y verificar su compatibilidad con PHP 8.3/Laravel 13 mediante resolución y pruebas de arranque del contenedor.
- [ ] T007 Crear `config/observability.php` y documentar en `.env.example` los controles no secretos de métricas y almacenamiento APCu, sin incluir credenciales ni valores de producción.
- [ ] T008 Habilitar APCu en los jobs PHP 8.3 pertinentes y `apc.enable_cli=1` solo para pruebas que lo necesiten en `.github/workflows/ci.yml`; conservar la generación y transferencia del reporte Clover existente.

**Punto de control**: Compose puede iniciar PHP-FPM/Nginx con APCu sin exponer FPM; las dependencias y variables quedan documentadas antes de iniciar las historias.

---

## Fase 3: Historia 1 - Revisar métricas de cada Pull Request (P1) 🎯 MVP

**Meta**: recolectar y publicar resultados válidos de la ejecución temporal, con captura validada y diagnóstico honesto ante fallos.

**Prueba independiente**: verificar métricas por instancia, aislamiento del entorno, probe de concurrencia, estados honestos ante fallos y comentario/artifact asociados al run. La prueba k6 representativa queda bloqueada hasta que el equipo apruebe la ruta; ese bloqueo no detiene la configuración local ni la prueba de capacidad del runtime.

### Tests (escribir primero y verificar que fallen)

- [x] T009 [P] [US1] Crear pruebas del contrato `GET /metrics`, tipos, unidades, labels de baja cardinalidad, buckets y exclusión del propio endpoint en `tests/Feature/PrometheusMetricsTest.php`, siguiendo `specs/011-observabilidad/contracts/metrics.md`.
- [x] T010 [P] [US1] Crear pruebas del lector de memoria para cgroups v1/v2, rutas ausentes, permisos y contenido inválido; ante fallo verificar `app_container_memory_collection_success=0`, diagnóstico observable, ausencia de gauge obsoleto y continuidad de métricas HTTP en `tests/Unit/Monitoring/ContainerMemoryCollectorTest.php`.
- [ ] T011 [P] [US1] Crear pruebas de integración APCu con escrituras desde workers FPM distintos, lectura por scrape, reinicios, presión/evicciones y dos instancias con targets directos en `tests/Feature/PrometheusApcuIntegrationTest.php`; fallar si hay fragmentación, pérdida o duplicación.
- [ ] T012 [P] [US1] Crear pruebas de PromQL para p95, RPS y tasa candidata de errores, incluyendo agregación por instancia, ausencia de duplicados, denominador cero (`No data`) y p95 saturado en `+Inf` en `tests/Feature/DerivedMetricsTest.php`; sin aprobar la clasificación 5xx como política oficial.
- [x] T013 [P] [US1] Crear una prueba de capacidad FPM/Nginx que sincronice cinco solicitudes y valide el gauge in-flight, el máximo observado `>= 5` y el retorno a cero en `tests/Feature/ConcurrencyProbeTest.php`; mantenerla separada del perfil k6 de 60 segundos.
- [ ] T014 [P] [US1] Crear pruebas de indisponibilidad independiente de Prometheus, Grafana y Alertmanager y verificar que no se informan series ausentes como ceros en `tests/Feature/MonitoringServiceFailureTest.php`.
- [ ] T015 [P] [US1] Crear pruebas de estados completos, incompletos, fallidos y cancelados, captura inválida y fallo de upload; verificar que nunca producen éxito aparente ni evidencia falsa en `tests/Feature/MonitoringWorkflowFailureTest.php`.

### Implementación de instrumentación y métricas

- [x] T016 [US1] Implementar el lector cgroup v1/v2 que obtiene memoria actual del contenedor y reporta errores de lectura sin convertirlos en cero en `app/Monitoring/ContainerMemoryCollector.php` (resuelve T010).
- [x] T017 [US1] Implementar el registro de métricas con APCu y las series, unidades y labels permitidos por `specs/011-observabilidad/data-model.md` en `app/Monitoring/MetricsRegistry.php` (implementa el almacenamiento requerido; no sustituye las pruebas pendientes de T011 y T012).
- [x] T018 [US1] Implementar el middleware que mide contador, histograma y solicitudes en curso, actualiza de forma segura el máximo concurrente y excluye `GET /metrics` de su propia instrumentación en `app/Http/Middleware/CollectPrometheusMetrics.php` y registrarlo en `bootstrap/app.php` (depende de T016 y T017).
- [x] T019 [US1] Exponer `GET /metrics` en `routes/web.php` con formato Prometheus, HTTP 200 y estado de lectura de memoria `0` cuando solo falle cgroups; mantenerlo accesible únicamente por la red de monitoreo (depende de T018).
- [x] T020 [US1] Añadir un probe y una ruta de sincronización registrada solo bajo `APP_ENV=testing` en `routes/web.php` y `tests/Feature/MonitoringIntegrationTest.php`; usar contador APCu con timeout y fallar si no llegan los cinco workers concurrentes (depende de T018).
- [ ] T021 [US1] Configurar scrape cada 5 segundos por endpoint Nginx directo, con una sola entrada por instancia y etiquetas `instance` únicas en `docker/observability/prometheus/prometheus.yml` (depende de T003, T004, T016, T017 y T019).
- [x] T022 [US1] Provisionar el datasource Prometheus de Grafana con URL configurable por entorno (Compose local como valor del perfil), sin credenciales de producción, en `docker/observability/grafana/provisioning/datasources/prometheus.yml` (depende de T004 y T021; la retención no es dependencia).
- [x] T023 [US1] Crear la definición versionada del dashboard con paneles para las cuatro métricas requeridas y la concurrencia de prueba en `docker/observability/grafana/dashboards/observabilidad.json` (depende de T017 y T021).
- [x] T024 [US1] Provisionar el dashboard versionado mediante su provider en `docker/observability/grafana/provisioning/dashboards/provider.yml` (depende de T023).
- [ ] T025 [US1] Crear `tests/visual/capture-dashboard.mjs` para capturar solo después de validar carga del dashboard/queries y rechazar PNG vacío, truncado o inválido (depende de T021, T023 y T024).

### Carga y CI/CD de Pull Request

- [ ] T026 [P] [US1] Crear `tests/performance/observability.js` con k6 `constant-vus`, cinco VUs, 60 segundos y URL recibida por variable de entorno; no codificar `/estado` ni una ruta no aprobada.
- [ ] T027 [US1] Crear `tests/performance/concurrency-probe.js` para enviar cinco solicitudes sincronizadas al endpoint exclusivo de prueba y validar en Prometheus el solapamiento real y máximo `>= 5` (depende de T020 y T021).
- [ ] T028 [US1] Configurar en `.github/workflows/ci.yml` el job de monitoreo con proyecto Compose aislado por PR/run/attempt, readiness de aplicación, MongoDB, Prometheus y Grafana (Alertmanager cuando aplique), y condición `if: always()` para ejecutarlo aunque fallen jobs previos; registrar como incompleto/fallido si no puede iniciar, sin bloquear trabajo local por la ruta k6 pendiente (depende de T021 y T022).
- [ ] T029 [US1] Ejecutar en el job de `.github/workflows/ci.yml` los probes disponibles, validar scrapes directos por instancia y registrar estados separados para métricas, carga y captura; si falta la ruta aprobada, marcar solo la carga representativa como pendiente, nunca como aprobada ni como éxito (depende de T025-T028).
- [ ] T030 [US1] Añadir a `.github/workflows/ci.yml` cleanup del proyecto exacto con `if: always()`, `down --volumes --remove-orphans`, registro de su estado y tratamiento explícito de fallos/cancelaciones; no usar `docker system prune` (depende de T028 y T029).
- [ ] T031 [US1] Recopilar logs y diagnósticos en pasos con `if: always()` antes del cleanup de T030 y conservarlos en el workspace aunque fallen servicios o el workflow; cargar los artifacts después del cleanup, también con `if: always()`, y exponer estados de métricas, captura, ejecución y cleanup, además de `artifact-url`, para el job de comentario en `.github/workflows/ci.yml` (depende de T030).
- [ ] T032 [US1] Actualizar con `if: always()` el comentario existente sin duplicados en `.github/workflows/ci.yml`; conservar resumen de tests, cobertura y Quality Gate, declarar estado completo/incompleto/fallido, publicar solo métricas válidas y captura validada, o indicar ausencias y enlazar artifact/run/diagnósticos si falla su upload (depende de T031).
- [ ] T033 [US1] Ejecutar escenarios controlados de fallo de readiness/upload y cancelación del workflow; comprobar cleanup y pasos `if: always()`, estados de artifact/comentario y ausencia de éxito aparente; registrar límites de cancelación forzada en `specs/011-observabilidad/quickstart.md` (verifica `tests/Feature/MonitoringWorkflowFailureTest.php` y `.github/workflows/ci.yml`; depende de T028-T032).
- [ ] T034 [US1] Ejecutar dos PRs controlados simultáneamente con valores de prueba distinguibles y verificar en `.github/workflows/ci.yml` y `specs/011-observabilidad/quickstart.md` que usan proyectos Compose aislados, no mezclan métricas, publican artifacts distintos y cada comentario contiene solo los resultados de su ejecución (verifica SC-003; depende de T028-T032).
- [ ] T035 [US1] **BLOQUEADA solo para la ejecución de carga representativa hasta que el equipo apruebe la ruta**: ejecutar k6 durante 60 segundos sobre la URL aprobada y verificar el resultado del PR mediante `tests/performance/observability.js` y `.github/workflows/ci.yml` (depende de T026 y de la preparación del workflow en T028-T029); no sustituir la ruta pendiente por `/estado`. No bloquea el probe de capacidad del runtime ni la configuración local.

**Punto de control**: los tests de contrato, memoria y capacidad FPM/Nginx pasan. El contador APCu se verificó entre los workers del pool para el probe de cinco solicitudes; T011 continúa pendiente de reinicios, presión/evicciones y múltiples instancias. El aislamiento de PR y el comentario de resultados siguen pendientes en T028-T034.

---

## Fase 4: Historia 2 - Consultar el monitoreo de producción (P1)

**Meta**: desplegar la configuración de monitoreo únicamente en el destino de producción aprobado, sin elegir proveedor ni runtime.

**Prueba independiente**: después de resolver los bloqueos del equipo, comprobar que el target aprobado se scrapea directamente, el panel presenta las métricas por instancia y solo usuarios autorizados pueden consultarlo.

- [ ] T036 [US2] Crear una prueba parametrizada en `tests/Feature/MonitoringIntegrationTest.php` para verificar las cuatro métricas, el scrape directo y la consulta del dashboard por una persona autorizada; la ejecución contra producción queda **BLOQUEADA** hasta que se aprueben target, acceso y topología, sin fijar host ni credenciales.
- [ ] T037 [US2] **BLOQUEADA para los valores específicos del servidor/runtime aprobado**: configurar targets directos y almacenamiento persistente de Prometheus en `docker/observability/prometheus/prometheus.yml`; no fijar retención ni bloquear por ella la configuración genérica/local de targets.
- [ ] T038 [US2] Preparar en `.github/workflows/ci.yml` el job que construye la imagen de aplicación al integrar en `main`; la publicación al registro y el despliegue protegido quedan **BLOQUEADOS** hasta aprobar destino, registro, mecanismo y credenciales restringidas. No seleccionar proveedor ni infraestructura.
- [ ] T039 [US2] **BLOQUEADA por aprobación del endpoint/datasource y acceso a Grafana de producción**: usar el endpoint aprobado como valor de entorno para el datasource versionado y aplicar el control de acceso autorizado en `docker/observability/grafana/provisioning/datasources/prometheus.yml` y `docker/observability/grafana/grafana.ini`; reutilizar el dashboard versionado `docker/observability/grafana/dashboards/observabilidad.json` y su provider `docker/observability/grafana/provisioning/dashboards/provider.yml`, sin bloquear por retención.

---

## Fase 5: Historia 3 - Recibir alertas por degradación (P1)

**Meta**: generar y entregar alertas únicamente con SLO, clasificación de errores y canal aprobados.

**Prueba independiente**: en local, fixtures y un receptor simulado verifican las reglas/entregas sin valores productivos; la aceptación productiva se ejecuta solo con SLO, clasificación de errores y canal aprobados.

- [ ] T040 [P] [US3] Crear pruebas de reglas de alerta para latencia p95 y tasa candidata de errores usando umbrales exclusivamente de fixtures, verificando el manejo de ausencia de datos en `tests/Feature/AlertRulesTest.php`; la clasificación oficial 5xx y los SLO productivos siguen pendientes.
- [ ] T041 [US3] Crear un harness local con fixtures y receptor simulado, y pruebas de entrega/fallos de Prometheus y Alertmanager en `tests/Feature/AlertDeliveryTest.php` y `tests/Fixtures/Monitoring/`; no depender de SLO, canal ni destinatarios productivos (depende de T004 y T040).
- [ ] T042 [US3] **BLOQUEADA por aprobación de valores/períodos SLO y definición oficial de errores, incluida 5xx**: configurar reglas productivas en `docker/observability/prometheus/rules.yml` (depende de T040); no activar umbrales inventados.
- [ ] T043 [US3] **BLOQUEADA por aprobación de canal, destinatarios, credenciales y fallback**: configurar rutas/receivers productivos de Alertmanager en `docker/observability/alertmanager/alertmanager.yml` (depende de T041); no incluir receiver ficticio ni secreto de producción.

---

## Fase 6: Historia 4 - Ejecutar el monitoreo en local (P2)

**Meta**: levantar la aplicación, MongoDB, SonarQube, Prometheus y Grafana localmente mediante Compose, sin alterar el arranque por defecto antes de la implementación.

**Prueba independiente**: seguir la guía local y validar readiness, endpoint de métricas, dashboard y comportamiento ante indisponibilidad de servicios.

- [ ] T044 [P] [US4] Crear pruebas de arranque/readiness del perfil local para Nginx/FPM, MongoDB, SonarQube, Prometheus y Grafana en `tests/Feature/LocalMonitoringProfileTest.php`.
- [ ] T045 [P] [US4] Crear pruebas de aceptación local para consultar las cuatro métricas y el dashboard versionado en `tests/Feature/LocalMetricsDashboardTest.php`; no depender de la autorización de acceso de Grafana en producción.
- [ ] T046 [P] [US4] Crear pruebas de indisponibilidad independiente de Prometheus y Grafana, verificando ausencia de datos en vez de ceros y estado no exitoso/incompleto donde corresponda, en `tests/Feature/LocalMonitoringFailureTest.php`.
- [ ] T047 [US4] Completar los perfiles Compose local/monitoring para iniciar los servicios requeridos, conservar el perfil `quality` y evitar que monitoreo se inicie por defecto en `docker-compose.yml` (resuelve T044-T046).
- [ ] T048 [US4] Actualizar `specs/011-observabilidad/quickstart.md` con prerrequisitos, comandos reales, readiness, validación APCu/FPM/Nginx, scrapes, dashboards, resultados esperados y tratamiento de fallos; no documentar pasos de producción aún bloqueados (depende de T047).

**Punto de control**: la guía local se ejecuta desde un entorno limpio y los fallos de un servicio no se presentan como una ejecución completa.

---

## Fase final: Calidad y cierre

**Propósito**: verificar cobertura, calidad y decisiones operativas pendientes sin cambiar el comportamiento de merge por inferencia.

- [ ] T049 **BLOQUEADA por permisos de administración del proyecto SonarQube**: configurar `Coverage on New Code >= 80%`, la definición de código nuevo para PR respecto de su rama destino y el Quality Gate asociado; documentar el procedimiento autorizado en `specs/011-observabilidad/quickstart.md` y no afirmar que el gate está activo antes de verificarlo.
- [ ] T050 **BLOQUEADA por T049**: ejecutar dos PRs controlados, uno con cobertura de código nuevo menor al 80 % y otro igual o superior, comprobar fallo/aprobación del Quality Gate y registrar por separado cobertura global y nueva en `specs/011-observabilidad/quickstart.md`.
- [ ] T051 **BLOQUEADA por decisión del equipo sobre política de merge/despliegue ante fallos de observabilidad**: ajustar el estado/gating del job de monitoreo en `.github/workflows/ci.yml` solo después de recibir aprobación; hasta entonces no convertir fallos de observabilidad en bloqueo.
- [ ] T052 Ejecutar `docker compose exec app vendor/bin/phpunit --coverage-clover coverage.xml`, `docker compose exec app vendor/bin/pint`, `vendor/bin/phpstan analyse --memory-limit=1G`, `vendor/bin/phpunit` y la validación completa de `specs/011-observabilidad/quickstart.md`; registrar resultados reales y fallos pendientes en `specs/011-observabilidad/quickstart.md` (depende de las tareas de implementación disponibles, incluidas T047-T048; no depende de T049-T051).

---

## Dependencias y orden de ejecución

### Dependencias de fases

- **Preparación (Fase 1)**: T001 y T002 pueden ejecutarse en paralelo; T003 depende de ambas; T004 depende de T003; T005 depende de las imágenes fijadas en T004.
- **Fundamentos (Fase 2)**: T006-T008 dependen de la infraestructura básica de Fase 1. Completarlos antes de implementar historias.
- **US1 (Fase 3)**: depende de Fases 1 y 2. Escribir T009-T015 antes de implementar T016-T025. T026-T027 son perfiles/probes; T028-T032 integran workflow, cleanup, artifact y comentario. T033 prueba fallos/cancelaciones; T034 verifica SC-003. T035 es el único bloqueo de la carga k6 representativa y no bloquea configuración local ni capacidad del runtime.
- **US2 (Fase 4)**: T036 prepara una prueba parametrizada cuya ejecución productiva requiere target/runtime de T037, publicación/despliegue autorizado de T038 y acceso de Grafana de T039. El datasource local T022 y dashboard T023-T024 no esperan aprobación de retención ni de acceso productivo.
- **US3 (Fase 5)**: T040-T041 prueban reglas y entregas con fixtures/receptor simulado, sin decisiones productivas. Solo T042-T043 (reglas y receivers productivos) esperan SLO, clasificación oficial de errores, canal, destinatarios, credenciales y fallback aprobados.
- **US4 (Fase 6)**: puede empezar al completar los servicios base y métricas/dashboard de US1 (T004, T017-T024); no espera T033-T035 ni tareas bloqueadas de US2/US3. T044-T046 son pruebas previas a T047; documentar resultados en T048.
- **Calidad y cierre**: T049 requiere permisos de SonarQube; T050 depende de T049. T051 requiere decisión expresa del equipo. T052 valida lo implementado y genera cobertura local; no depende de T049-T051.

### Dependencias entre historias

- **US1 (P1)**: el núcleo de métricas y aislamiento puede desarrollarse y verificarse sin seleccionar la ruta de negocio. La carga representativa de T035 queda como aceptación externa independiente.
- **US2 (P1)**: requiere contrato, endpoint y dashboard versionado de US1; preparar el test y la construcción de imagen no autoriza publicación ni despliegue.
- **US3 (P1)**: reglas locales con fixtures y receptor simulado no dependen de aprobaciones; activar reglas/receivers en producción sí depende de SLO y decisiones de alertamiento.
- **US4 (P2)**: puede empezar después del núcleo de US1 aunque las tareas de producción/alertas estén bloqueadas. El orden numérico de fases refleja prioridad, no una dependencia serial entre US2, US3 y US4.

```mermaid
flowchart TD
    S[Setup] --> F[Foundational]
    F --> U1[US1 core - PR metrics]
    U1 --> U2[US2 - production, approval-gated]
    U1 --> U3[US3 local tests; production approval-gated]
    U1 --> U4[US4 local monitoring]
    U1 -. route approval only .-> R[T035 representative k6 load]
```

### Oportunidades de paralelismo

- **US1**: T009-T015 usan archivos de prueba distintos; T016/T017 pueden implementarse en paralelo después de sus tests; T021 depende de T016/T017 y T022 espera a T021 aunque usen archivos distintos; T026 puede prepararse sin ruta aprobada.
- **US2**: T036 puede prepararse mientras se identifican destino y registro; tras las aprobaciones, T037 y T039 afectan archivos distintos y pueden avanzarse en paralelo. T038 requiere su aprobación propia de publicación/despliegue.
- **US3**: T040 y T041 usan pruebas/fixtures distintos y no necesitan SLO ni canal reales; T042/T043 pueden configurarse en paralelo solo después de las aprobaciones respectivas.
- **US4**: T044-T046 son pruebas independientes en archivos distintos; T047 integra los perfiles y T048 documenta los resultados.
- **Setup**: T001 y T002 usan archivos diferentes y no dependen entre sí.

## Estrategia de implementación

1. Completar infraestructura local/PR y fundamentos.
2. Desarrollar el núcleo de US1: pruebas primero, métricas, endpoint, dashboard y workflow/artifacts; verificar fallos/cancelaciones, aislamiento entre PRs y concurrencia del runtime.
3. Completar US4 local inmediatamente después del núcleo de US1, aunque US2/US3 sigan bloqueadas.
4. Mantener T035 como aceptación de carga representativa pendiente hasta que el equipo apruebe la ruta; no usar `/estado`.
5. Habilitar producción y alertas solo tras resolver sus aprobaciones; los tests locales de alertas usan fixtures y receptor simulado.
6. Configurar/verificar el Quality Gate remoto cuando haya permisos; ejecutar T052 y la cobertura local sin esperar esa configuración.

## Bloqueos externos registrados

- **Ruta representativa de carga**: bloquea solo T035; `/estado` está excluida como ruta de carga.
- **Producción**: servidor/runtime limita valores finales de targets en T037; registro, mecanismo de publicación/despliegue y credenciales condicionan esas acciones en T038; endpoint/datasource y acceso a Grafana condicionan T039. La aprobación de retención sigue siendo necesaria para activar producción, pero no bloquea la configuración genérica/local. No se inventan proveedor, registro ni topología.
- **Alertas productivas**: SLO/periodos y clasificación oficial de errores bloquean T042; canal, destinatarios, credenciales y fallback bloquean T043. T040-T041 locales no están bloqueadas.
- **Cobertura nueva**: permisos y configuración remota SonarQube bloquean T049-T050; la configuración actual del repositorio no prueba que el 80 % esté activo. T052 puede generar y comprobar cobertura local.
- **Merge/deploy ante fallos de observabilidad**: política pendiente bloquea cualquier cambio de gating en T051, no la validación de calidad de T052.

## Notas

- Todas las tareas están pendientes; este documento no implementa código ni instala dependencias.
- Las imágenes Prometheus, Grafana, Alertmanager y k6 deben conservar los tags aprobados en PLAN y validarse antes de integrarlas.
- `pm=static`, `pm.max_children=6` es la configuración propuesta para demostrar cinco solicitudes concurrentes más capacidad para un scrape en local/PR; no se aplica a producción.
- Una falla de APCu que fragmente, pierda o duplique métricas invalida la aceptación del agregado; Redis es una alternativa a evaluar, no una dependencia aprobada.
- No crear valores SLO, destinos, secretos, rutas de carga, receivers, retenciones ni políticas de bloqueo para resolver tareas bloqueadas.
- Una cancelación forzada puede impedir que GitHub Actions complete cleanup/upload; los estados deben quedar como fallidos/ausentes y el runner hosted efímero se elimina al terminar. No declarar éxito si no se obtuvo evidencia.
