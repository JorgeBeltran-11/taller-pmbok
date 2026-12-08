# Implementation Plan: Observabilidad en CI/CD

**Branch**: `011-observabilidad` | **Date**: 2026-12-07 | **Spec**: [spec.md](spec.md)

**Input**: [Especificación](spec.md) y [checklist de requisitos](checklists/requirements.md)

## Summary

Propuesta para instrumentar Laravel, recopilar métricas con Prometheus, versionar dashboards de Grafana y ejecutar una prueba efímera aislada por Pull Request. El perfil acordado es de 60 segundos y cinco solicitudes concurrentes; cinco VUs de k6 son el mecanismo de generación, no prueba suficiente de concurrencia real. La ruta de carga sigue pendiente porque `/estado` es una comprobación de salud que consulta MongoDB, no una ruta representativa aprobada. El comentario existente publicará solo métricas válidas y evidencia de dashboard validada; los fallos se identificarán como incompletos y enlazarán diagnósticos. La activación en producción queda condicionada a las aprobaciones operativas listadas abajo.

## Technical Context

**Language/Version**: PHP 8.3, Laravel 13.17 (`composer.json`)

**Primary Dependencies**: Se propone `promphp/prometheus_client_php` con APCu; Prometheus, Grafana, Alertmanager y k6 con versiones de imagen fijadas en este plan; Playwright solo para capturar el panel en CI. Ninguna de estas dependencias se instala durante esta fase.

**Storage**: MongoDB permanece sin cambios para datos de negocio. Prometheus TSDB usa un volumen aislado por ejecución en PR; producción necesitará almacenamiento persistente ligado al runtime aprobado. Los workers del mismo pool PHP-FPM pueden usar el segmento APCu configurado para esa instancia, sujeto a prueba de lectura/escritura cruzada; APCu no comparte memoria entre contenedores. Retención pendiente de aprobación.

**Testing**: PHPUnit para APCu, endpoint, métricas derivadas y lectura cgroup v1/v2; pruebas de integración de scrape por instancia, reinicios y fallos de Prometheus/Grafana/Alertmanager; k6 para carga. El comando de cobertura local y los límites de verificación del 80 % se detallan abajo. La configuración actual no demuestra que SonarQube aplique el 80 % al código nuevo.

**Target Platform**: Contenedores Linux; desarrollo local y entornos temporales de PR mediante Docker Compose con PHP-FPM 8.3 detrás de Nginx. El servidor y runtime de producción siguen pendientes de identificación y aprobación; la propuesta local/PR no los determina.

**Project Type**: Aplicación web monolítica MVC Laravel.

**Performance Goals**: Se conserva el perfil aprobado de 60 segundos y cinco solicitudes concurrentes. k6 ejecuta cinco VUs durante 60 segundos; una prueba de capacidad separada demuestra el solapamiento de cinco solicitudes en el servidor. No se afirma que cinco solicitudes permanezcan simultáneas durante los 60 segundos completos. No se fijan objetivos de latencia, errores o disponibilidad; deben provenir de los SLO aprobados.

**Constraints**: Mantener el pipeline existente y su Quality Gate; no exponer públicamente `/metrics`; no registrar valores de alta cardinalidad ni datos personales; no incluir credenciales en PR. La memoria debe representar el uso actual del contenedor, no el proceso PHP. No fijar umbrales, períodos de alerta, destino, canal ni retención no aprobados.

**Scale/Scope**: Un contenedor de aplicación PHP-FPM por instancia, métricas HTTP y de memoria por contenedor, servicios de observabilidad local/PR y monitoreo de producción. La recolección correcta entre workers debe demostrarse antes de usarla; no incluye cambios de negocio ni de esquema MongoDB.

## Constitution Check

*Puerta revisada antes de investigación y después del diseño.*

