# Guía rápida de validación: Observabilidad

Esta guía cubre la base local PHP-FPM/Nginx, el endpoint `/metrics` y el perfil `monitoring` con Prometheus y Grafana. Alertmanager, k6 y el workflow de Pull Request todavía no están integrados. La configuración local no activa producción ni define SLO.

## Prerrequisitos y versiones previstas

- Docker Compose, Git y acceso al repositorio.
- En CI: permiso del workflow existente para comentar en PR y cargar artifacts.
- En local: configuración `.env` del proyecto; no usar credenciales de producción.
- La aplicación local usa PHP-FPM 8.3 detrás de Nginx. Esta configuración no determina el runtime de producción.
- Imágenes fijadas: Prometheus `prom/prometheus:v3.16.0`, Grafana `grafana/grafana:13.3.2`, Alertmanager `prom/alertmanager:v0.35.1` y k6 `grafana/k6:2.4.0`. No usar `latest`.

## Levantar el entorno local previsto

Desde PowerShell, en la raíz del repositorio:

```powershell
docker compose --project-name obs-local --profile monitoring up -d --build --wait --wait-timeout 900
```

El perfil `monitoring` inicia Prometheus y Grafana; el perfil `quality` conserva SonarQube y puede añadirse con `--profile quality`. Ninguno se inicia por defecto. Alertmanager y k6 aún no están añadidos. El comando construye la aplicación y puede descargar las imágenes fijadas:

- Compose mantiene `vendor/` en el volumen nombrado `app-vendor`, separado del bind mount del repositorio para evitar el costoso recorrido de Composer sobre el filesystem compartido de Windows. `docker compose down --volumes` elimina ese volumen y las dependencias se reinstalan en el siguiente inicio.
- Aplicación Laravel servida por Nginx hacia PHP-FPM y MongoDB disponibles; SonarQube en `http://localhost:9000`. FPM escucha únicamente en la red Compose, no en un puerto público del host.
- Prometheus y Grafana se comunican mediante la red default de Compose. Sus puertos locales son `9090` y `3000`; no publicar puertos internos en CI.
- Grafana provisiona el datasource Prometheus y el dashboard versionado.
- Los puertos locales de monitoreo no deben confundirse con los existentes; cada ejecución de PR usa una red/nombre de proyecto distintos.

La configuración Compose, el JSON del dashboard y el archivo de Prometheus se validaron estáticamente. En el primer arranque, Composer tardó más que el `start_period` de cinco minutos mientras recorría `vendor/` en el bind mount Windows/9p. El volumen `app-vendor` evita ese recorrido compartido y el arranque integrado posterior pasó readiness.

## Readiness y endpoint de métricas

En local, el endpoint propuesto para readiness existente es `/estado`: devuelve 200 cuando la aplicación y MongoDB están operativos, 503 si la comprobación falla. Solo sirve como readiness, no como ruta representativa de carga.

```powershell
curl.exe -i -H "Accept: application/json" http://localhost:8000/estado
curl.exe -i http://localhost:8000/metrics
```

El endpoint `/metrics` está implementado para devolver texto Prometheus. Si la lectura cgroup falla, las métricas HTTP deben seguir disponibles, el estado de lectura de memoria debe ser `0`, el gauge de memoria debe omitirse y el fallo debe quedar registrado. Confirmar esos resultados consultando el target y las series en Prometheus; aún no se han validado en runtime.

Cuando el perfil esté iniciado, comprobar readiness y scrape:

```powershell
curl.exe -i http://localhost:9090/-/ready
curl.exe -i http://localhost:3000/api/health
curl.exe -G "http://localhost:9090/api/v1/query" --data-urlencode 'query=up{job="laravel"}'
```

En Grafana, abrir `http://localhost:3000` y seleccionar el dashboard **Observabilidad de Laravel**. El panel de errores representa respuestas 5xx como clasificación candidata, no como SLI aprobado. Sin tráfico suficiente, las consultas de tasa pueden no tener datos.

### Resultados integrados locales (2026-12-08)

