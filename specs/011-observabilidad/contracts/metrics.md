# Contrato del endpoint de métricas

## Endpoint

- **Ruta propuesta**: `GET /metrics`.
- **Acceso**: solo desde Prometheus por la red de monitoreo; no debe quedar expuesto públicamente. El control de red definitivo depende del runtime de producción.
- **Formato**: exposición de texto compatible con Prometheus, `text/plain; version=0.0.4; charset=utf-8`.
- **Intervalo de scrape**: `5s` para CI/local y como valor técnico inicial; `scrape_timeout` debe ser menor. No constituye SLO. Con prueba de 60s se esperan múltiples muestras; una ejecución sin muestras suficientes para `rate()` es incompleta.
- **Éxito general**: HTTP 200 y muestras `HELP`/`TYPE` coherentes. Nginx reenvía a PHP-FPM de una instancia de aplicación; Prometheus scrapea el endpoint directo de cada instancia una sola vez y asigna `instance`. No se usa un balanceador que oculte el target.
- **Fallo de memoria aislado**: HTTP 200 continúa exponiendo contador e histograma. La muestra de `app_container_memory_bytes` se omite (también cualquier valor anterior obsoleto), `app_container_memory_collection_success` vale `0` y se registra el error. Con lectura correcta, se publica memoria y estado `1`. No publicar cero como fallback.
- **Fallo del exporter/almacenamiento**: registrar y devolver fallo explícito de scrape; no esconder errores imprevistos ni producir una respuesta aparentemente completa.

## Métricas mínimas

| Nombre | Tipo | Descripción |
|---|---|---|
| `http_server_requests_total` | Counter | Solicitudes HTTP atendidas, con ruta normalizada, método y código de estado. |
| `http_server_errors_total` | Counter | Respuestas HTTP 5xx, con ruta normalizada, método y código de estado; clasificación candidata, no SLI oficial. |
| `http_server_request_duration_seconds` | Histogram | Duración de solicitudes HTTP en segundos, con las mismas dimensiones de baja cardinalidad. |
| `app_container_memory_bytes` | Gauge | Uso de memoria actual del contenedor Laravel en bytes. |
| `app_container_memory_collection_success` | Gauge | Estado de lectura de memoria: `1` éxito, `0` fallo; por target. |
| `http_server_requests_in_flight` | Gauge | Solicitudes HTTP actualmente en curso por instancia, incrementado al iniciar y decrementado al terminar cada solicitud. |
| `http_server_concurrent_requests_max` | Gauge | Pico concurrente registrado por instancia durante su vida. En un probe separado de test se valida `>= 5`; el estado es nuevo por instancia efímera. |

### Unidades y buckets

- Contador: cantidad de solicitudes.
- Errores HTTP: el contador inicial registra respuestas 5xx como clasificación candidata. La política oficial de errores sigue pendiente de aprobación; no usarlo como SLI o alerta productiva hasta entonces.
- Histograma: segundos por observación; límites finitos `0.005, 0.01, 0.025, 0.05, 0.1, 0.25, 0.5, 1, 2.5, 5, 10, 30, 60`, más el bucket `+Inf` generado por el histograma clásico.
- Gauge de memoria: bytes.
- Gauges de éxito/concurrencia: valores adimensionales.
- El gauge in-flight debe volver a `0` al terminar el probe. El pico se actualiza de forma segura ante actualizaciones paralelas de workers.

Los límites tienen más resolución en el tramo subsegundo y espacios mayores para la cola hasta 60s. Son una propuesta de resolución técnica, no umbrales SLO. Un p95 en el bucket `+Inf` no debe presentarse como valor preciso; marcarlo como saturado y ajustar los buckets antes de usarlo para decisiones.

### Consultas PromQL derivadas

Las siguientes consultas agregan los targets Laravel; ventana de tasa `1m` (12 intervalos nominales de 5s):