| Principio | Estado | Nota |
|---|---|---|
| I. PMBOK 7.ª edición | N/A | La funcionalidad no implementa gestión de fases de proyectos. |
| II. Aislamiento y mínimo privilegio | Cumple con condición | `/metrics` queda disponible solo para la red de monitoreo. La política final de acceso a Grafana y la red de producción depende del host aprobado. |
| III. Trazabilidad | N/A | No se modifican datos ni líneas base de negocio. |
| IV. Test-first | Cumple con verificación pendiente | Las tareas deberán anteponer pruebas. La constitución requiere ≥80 % de cobertura en lógica de negocio y Policies; además, esta funcionalidad debe verificar el requisito solicitado de ≥80 % en código nuevo. La configuración local solo genera cobertura global y el umbral remoto de SonarQube no se puede comprobar en el repositorio. |
| V. Calidad continua | Cumple con decisión pendiente | Se conserva el pipeline existente y el comentario del PR. El equipo debe aprobar si la verificación de observabilidad será un check obligatorio de merge/despliegue. |
| VI. Usabilidad y accesibilidad | Cumple | Títulos, leyendas y unidades de paneles en español; no comunicar estado solo con color. |
| VII. MVC simple en Laravel | Cumple | Middleware/servicio de métricas acotados, sin cambios de arquitectura de negocio. La dependencia PHP se justifica para formato y agregación Prometheus. |
| VIII. Specs pequeñas | Cumple | Se limita a observabilidad e integración con CI/CD existente. |

**Revisión posterior al diseño**: se mantienen los principios. Las dependencias nuevas propuestas se limitan a instrumentación, runtime local/PR y verificación visual exigidas por los requisitos; no se añade una base de datos ni una capa de negocio. La propuesta PHP-FPM/Nginx y la agregación APCu quedan sujetas a pruebas multiproceso. No se autoriza la activación en producción hasta resolver las condiciones externas.

## Decisiones técnicas propuestas