- `docker compose --profile monitoring up -d --wait --wait-timeout 900`: pasó; `app` saludable mediante `/fpm-ping`, MongoDB saludable, Nginx, Prometheus y Grafana en ejecución. FPM escucha en `9000/tcp` sin publicación al host; Nginx publica `8000`.
- `/estado`: HTTP 200. `/metrics`: HTTP 200, `text/plain; version=0.0.4; charset=utf-8`; se verificaron las siete métricas del contrato. En esa muestra, `app_container_memory_collection_success=1` y `app_container_memory_bytes=330121216`.
- `http://localhost:9090/-/ready`: HTTP 200. `up{job="laravel"}` devolvió una instancia (`nginx:80`) con valor `1`.
- `http://localhost:3000/api/health`: HTTP 200, base de datos `ok`, Grafana `13.3.2`. El datasource `Prometheus` quedó provisionado con `http://prometheus:9090` y el dashboard `laravel-observability` aparece provisionado con cuatro paneles.
- Las consultas PromQL del dashboard devolvieron datos después de solicitudes smoke a `/estado`: p95 `0.0482 s`, solicitudes `0.0909 req/s`, tasa candidata 5xx `0`, memoria `330579968 bytes`. Son valores de esa ejecución, no SLO ni mediciones de carga representativa.
- Probe FastCGI temporal: APCu habilitado en FPM; 20 incrementos secuenciales fueron compartidos por seis workers distintos y el contador final fue 20. El archivo temporal se eliminó. No cubre reinicios, presión/evicciones ni aislamiento entre instancias.
- Grafana registró errores no fatales al buscar directorios opcionales de provisioning `plugins` y `alerting`; el datasource y el dashboard sí se cargaron. También se observó una actualización automática de un plugin incluido por Grafana.

Scrape cada 5s. Validar `up == 1` por target, muestras suficientes para consultas de tasa y scraping directo de cada instancia, sin un balanceador intermedio. El contenedor PHP-FPM habilita APCu en su SAPI; para el probe reproducible, configurar `pm=static` y `pm.max_children=6` (cinco solicitudes más capacidad para un scrape). Dimensionar `apc.shm_size` con las pruebas de carga/evicción, no con un valor no verificado. El job `tests` de GitHub Actions habilita APCu para PHP CLI (`apc.enable_cli=1`); el job estático no habilita esa opción.

Probar APCu mediante escrituras paralelas desde workers FPM distintos y leer el agregado en `/metrics`; comparar el valor esperado sin pérdida ni duplicación. Repetir con reinicio de worker/contenedor, presión de memoria/evicción y dos instancias con scrapes por target. APCu es local a la instancia, no compartido entre contenedores. Si las pruebas muestran fragmentación, pérdida o imposibilidad de detectar datos incompletos, marcar métricas incompletas y reevaluar una alternativa; Redis no se agrega ni elige automáticamente.

### Pruebas de integración FPM/APCu (opt-in)

`MonitoringIntegrationTest`, `PrometheusApcuIntegrationTest` y `ConcurrencyProbeTest` se omiten en la ejecución PHPUnit predeterminada: `FpmConcurrencyProbeTestCase` las marca como skipped salvo que `OBSERVABILITY_FPM_INTEGRATION=1`. PHPUnit ejecutado solo por CLI no puede demostrar el uso compartido del segmento APCu entre procesos FPM ni la concurrencia HTTP real; habilitar APCu en CLI no sustituye esa validación.

Para ejecutarlas se requiere un entorno Docker activo con PHP-FPM y APCu habilitado en el SAPI FPM, pool `pm=static` con seis workers, Prometheus scrapeando la aplicación, una URL Nginx interna que llegue a la aplicación con `APP_ENV=testing` y acceso de red desde `app` a Prometheus. La ruta de barrera solo se registra en `APP_ENV=testing`. Configurar `OBSERVABILITY_FPM_BASE_URL` con la URL interna de Nginx; `OBSERVABILITY_PROMETHEUS_URL` es opcional y por defecto usa `http://prometheus:9090`.

La ejecución de cierre se realizó con el siguiente comando:

```powershell
docker compose exec -T -u www-data -e OBSERVABILITY_FPM_INTEGRATION=1 -e OBSERVABILITY_FPM_BASE_URL=http://nginx:8081 app php -d apc.enable_cli=1 vendor/bin/phpunit --do-not-cache-result tests/Feature/MonitoringIntegrationTest.php tests/Feature/PrometheusApcuIntegrationTest.php tests/Feature/ConcurrencyProbeTest.php
```

Resultado: 3 pruebas y 21 aserciones pasaron. Para esa ejecución se creó temporalmente un listener interno de Nginx que entregaba `APP_ENV=testing` por FastCGI; no se publicó al host y se retiró al terminar. Ese listener no forma parte de Compose ni del repositorio, por lo que el comando requiere preparar previamente una URL interna equivalente. La ejecución PHPUnit predeterminada reportó 3 pruebas omitidas por falta del opt-in.