```promql
histogram_quantile(
  0.95,
  sum by (le) (
    rate(http_server_request_duration_seconds_bucket{job="laravel"}[1m])
  )
)
```

```promql
sum(rate(http_server_requests_total{job="laravel"}[1m]))
```

La tasa candidata siguiente interpreta 5xx como errores solo para pruebas/panel no oficial:

```promql
sum(rate(http_server_requests_total{job="laravel",status_code=~"5.."}[1m]))
/
sum(rate(http_server_requests_total{job="laravel"}[1m]))
```

La definición oficial de errores, incluida la clasificación 5xx, sigue pendiente de aprobación; no habilitarla como SLI o alerta productiva hasta entonces. Con denominador cero, la tasa es indefinida/No data, no cero. La alerta debe aplicar los límites y períodos oficiales aprobados, no valores incluidos en este contrato.

Memoria debe consultarse por instancia, no sumarse como una única memoria del host:

```promql
app_container_memory_bytes{job="laravel"}
```

El estado de lectura es observable separadamente:

```promql
app_container_memory_collection_success{job="laravel"}
```

La lectura puntual del trabajo en curso es:

```promql
http_server_requests_in_flight{job="laravel"}
```

La comprobación separada de capacidad consulta el pico por instancia:

```promql
max by (instance) (http_server_concurrent_requests_max{job="laravel"})
```

El probe de capacidad sincroniza cinco solicitudes de prueba mediante un contador/barrier APCu con timeout, comprueba por instancia que el gauge in-flight alcance `5` y que el máximo sea al menos `5`, y valida que al completarse vuelva a `0`. Un timeout, un máximo inferior o valores inconsistentes indican serialización o agregación inválida y hacen fallar la validación. El perfil k6 de cinco VUs durante 60 segundos se ejecuta por separado y no implica que cinco solicitudes permanezcan concurrentes durante toda esa ventana. La ruta representativa de k6 está pendiente de aprobación; `/estado` no se usa como ruta de carga.

## Reglas de seguridad y consistencia

- Excluir `/metrics` de la propia instrumentación para evitar recursión y ruido.
- No incluir datos personales, valores de parámetros ni labels de cardinalidad ilimitada.
- La memoria se lee desde el cgroup actual del contenedor: v2 `memory.current`, v1 `memory.usage_in_bytes`; pruebas cubren ambos layouts y sus fallos.
- Si falla solo la lectura de memoria, las métricas HTTP continúan scrapeables y el estado de lectura es `0`; la falta de la serie de memoria no se interpreta como cero.
- El consumidor trata un scrape fallido como ausencia de datos, nunca como cero.
- El endpoint no ofrece acciones de escritura ni acceso a datos de negocio.
- La etiqueta `instance` identifica el target directo. Cada contenedor se scrapea individualmente; no se ocultan múltiples contenedores detrás de una única dirección balanceada.
- Labels de aplicación limitados a `route` normalizada, `method` y `status_code`; excluir paths crudos, query, usuarios, IDs de PR/request y credenciales.
- El diseño local/PR usa un contenedor de aplicación por instancia con PHP-FPM 8.3 detrás de Nginx. El pool FPM de validación usa `pm=static`, `pm.max_children=6` (cinco solicitudes simultáneas y capacidad para un scrape). APCu no comparte memoria entre contenedores; el acceso compartido entre workers del mismo pool debe verificarse mediante escrituras cruzadas, scrape, reinicios y presión/evicciones. Los reinicios pueden resetear contadores/histogramas y perder incrementos aún no scraped; se valida en integración. Si APCu no conserva el agregado correcto, el resultado se marca incompleto y se evalúa una alternativa antes de aceptar datos.
- Prometheus scrapea directamente el endpoint Nginx asociado a cada contenedor, una vez por target e `instance`. Las consultas agregan los contadores e histogramas sumando las series de esas instancias una vez; el gauge de memoria se conserva separado por `instance`. Redis es solo alternativa sujeta a evaluación, no dependencia elegida.