1. Instrumentar solicitudes con `promphp/prometheus_client_php` y APCu como primera opción técnica, no como garantía de agregación global. Para el entorno local/PR, la imagen de PHP 8.3 deberá usar la variante FPM, instalar APCu (PECL), habilitarlo con `docker-php-ext-enable apcu` y configurar `apc.enabled=1` y `apc.shm_size` en el SAPI FPM. La configuración CLI usada por PHPUnit debe habilitar APCu por separado (`apc.enable_cli=1`) solo para las pruebas que lo necesiten. CI deberá habilitar la extensión en los jobs pertinentes. El pool de workers de un mismo FPM puede usar el segmento compartido de APCu configurado para esa instancia; se debe probar lectura cruzada entre workers. APCu no comparte memoria entre contenedores. Si la prueba de escrituras, scrape, reinicios y evicciones no conserva conteos correctos, las métricas se marcan incompletas y no se aceptan como agregadas; se reevaluará una alternativa antes de implementar. Redis es una alternativa técnica, pero añade servicio/dependencia y no se elige aquí.
2. Scraping por target: un contenedor de aplicación por instancia, con un endpoint HTTP directo en Nginx que reenvía a ese contenedor PHP-FPM. Cada target directo tiene etiqueta `instance` propia; no usar un balanceador que rote entre APCu locales. Prometheus consulta cada target una sola vez; las consultas agregan los contadores e histogramas de las series por instancia, y conservan la memoria desglosada por instancia. En PR habrá una instancia Compose aislada; pruebas de integración pueden levantar varias para verificar aislamiento y agregación. En producción, el descubrimiento de targets depende del runtime pendiente. Probar cada target, reinicios y pérdida de incrementos ocurrida entre scrape y reinicio.
3. Leer memoria actual en bytes desde cgroups v2 (`memory.current`) o v1 (`memory.usage_in_bytes`), determinando la ruta del cgroup del proceso y sin montar el socket Docker ni conceder privilegios de host. Si solo falla memoria, el endpoint sigue exponiendo contador e histograma, omite cualquier gauge de memoria obsoleto y publica `app_container_memory_collection_success=0`; registra el fallo explícitamente. Una lectura correcta publica el gauge y estado `1`. No convertir errores en cero.
4. El contrato usa buckets de histograma en segundos `[0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1, 2.5, 5, 10, 30, 60]` y scrape cada `5s`. Son límites técnicos de resolución, no SLO ni umbrales de alerta; la justificación, consultas PromQL y límites de p95 se describen en `contracts/metrics.md`. La clasificación oficial de errores, incluida la propuesta de 5xx, sigue pendiente.
5. Runtime local/PR: sustituir, durante la implementación autorizada, el servidor integrado `php artisan serve` por PHP-FPM 8.3 detrás de Nginx. `php artisan serve` es single-threaded por defecto y no demuestra el requisito de concurrencia. Docker deberá instalar APCu para FPM, habilitar `apc.enabled=1`, dimensionar `apc.shm_size` y configurar el pool reproducible con `pm=static` y `pm.max_children=6` (cinco solicitudes de prueba más capacidad para un scrape concurrente). FPM escucha en el puerto interno `9000`, sin publicarlo al host; Nginx usa FastCGI (`fastcgi_pass`) hacia el servicio FPM y reenvía HTTP y `/metrics` al contenedor de aplicación correspondiente. Compose local/PR tendrá un contenedor de aplicación por instancia. Esta propuesta no determina el runtime de producción.
6. La prueba de concurrencia es separada del perfil k6 de 60 segundos. Un probe exclusivo de test, no expuesto en producción ni tratado como ruta representativa, sincronizará cinco clientes con un contador/barrier de prueba y mantendrá las solicitudes activas hasta que las cinco hayan llegado. La instrumentación incrementará `http_server_requests_in_flight` al entrar y lo decrementará al salir, actualizará de forma segura `http_server_concurrent_requests_max` y permitirá comprobar ambos valores en el scrape. Aceptar la capacidad del runtime solo si se observan cinco solicitudes en curso a la vez, máximo ≥5 y retorno del gauge a 0; timeout, serialización o agregación APCu incorrecta hacen fallar la validación. El perfil k6 de cinco VUs durante 60 segundos no afirma concurrencia sostenida por toda la ventana. La ruta representativa para esa carga sigue pendiente; `/estado` solo verifica salud/MongoDB y no se usará como ruta de carga.
7. El flujo PR genera un nombre de proyecto Compose único por PR/run/attempt, espera readiness de aplicación, MongoDB, Prometheus, Grafana y Alertmanager cuando aplique, ejecuta carga, espera y valida el scrape, consulta Prometheus, provisiona/captura el dashboard y guarda resultados/diagnósticos. Cleanup del proyecto exacto con `if: always()` y `down --volumes --remove-orphans`; no se usa `system prune`. El estado final se actualiza después del cleanup para registrar también su resultado. La ejecución/limpieza fallida produce estado incompleto/fallido, nunca éxito por omisión.
8. Después del cleanup, el job de monitoreo carga un artifact con resultado estructurado y estados separados de métricas, captura, ejecución y cleanup; el upload emite `artifact-url`. El job expone los estados y URL como outputs para que el job de comentario, también con `always()`, los consuma mediante `needs`. Capturas se incluyen únicamente tras validar dashboard y PNG. Si la captura falla, se publica diagnóstico (logs, salida de k6/Prometheus y estado) si está disponible; no una imagen inválida. Si el artifact falla, el comentario enlaza el run y declara la evidencia ausente.
9. Datasource y dashboard de Grafana se versionan/provisionan desde archivos; Prometheus scrapea y evalúa reglas; Alertmanager agrupa/enruta y Grafana visualiza. Health checks son señales puntuales, no promesa de disponibilidad continua. Reglas y receivers productivos permanecen vacíos/no activables hasta tener SLO, canal, destinatarios y fallback aprobados.
10. Fijar imágenes: `prom/prometheus:v3.16.0`, `grafana/grafana:13.3.2`, `prom/alertmanager:v0.35.1`, `grafana/k6:2.4.0`. Los tags de registry se verificaron como existentes y se contrastaron con releases oficiales. La compatibilidad prevista es por interfaces Prometheus text/PromQL y Alertmanager API; queda por ejecutar el smoke test de Compose cuando se implemente. No usar `latest`.
11. Añadir observabilidad bajo un perfil Compose independiente, conservando `quality` y el arranque actual por defecto. Los servicios internos no requieren publicar puertos al host en CI; los puertos locales documentados deben evitar conflictos con servicios ya existentes.
12. Ejecutar el monitoreo después de los jobs de análisis, tests y Quality Gate, incluso si alguno falla; comentario `always()`. Los fallos de observabilidad no se vuelven un gate de merge/despliegue sin aprobación. Cleanup debe ejecutarse con `if: always()`; si el runner se cancela antes de limpiar, la instancia hosted actual es efímera, pero un runner persistente requeriría una política adicional aprobada.
13. Ejecutar cobertura local con `docker compose exec app vendor/bin/phpunit --coverage-clover coverage.xml`. Generar Clover no aplica por sí mismo un umbral. Para PR, SonarQube debe evaluar `Coverage on New Code >= 80%`; el código nuevo se determina con el análisis del PR frente a su rama destino, usando el diff SCM que Sonar clasifica como código nuevo. El checkout con historial completo y el reporte Clover descargado al workspace antes del análisis son necesarios para una evaluación reproducible. La cobertura global y la cobertura nueva deben mostrarse por separado. Aceptación: un PR de prueba con cobertura nueva inferior a 80 % debe fallar el Quality Gate y otro con cobertura nueva igual o superior debe pasarlo. La condición, definición de código nuevo y asociación del Quality Gate son configuración remota; deben verificarse y autorizarse con acceso de administración del proyecto. El repositorio actual no demuestra que esa condición esté activa. Cuando PHPUnit ejecute pruebas APCu en CLI, Docker/CI habilitarán `apc.enable_cli=1` solo en ese SAPI de pruebas.