### Estado de T011 y evidencias APCu

T011 sigue pendiente y `apc.shm_size` no se considera dimensionado mediante pruebas de presión. `evidence/apcu-probe-20261208T185057380Z/results.json` registra un primer intento fallido de aislamiento y `temp_file_removed=false` (el contenedor del probe sí fue eliminado; el registro no identifica la ruta temporal). `evidence/apcu-probe-20261208T185144147Z/results.json` registra una prueba de workers satisfactoria, pero la presión quedó `inconclusive-no-eviction-before-cap`. No se verificaron reinicios, evicciones ni aislamiento entre instancias.

## Ruta y carga de PR

La ruta de carga no está seleccionada. La única ruta actual `/estado` ejecuta un ping a MongoDB, por lo que no se presume representativa. No ejecutar el test oficial hasta que el equipo apruebe una ruta.

El perfil acordado será k6 `constant-vus`, `vus: 5`, `duration: '60s'`, sin `sleep` entre iteraciones y una solicitud por iteración. Cinco VUs son cinco clientes activos, no prueba de cinco solicitudes simultáneas procesadas por Laravel ni de concurrencia sostenida durante los 60 segundos completos.

Ejecutar por separado el probe de capacidad del runtime con cinco solicitudes de prueba sincronizadas mediante un contador/barrier APCu con timeout y retenidas hasta que todas lleguen. La instrumentación server-side expone `http_server_requests_in_flight` y `http_server_concurrent_requests_max`; exigir por instancia que se observe in-flight `>= 5`, máximo `>= 5` y que al terminar in-flight vuelva a `0`. Timeout, serialización o agregación APCu incorrecta hacen fallar esta validación. El probe no sustituye ni selecciona la ruta representativa de k6.

Una vez aprobada la ruta, k6 recibirá su URL mediante configuración de entorno del test (no codificar URL de producción). El resumen de k6 y el resultado de consultas Prometheus se guardan por ejecución. Un target sin scrape válido o un p95 saturado en `+Inf` impide clasificar las métricas como completas.

## Estados, captura y artifacts

Separar como mínimo:

- `metrics_status`: completas, parciales/incompletas o ausentes.
- `capture_status`: PNG válido o evidencia de panel ausente.
- `overall_status`: éxito solo cuando los requisitos de ejecución y evidencia pasaron; cualquier fallo o cancelación debe declararse.
- `cleanup_status`: éxito o fallo explícito.

Playwright solo captura cuando dashboard y queries cargaron correctamente; validar PNG antes de adjuntarlo. No publicar capturas en blanco, truncadas o inválidas como correctas. Si las métricas son válidas pero falla la captura, conservar el estado de métricas, indicar que no hay evidencia del panel y enlazar diagnóstico/run. Si una métrica falta, no reemplazarla por cero; distinguirlo de ausencia total de resultados.

El job de monitoreo guardará resultados/diagnósticos en un artifact y expondrá por outputs los estados y `artifact-url`. El job `comentario` recibirá esos outputs mediante `needs`; si no hay artifact/URL, debe decirlo y enlazar el run. Artifacts sujetos a los permisos y retención configurados en GitHub; no se fija plazo aquí.

## Flujo Compose efímero por PR

1. Construir un nombre seguro y único, por ejemplo `obs-pr-<pr>-<run_id>-<run_attempt>`; pasar el mismo nombre a `docker compose --project-name`. Cada ejecución obtiene red, contenedores y volúmenes propios; no se montan credenciales ni datos de producción.
2. Ejecutar `up -d --build` y esperar con timeout acotado a `/estado` (Accept JSON), `/-/ready` de Prometheus, `/api/health` de Grafana y `/-/ready` de Alertmanager cuando aplique. Un health check es readiness puntual, no prueba de disponibilidad continua.
3. Ejecutar k6 solo con ruta aprobada; esperar el scrape final y validar target `up`, muestras y consultas PromQL.
4. Guardar métricas, salida de k6 y logs de diagnóstico; capturar/validar panel si Grafana y sus consultas funcionan.
5. Cleanup en paso `if: always()` con `docker compose --project-name <nombre-exacto> down --volumes --remove-orphans`. Actualizar el estado final incluyendo el resultado de cleanup. No usar `docker system prune` ni limpieza global.
6. Cargar el artifact de resultados/diagnósticos en un paso `if: always()` después del cleanup; exponer estados y `artifact-url` como outputs del job y transferirlos mediante `needs` al job de comentario.

