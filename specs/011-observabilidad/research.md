# Investigación: Observabilidad en CI/CD

## Decisión 1: instrumentación, runtime FPM y topología APCu

- **Decisión propuesta**: usar `promphp/prometheus_client_php` con APCu como primera opción, en PHP-FPM 8.3 detrás de Nginx para local y PR. Instalar/habilitar APCu en la imagen FPM y configurarlo en el SAPI FPM; habilitar `apc.enable_cli=1` por separado únicamente en el entorno CLI de PHPUnit si las pruebas lo requieren. En CI, habilitar la extensión en los jobs pertinentes. El endpoint de texto Prometheus se sirve por Nginx hacia la instancia de aplicación correspondiente.
- **Justificación y límite**: la biblioteca ofrece adaptadores APCu, Redis y memoria. Su `composer.json` declara PHP `^8.2`, compatible con PHP 8.3 por restricción de versión; la integración concreta con Laravel 13 no se ha ejecutado y debe confirmarse en la fase autorizada. El proyecto actual ejecuta `php artisan serve`; el servidor integrado es single-threaded por defecto y sus workers adicionales son experimentales. PHP-FPM permite configurar un pool concurrente y se alinea mejor con el requisito local/PR. Esta elección no determina el runtime de producción.
- **Comportamiento y validación APCu**: APCu usa un segmento de memoria local a la instancia; workers de un mismo pool PHP-FPM deben leer/escribir el almacenamiento configurado para ese SAPI, pero esto se comprueba, no se presupone. Contenedores distintos nunca comparten ese segmento. Probar escrituras paralelas de workers diferentes, lectura agregada desde el endpoint scrapeado, integridad de contadores/histogramas, reinicios y presión/evicción de caché. Si la validación muestra fragmentación o pérdida que impide obtener valores correctos, no reportar esas métricas como completas ni continuar con APCu como backend aceptado; reevaluar una alternativa antes de implementar.
- **Alternativas consideradas**:
  - Un worker por contenedor con scrape directo a cada instancia: simplifica el alcance de APCu, pero por sí solo no demuestra cinco solicitudes simultáneas; además incrementa contenedores/targets.
  - Redis/almacenamiento compartido: podría agregar estado entre procesos/instancias con namespace por instancia, pero incorpora servicio, dependencia, credenciales y disponibilidad adicionales; alternativa a evaluar, no dependencia ni decisión aprobada.
  - Endpoint por worker: evita consolidación de almacenamiento, pero requiere descubrimiento y scrape individual.
  - Adaptador en memoria: no sirve como agregado entre requests/worker.
  - Endpoint escrito desde cero: duplica formato y semántica del cliente.