## Aprobaciones y condiciones externas

**Cinco acuerdos aprobados en Clarify, conservados sin cambios**:

1. Se usará un servidor de producción aprobado, aún no identificado; no se elige proveedor.
2. El despliegue usa un entorno protegido de GitHub Actions y credenciales restringidas.
3. El perfil de carga es 60 segundos con 5 solicitudes concurrentes.
4. Los umbrales y períodos de alertas provienen de SLO oficiales aprobados; no se inventan cifras.
5. La memoria representa el uso actual del contenedor de la aplicación.

**Pendiente de aprobación del equipo o de información operativa**:

- Identificar servidor/runtime de producción, registro de imágenes y mecanismo de despliegue; verificar lectura de memoria cgroup y acceso privado a `/metrics`.
- Proporcionar valores y períodos oficiales de SLO.
- Aprobar la definición de tasa de errores (propuesta técnica: respuestas 5xx sobre todas las respuestas).
- Aprobar una ruta representativa para k6. La ruta actual `/estado` es health/readiness que ejecuta ping a MongoDB, no una ruta de negocio representativa.
- Validar que el runtime propuesto PHP-FPM/Nginx en local/PR procesa cinco solicitudes simultáneas y que APCu agrega correctamente entre workers, con las pruebas descritas; si falla, reevaluar una alternativa antes de aceptar resultados.
- Definir canal, destinatarios, credenciales y mecanismo alternativo de alertas.
- Aprobar retención para métricas de PR y producción; la expiración de artifacts sigue el límite configurado en GitHub.
- Decidir si una caída de Prometheus, Grafana o Alertmanager bloquea merges/despliegues. No se asume ninguna política.
- Definir autenticación/autorización para paneles de producción.
- Configurar/verificar en SonarQube remoto `Coverage on New Code >= 80%`, la definición de código nuevo y la asociación del Quality Gate; la configuración local solo permite constatar cobertura global y la existencia del reporte.