Si creación, readiness, scrape, consulta, captura, upload o cleanup falla, registrar el estado y no generar resultado exitoso por default. En cancelación, `if: always()` intenta cleanup; si el runner hosted es terminado antes, sus recursos son efímeros y desaparecen al destruirse el runner. Un runner persistente necesitaría una política de cleanup adicional y no está configurado/aprobado.

## Pruebas y cobertura

Ejecutar pruebas con cobertura desde la raíz; APCu debe habilitarse explícitamente en PHP CLI:

```powershell
docker compose exec app php -d apc.enable_cli=1 vendor/bin/phpunit --coverage-clover=coverage.xml
```

En CI, el workflow actual genera `coverage.xml` con PCOV y comenta un porcentaje **global**. SonarQube recibe ese reporte, pero `sonar-project.properties` no define umbral de cobertura y el repositorio no permite verificar la configuración remota del Quality Gate. Para PR, configurar explícitamente `Coverage on New Code >= 80%`; Sonar determina el código nuevo respecto de la rama destino mediante el análisis del diff SCM. CI conserva el historial (`fetch-depth: 0`) y descarga el reporte Clover al workspace del análisis. La cobertura global y la cobertura nueva se reportan por separado. Aceptación: un PR de prueba con cobertura nueva <80 % falla el gate; uno con cobertura nueva >=80 % lo pasa. Verificar/autorizar en la configuración remota la definición de código nuevo, condición y asociación del Quality Gate. No se afirma que el umbral esté activo actualmente.

Línea base ejecutada localmente en Docker antes de añadir las pruebas de integración FPM (PHP 8.3.37, PCOV 1.0.12):

- `docker compose exec -T app php -d apc.enable_cli=1 vendor/bin/phpunit --coverage-clover=coverage.xml`: pasó, 29 pruebas y 86 aserciones; Clover reportó 251/290 sentencias (86.6 %) en los archivos incluidos y 214/249 (85.9 %) en middleware, controlador y clases `app/Monitoring/`.
- `docker compose exec -T app php -d apc.enable_cli=1 vendor/bin/phpunit`: pasó, 29 pruebas y 86 aserciones.
- `docker compose exec -T app vendor/bin/pint --test`: pasó, 39 archivos.
- `docker compose exec -T app vendor/bin/phpstan analyse --memory-limit=1G`: pasó, sin errores.
- `docker compose --profile monitoring run --rm --no-deps --entrypoint promtool prometheus check config /etc/prometheus/prometheus.yml`: pasó.

La cobertura Clover local no prueba el umbral remoto de cobertura en código nuevo. En la validación de cierre, `docker compose exec -T -u www-data app php -d apc.enable_cli=1 vendor/bin/phpunit --do-not-cache-result` pasó con 34 pruebas y 91 aserciones; omitió las tres pruebas de integración anteriores porque no se definió `OBSERVABILITY_FPM_INTEGRATION=1`. Las tres se ejecutaron aparte con el comando y las condiciones documentados arriba y pasaron con 21 aserciones.

Siguen pendientes las pruebas de APCu con reinicios, presión/evicciones y varias instancias; consultas PromQL derivadas; fallos aislados de Prometheus, Grafana y Alertmanager; integración de CI/workflows; captura y carga representativa con k6. Las pruebas cgroup v1/v2, fallos de lectura y capacidad de cinco solicitudes FPM/Nginx sí están implementadas y validadas. Ejecutar además:

```powershell
docker compose exec app vendor/bin/pint --test
docker compose exec app vendor/bin/phpstan analyse --memory-limit=1G
docker compose exec app php -d apc.enable_cli=1 vendor/bin/phpunit
```

La integración local de los servicios base de monitoreo sí se validó; siguen pendientes las pruebas automatizadas de APCu/reinicio/evicción y múltiples instancias, servicios fallidos, CI/CD, captura y carga representativa descritas arriba.

## Validar producción y alertas

No hay comando de despliegue documentado hasta que el equipo identifique servidor/runtime, registro y mecanismo de despliegue. Alertas solo con SLO, clasificación de errores, receiver, destinatarios, fallback y retención aprobados. Las caídas de servicios no se convierten en gates de merge/despliegue sin aprobación. Una health check aislada no demuestra disponibilidad continua; cualquier garantía requiere arquitectura y SLO aprobados.
