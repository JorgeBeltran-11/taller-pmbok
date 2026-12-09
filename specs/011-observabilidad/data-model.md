# Modelo de datos: Observabilidad

## Persistencia

La funcionalidad no agrega colecciones MongoDB ni entidades de negocio. Las métricas se almacenan en la TSDB de Prometheus, separada del MongoDB existente. Paneles, datasources y reglas aprobadas son archivos versionados; no se almacenan como datos Laravel. APCu es estado efímero local al contenedor/instancia. Un pool PHP-FPM debe usar el segmento APCu configurado para su SAPI; la lectura cruzada entre workers es condición de aceptación que debe probarse. APCu no comparte memoria entre contenedores.

La TSDB de producción necesita almacenamiento persistente asociado al runtime aprobado. La duración de retención no se configura en este plan porque requiere aprobación del equipo. En PR, cada Prometheus usa un volumen aislado y se elimina al terminar el workflow; la captura y los diagnósticos se conservan como artifacts según la política configurada en GitHub.

## Series propuestas

| Serie | Tipo | Unidad | Dimensiones permitidas | Uso |
|---|---|---|---|---|
| `http_server_requests_total` | Counter | solicitudes | ruta Laravel normalizada, método HTTP, código de estado | Peticiones/s y denominador de tasa de errores. |
| `http_server_errors_total` | Counter | solicitudes | ruta Laravel normalizada, método HTTP, código de estado | Respuestas 5xx como clasificación candidata; no representa la definición oficial de errores hasta su aprobación. |
| `http_server_request_duration_seconds` | Histogram | segundos | ruta Laravel normalizada, método HTTP, código de estado | Latencia p95 calculada desde buckets de Prometheus. |
| `app_container_memory_bytes` | Gauge | bytes | target/`instance` añadido por Prometheus | Memoria actual del contenedor de la aplicación; una lectura fallida no publica valor cero ni conserva un valor anterior como actual. |
| `app_container_memory_collection_success` | Gauge | booleano `0`/`1` | target/`instance` añadido por Prometheus | Hace observable el resultado de la lectura cgroup; `0` significa que el gauge de memoria no es válido en ese scrape. |
| `http_server_requests_in_flight` | Gauge | solicitudes | target/`instance` añadido por Prometheus | Solicitudes HTTP actualmente en curso en la instancia; se incrementa al entrar y se decrementa al finalizar, también en caso de error. |
| `http_server_concurrent_requests_max` | Gauge | solicitudes | target/`instance` añadido por Prometheus | Máximo de solicitudes concurrentes observado desde el inicio de la instancia; en el probe PR separado se exige un pico de al menos cinco. Se reinicia con el entorno efímero y su actualización debe ser segura entre workers. |

No incluir URL cruda, query string, usuario, proyecto, token, ejecución de PR ni identificadores variables como labels. `route` representa el nombre de ruta Laravel normalizado (o `unmatched`), `method` un verbo HTTP y `status_code` un código HTTP. El label `instance` procede del target configurado en Prometheus, no de datos de petición. Esto reduce cardinalidad y evita divulgar información personal.

## Definiciones de las métricas

- **Latencia p95**: `histogram_quantile(0.95, sum by (le) (rate(http_server_request_duration_seconds_bucket{job="laravel"}[1m])))`. Los buckets y el límite de cuantiles se definen en [contracts/metrics.md](contracts/metrics.md).
- **Peticiones por segundo**: `sum(rate(http_server_requests_total{job="laravel"}[1m]))`.
- **Tasa de errores**: expresión candidata `sum(rate(http_server_requests_total{job="laravel",status_code=~"5.."}[1m])) / sum(rate(http_server_requests_total{job="laravel"}[1m]))`. La clasificación oficial (incluido 5xx) sigue pendiente. Sin solicitudes, el indicador es indefinido/No data, no cero.
- **Memoria**: valor actual en bytes del cgroup del contenedor Laravel. No equivale al uso de memoria de un worker PHP ni a memoria del host. Se prueban layouts v1 y v2. Si falla solo esta lectura, HTTP conserva las demás métricas, `app_container_memory_collection_success=0` y no se expone un sample de memoria obsoleto.
- **Concurrencia**: el probe de capacidad independiente debe demostrar `http_server_concurrent_requests_max >= 5`; no se interpreta como requisito de que k6 mantenga cinco solicitudes simultáneas durante los 60 segundos. Cinco VUs activos por sí solos no prueban cinco requests concurrentes.
- **Perfil y comprobación**: k6 mantiene cinco VUs durante 60 segundos, pero la prueba de capacidad es independiente: sincroniza cinco solicitudes en un probe exclusivo de test y valida simultáneamente `http_server_requests_in_flight >= 5`, `http_server_concurrent_requests_max >= 5` y retorno del gauge in-flight a `0`. No se exige que el pico se sostenga durante los 60 segundos. La ruta representativa de k6 sigue pendiente de aprobación.

## Aislamiento y ciclo de vida

- En PR, Compose project/network/volúmenes separados por PR, run y attempt; no se reutiliza el TSDB de otra ejecución.
- La asociación a PR/run se conserva en metadata del workflow y del artifact, no como label de alta cardinalidad en cada métrica de producción.
- En producción, cada contenedor debe ser un target directo y distinguible para Prometheus dentro de una red restringida. No se scrapea un servicio balanceado que rote entre APCu locales. El mecanismo de descubrimiento depende del runtime pendiente.
- APCu de un pool FPM debe agregar escrituras entre sus workers mediante el almacenamiento configurado para ese SAPI; se valida con escrituras desde workers distintos y lectura desde el scraper. Cada contenedor conserva un segmento independiente. Prometheus scrapea una vez cada target directo con `instance` única, sin balanceador intermedio; PromQL suma tasas y buckets entre instancias una sola vez, mientras memoria se muestra por instancia. Un reinicio o evicción puede resetear datos y perder incrementos no scrapeados. `rate()` puede manejar resets observados, pero no recuperar incrementos nunca scraped. Si pruebas de reinicio/evicción muestran agregación incorrecta o pérdida no detectable, las métricas se marcan incompletas y APCu no se acepta sin revisar una alternativa.
- La prueba de múltiples instancias usa un contenedor de aplicación por instancia y un endpoint HTTP directo en Nginx hacia cada una. Se comprueba que las escrituras y los labels de `instance` no se mezclen ni se dupliquen al agregarse en Prometheus.
- Las series del histograma con buckets clásicos multiplican la cardinalidad por cada combinación finita de ruta, método y status. Mantener nombres de ruta finitos y no agregar labels de usuario, query, PR o request.
- No se definen periodos de retención ni índices MongoDB porque los datos no residen en MongoDB.

## Alerta

Las reglas de tasa de error y latencia consumen las series anteriores. Los valores y periodos proceden de los SLO aprobados. Alertmanager necesita un receiver aprobado para entregar avisos; no se incluye un receiver ficticio ni un fallback supuesto.