**Condición para activar producción**: no activar el despliegue de observabilidad ni alertas productivas hasta tener aprobados destino/runtime, registro y mecanismo de despliegue, credenciales, SLO, clasificación de errores, enrutamiento/fallback, retención, acceso a Grafana y política de fallos/gates. La disponibilidad que pueda prometerse dependerá del runtime, redundancia, almacenamiento y SLO que apruebe el equipo. Un health check no demuestra disponibilidad continua. El diseño de CI/local puede verificarse antes, sin usar datos de producción.

## Manejo de indisponibilidad

| Servicio | Comportamiento propuesto | Límite conocido |
|---|---|---|
| Prometheus | Readiness y reinicio configurables; los datos dejan de actualizarse durante la caída y los paneles deben mostrar ausencia de datos, no cero. | No detecta su propia caída desde dentro. Monitor externo y recuperación de históricos dependen del entorno/retención aprobados. |
| Grafana | Readiness y reinicio; Prometheus puede seguir recopilando y Alertmanager evaluando/entregando si ambos siguen disponibles. | No hay panel ni captura consultable mientras Grafana falla; CI debe marcar evidencia ausente. |
| Alertmanager | Readiness y reinicio; Prometheus puede seguir scrapeando/evaluando. | No se garantiza entrega ni existe fallback aprobado. El estado de envío no equivale a recepción por destinatarios. |
| Lectura cgroup | El scrape conserva métricas HTTP; omite el gauge inválido y publica estado de lectura `0` más registro de diagnóstico. | Un fallo completo del almacenamiento/exporter sí puede invalidar el scrape; se trata como scrape fallido. |
| Observabilidad en PR | Estados separados para validez de métricas, captura y cleanup. Evidencia inválida nunca se publica como correcta; fallo deja diagnóstico/run URL si existe. | Merge/despliegue ante fallos depende de política pendiente. Cancelación forzada puede impedir cleanup; runners hosted efímeros se destruyen al concluir el job. |

## Project Structure

### Documentación de esta feature

```text
specs/011-observabilidad/
├── spec.md
├── checklists/requirements.md
├── plan.md
├── research.md
├── data-model.md
├── quickstart.md
└── contracts/
    └── metrics.md
```

`tasks.md` se generará únicamente en la fase TASKS, después de la aprobación de este plan.

### Código fuente previsto (no implementado en esta fase)

```text
app/
├── Http/Middleware/CollectPrometheusMetrics.php
└── Monitoring/
    ├── MetricsRegistry.php
    └── ContainerMemoryCollector.php
bootstrap/app.php
routes/web.php
config/observability.php
tests/
├── Feature/PrometheusMetricsTest.php
├── Feature/MonitoringIntegrationTest.php
└── Unit/Monitoring/
docker-compose.yml
docker/observability/
├── prometheus/
├── grafana/provisioning/
└── alertmanager/
docker/nginx/
└── default.conf
docker/php/
└── conf.d/apcu.ini
tests/performance/observability.js
tests/performance/concurrency-probe.js
tests/visual/capture-dashboard.mjs
.github/workflows/ci.yml
```

**Decisión de estructura**: se conserva Laravel en la raíz y se ubican instrumentación en `app/Monitoring`, configuración de servicios en `docker/observability` y la carga/verificación visual en `tests/`. MongoDB no recibe colecciones de métricas.

## Complejidad

No hay violaciones constitucionales. Prometheus, Grafana y el cliente de métricas responden a requisitos explícitos. PHP-FPM 8.3/Nginx es la propuesta seleccionada para local/PR, pero su capacidad concurrente y la agregación APCu deben pasar las pruebas descritas; producción permanece pendiente. APCu evita inicialmente añadir Redis, pero no se considera suficiente hasta demostrar el comportamiento con procesos/targets reales. Alertmanager se limita a separar evaluación/enrutamiento y su receiver no se decide aquí. Playwright se restringe a capturar evidencia validada en CI. La ruta de carga, el resultado del Quality Gate de código nuevo y la compatibilidad integrada de los servicios siguen pendientes de verificación.