- **Fuentes**: [PromPHP README](https://github.com/PromPHP/prometheus_client_php), [PHP APCu configuración](https://www.php.net/manual/en/apcu.configuration.php), [PHP built-in web server](https://www.php.net/manual/en/features.commandline.webserver.php), [composer.json del cliente](https://raw.githubusercontent.com/PromPHP/prometheus_client_php/main/composer.json).

## Decisión 2: memoria del contenedor

- **Decisión propuesta**: leer el uso actual desde los archivos cgroup accesibles dentro del contenedor y exponerlo como gauge en bytes. No montar el socket Docker ni otorgar privilegios a cAdvisor.
- **Justificación**: cgroup es la interfaz del kernel para contabilizar recursos por grupo de procesos. Una lectura de solo lectura desde el propio contenedor evita conceder acceso al daemon/host.
- **Límite y pruebas**: cgroup v2 usa `memory.current`; cgroup v1 usa `memory.usage_in_bytes`. La ruta debe resolverse desde la membresía/montaje real del proceso, no asumir que el archivo está en la raíz del mount. Probar parser/lectura con fixtures para ambos layouts y lecturas ausentes, permisos denegados y contenido inválido. Validar en runtime real la interfaz de solo lectura antes de producción.
- **Fallo aislado de memoria**: si falla solo esta lectura, publicar `app_container_memory_collection_success=0`, omitir la muestra de memoria (incluyendo cualquier valor anterior obsoleto), registrar diagnóstico y continuar exponiendo las series HTTP en HTTP 200. Las excepciones de almacenamiento/renderizado siguen siendo errores explícitos de scrape, no se ocultan.
- **Alternativas consideradas**:
  - `memory_get_usage()` reporta memoria del proceso PHP, no el consumo actual del contenedor; no satisface la definición aprobada.
  - cAdvisor recopila recursos de contenedores, pero añade un servicio que observa el host y exige evaluar sus montajes/permisos; se evita como primera opción.
- **Fuentes**: [Documentación de cgroup v2 del kernel](https://docs.kernel.org/admin-guide/cgroup-v2.html), [cAdvisor](https://github.com/google/cadvisor).

## Decisión 3: runtime local/PR, perfil k6 y prueba de concurrencia

- **Runtime propuesto local/PR**: PHP-FPM 8.3 detrás de Nginx en Compose. Para el perfil reproducible de prueba, configurar `pm=static` y `pm.max_children=6`: cinco solicitudes simultáneas más un worker disponible para el scrape. FPM escucha en el puerto interno `9000`, sin publicarlo al host; Nginx usa `fastcgi_pass` al servicio FPM y publica el HTTP de Nginx. Esta propuesta responde al requisito local/PR y no fija el runtime de producción.
- **Perfil k6 reproducible**: k6 `constant-vus`, `vus: 5`, `duration: '60s'`, sin pausas artificiales entre iteraciones. Esto fija cinco clientes virtuales activos, pero no significa que haya cinco solicitudes simultáneamente ejecutándose en el servidor ni que el solapamiento dure los 60 segundos completos.
- **Verificación de concurrencia separada**: una prueba de capacidad independiente usa un probe exclusivo de test. Las cinco solicitudes incrementan un contador/barrier de prueba compartido mediante APCu y esperan con timeout hasta que hayan llegado todas; el servidor libera las solicitudes solo después de alcanzar cinco. La aplicación registra `http_server_requests_in_flight` (incremento al entrar, decremento al salir) y `http_server_concurrent_requests_max` (pico desde el inicio de la instancia); se valida su lectura desde el scrape tras demostrar agregación APCu entre workers. Se exige cinco en curso a la vez, máximo observado ≥5 y gauge final 0. Un timeout, serialización, valores inconsistentes o fallo APCu hacen fallar el test de capacidad. Este probe no sustituye la ruta representativa pendiente para k6.
- **Limitación actual y ruta**: `docker-compose.yml` todavía arranca `php artisan serve`; no se modifica en PLAN. La única ruta actual `/estado` ejecuta health check y ping MongoDB, por lo que no se justifica como ruta de carga representativa. La ruta exacta permanece pendiente de aprobación; no ejecutar la prueba aprobable con una ruta inventada.
- **Justificación**: PHP-FPM ofrece un pool configurable para concurrencia, a diferencia del servidor integrado single-threaded por defecto. k6 no agrega dependencia Composer al producto. Prometheus scrapea la instancia a través de su target HTTP directo; la memoria cgroup y métricas de aplicación alimentan el dashboard.
- **Alternativa descartada**: usar el output experimental Remote Write de k6 no es necesario para la métrica requerida si Prometheus ya scrapea la instrumentación de Laravel; además, dicho output se documenta como experimental.
- **Fuentes**: [k6 constant VUs](https://grafana.com/docs/k6/latest/using-k6/scenarios/executors/constant-vus/), [k6 Prometheus Remote Write](https://grafana.com/docs/k6/latest/results-output/real-time/prometheus-remote-write/), [PHP built-in web server](https://www.php.net/manual/en/features.commandline.webserver.php).

## Decisión 4: paneles y captura del PR

- **Decisión propuesta**: provisionar datasource y dashboards desde archivos versionados. Playwright captura el panel y valida carga de dashboard, consulta y firma/formato PNG antes de publicar evidencia.
- **Justificación**: el enlace a un Grafana local del runner no sería consultable después del job. Un artifact permite revisar la captura sin alojar un Grafana compartido para PRs.
- **Estados de evidencia**: (1) métricas completas y captura válida: comentario incluye cuatro métricas y enlace/captura; (2) métricas válidas pero captura fallida: se pueden publicar las métricas que pasaron validación, se declara evidencia de panel ausente y se enlaza diagnóstico/run; (3) métricas incompletas: se identifica cada valor no disponible y no se presenta como cero; (4) sin métricas ni captura: solo estado de fallo y diagnóstico disponible. PNG parcial, vacío o inválido nunca se publica como correcto.
- **Transferencia entre jobs**: el job de monitoreo emite un resultado estructurado y outputs de estado; `upload-artifact@v4` produce `artifact-url`. El job del comentario recibe estado y URL mediante `needs`, y enlaza el artifact o, si no existe, el run. El enlace queda sujeto a los permisos de lectura del repositorio y al plazo de retención configurado por GitHub.
- **Alternativa considerada**: Grafana Image Renderer ofrece exportación de paneles, pero la documentación recomienda al menos 16 GiB de memoria y 4 CPU; para el runner de CI se propone validar Playwright, restringido a la captura, antes que añadir el renderer permanente.
- **Retención**: no se fija `retention-days`; aplica el límite configurado en GitHub y queda pendiente la aprobación de la política de retención de métricas y capturas.
- **Fuentes**: [Grafana provisioning](https://grafana.com/docs/grafana/latest/administration/provisioning/), [Grafana image rendering](https://grafana.com/docs/grafana/latest/setup-grafana/image-rendering/), [Playwright screenshots](https://playwright.dev/docs/screenshots), [GitHub Actions artifacts](https://docs.github.com/en/actions/using-workflows/storing-workflow-data-as-artifacts).

## Decisión 5: alertas y fallos

- **Decisión propuesta**: Prometheus recolecta y evalúa reglas; Alertmanager agrupa/enruta notificaciones; Grafana consulta y visualiza. Ninguno sustituye a los otros.
- **Justificación**: Alertmanager es el componente del stack Prometheus dedicado a agrupar, deduplicar y enrutar alertas a receivers. Separarlo permite que los paneles de Grafana no sean necesarios para la evaluación/entrega.
- **Fallos**: Grafana puede caer mientras Prometheus siga scrapeando; Prometheus puede caer y detener scrape/evaluación; Alertmanager puede caer y perder/retardar entregas. Health checks son instantáneos y no prueban disponibilidad continua. No se inventan fallback, recuperación externa ni política de gate.
- **Pendiente**: no se crean umbrales/periodos de alerta ni receiver real sin SLO y canal aprobados. La caída de Prometheus no puede detectarse por el mismo Prometheus; cualquier vigilancia externa y fallback requieren aprobación.
- **Fuente**: [Prometheus Alertmanager](https://prometheus.io/docs/alerting/latest/alertmanager/), [provisioning de Grafana](https://grafana.com/docs/grafana/latest/administration/provisioning/).

## Decisión 6: versiones fijas de imágenes

| Componente | Imagen/tag | Evidencia y motivo |
|---|---|---|
| Prometheus | [`prom/prometheus:v3.16.0`](https://hub.docker.com/r/prom/prometheus/tags?name=v3.16.0) | Tag activo en registry; [release oficial](https://github.com/prometheus/prometheus/releases/tag/v3.16.0) del 2026-11-04. Proporciona scrape Prometheus y PromQL descritos en el contrato. |
| Grafana | [`grafana/grafana:13.3.2`](https://hub.docker.com/r/grafana/grafana/tags?name=13.3.2) | Tag activo en registry; [release oficial](https://github.com/grafana/grafana/releases/tag/v13.3.2) del 2026-11-24. La fuente de datos Prometheus viene preinstalada. |
| Alertmanager | [`prom/alertmanager:v0.35.1`](https://hub.docker.com/r/prom/alertmanager/tags?name=v0.35.1) | Tag activo en registry; [release oficial](https://github.com/prometheus/alertmanager/releases/tag/v0.35.1) del 2026-11-24. Se integra con el flujo de alertas Prometheus. |
| k6 | [`grafana/k6:2.4.0`](https://hub.docker.com/r/grafana/k6/tags?name=2.4.0) | Tag activo en registry; [release oficial](https://github.com/grafana/k6/releases/tag/v2.4.0) del 2026-11-12. Soporta el executor `constant-vus`; el plan no depende del output Remote Write, que está deprecado en esta versión. |

Los tags evitan `latest` y se verificaron como existentes en Docker Hub y en los repositorios/releases oficiales. Se seleccionan por disponibilidad reciente y compatibilidad de interfaces: exposición Prometheus text, consultas PromQL, datasource Prometheus y protocolo de alertas. No se descargaron imágenes. No se ha ejecutado un smoke test de integración; validar readiness, scrape, consulta y envío simulado al implementar. Las tags son versiones concretas, no digest inmutable; fijar digests requeriría registrar los manifiestos/plataformas seleccionados.

## Decisiones diferidas a aprobación del equipo

No pueden resolverse mediante documentación técnica del repositorio: servidor y runtime de producción, registro/mecanismo de imágenes, ruta de carga representativa, SLO con valores y periodos, definición oficial de errores, canal/destinatarios/fallback de alertas, retención, acceso autorizado a Grafana y si observabilidad será check requerido para merge/despliegue. Se conservan como condiciones previas y no como acuerdos técnicos por completar.

## Decisión técnica para el Quality Gate de cobertura

- **Comando local**: `docker compose exec app vendor/bin/phpunit --coverage-clover coverage.xml`. El reporte Clover sirve como entrada del análisis, pero generarlo no demuestra por sí solo un porcentaje mínimo.
- **Condición requerida para PR**: configurar en SonarQube `Coverage on New Code >= 80%`. Para el análisis de PR, el código nuevo será el que Sonar clasifique como nuevo respecto de la rama destino a partir del diff SCM; CI debe conservar el historial necesario y pasar `coverage.xml` al job de análisis. El workflow actual ya produce el reporte, lo sube y lo descarga antes de Sonar; su comentario informa cobertura global.
- **Criterios de aceptación**: un caso de PR controlado con cobertura nueva inferior a 80 % debe fallar el Quality Gate; otro con cobertura nueva igual o superior a 80 % debe pasarlo. Comparar por separado cobertura global y cobertura nueva.
- **Límite de verificación**: el repositorio no expone la definición remota de código nuevo ni la condición/association del Quality Gate. Un administrador del proyecto SonarQube debe verificar y autorizar esa configuración. No se afirma que el 80 % ya esté activo.
