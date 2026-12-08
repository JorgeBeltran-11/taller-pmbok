# Guía rápida de validación: Observabilidad

Esta guía describe el flujo previsto después de implementar la feature. Los servicios y comandos de monitoreo aún no existen en Compose; no ejecutar como si fueran parte de la rama actual. No activa producción, no cambia SLO y no instala dependencias durante esta fase.

## Prerrequisitos y versiones previstas

- Docker Compose, Git y acceso al repositorio.
- En CI: permiso del workflow existente para comentar en PR y cargar artifacts.
- En local: configuración `.env` del proyecto; no usar credenciales de producción.
- La arquitectura prevista para local/PR usa PHP-FPM 8.3 detrás de Nginx; el Dockerfile actual aún usa PHP CLI y no se modifica en esta fase documental. PHP-FPM local/PR no determina el runtime de producción.
- Imágenes fijadas: Prometheus `prom/prometheus:v3.16.0`, Grafana `grafana/grafana:13.3.2`, Alertmanager `prom/alertmanager:v0.35.1` y k6 `grafana/k6:2.4.0`. No usar `latest`.

## Levantar el entorno local previsto

Desde PowerShell, en la raíz del repositorio:

```powershell
docker compose --project-name obs-local --profile quality --profile monitoring up --build
```

La composición añadida en la fase de implementación deberá mantener el perfil `quality` existente y no iniciar monitoreo por defecto. Resultados esperados después de implementarla:

- Aplicación Laravel servida por Nginx hacia PHP-FPM y MongoDB disponibles; SonarQube en `http://localhost:9000`. FPM escucha únicamente en la red Compose, no en un puerto público del host.
- Prometheus, Grafana y, cuando se incluya en el perfil, Alertmanager estarán listos y se comunicarán por la red interna Compose. No publicar puertos internos en CI.
- Grafana provisiona el datasource y los dashboards versionados.
- Los puertos locales de monitoreo no deben confundirse con los existentes; cada ejecución de PR usa una red/nombre de proyecto distintos.

## Readiness y endpoint de métricas

En local, el endpoint propuesto para readiness existente es `/estado`: devuelve 200 cuando la aplicación y MongoDB están operativos, 503 si la comprobación falla. Solo sirve como readiness, no como ruta representativa de carga.

```powershell
curl.exe -i -H "Accept: application/json" http://localhost:8000/estado
curl.exe -i http://localhost:8000/metrics
```

El endpoint `/metrics` debe devolver Prometheus text. Si la lectura cgroup falla, las métricas HTTP siguen disponibles, el estado de lectura de memoria es `0`, el gauge de memoria no aparece como cero ni conserva un dato obsoleto y el fallo queda registrado. Verificarlo también consultando el target y las series en Prometheus.

Scrape cada 5s. Validar `up == 1` por target, muestras suficientes para consultas de tasa y scraping directo de cada instancia, sin un balanceador intermedio. El contenedor PHP-FPM habilita APCu en su SAPI; para el probe reproducible, configurar `pm=static` y `pm.max_children=6` (cinco solicitudes más capacidad para un scrape). Dimensionar `apc.shm_size` con las pruebas de carga/evicción, no con un valor no verificado. PHPUnit usa PHP CLI y requiere configuración APCu separada (`apc.enable_cli=1`) solo para pruebas que accedan a APCu.

Probar APCu mediante escrituras paralelas desde workers FPM distintos y leer el agregado en `/metrics`; comparar el valor esperado sin pérdida ni duplicación. Repetir con reinicio de worker/contenedor, presión de memoria/evicción y dos instancias con scrapes por target. APCu es local a la instancia, no compartido entre contenedores. Si las pruebas muestran fragmentación, pérdida o imposibilidad de detectar datos incompletos, marcar métricas incompletas y reevaluar una alternativa; Redis no se agrega ni elige automáticamente.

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

Ejecutar pruebas con cobertura desde la raíz, con la imagen Docker que incluye PCOV:

```powershell
docker compose exec app vendor/bin/phpunit --coverage-clover coverage.xml
```

En CI, el workflow actual genera `coverage.xml` con PCOV y comenta un porcentaje **global**. SonarQube recibe ese reporte, pero `sonar-project.properties` no define umbral de cobertura y el repositorio no permite verificar la configuración remota del Quality Gate. Para PR, configurar explícitamente `Coverage on New Code >= 80%`; Sonar determina el código nuevo respecto de la rama destino mediante el análisis del diff SCM. CI conserva el historial (`fetch-depth: 0`) y descarga el reporte Clover al workspace del análisis. La cobertura global y la cobertura nueva se reportan por separado. Aceptación: un PR de prueba con cobertura nueva <80 % falla el gate; uno con cobertura nueva >=80 % lo pasa. Verificar/autorizar en la configuración remota la definición de código nuevo, condición y asociación del Quality Gate. No se afirma que el umbral esté activo actualmente.

Las pruebas nuevas deben cubrir: habilitación APCu y agregación entre procesos; scrape por instancia y reset/reinicio; fixtures cgroup v1/v2 y fallos de lectura; cálculo de derivadas PromQL; fallo aislado de memoria sin pérdida de métricas HTTP; y degradación/fallo de Prometheus, Grafana y Alertmanager. Ejecutar además:

```powershell
docker compose exec app vendor/bin/pint --test
docker compose exec app vendor/bin/phpstan analyse --memory-limit=1G
docker compose exec app vendor/bin/phpunit
```

Las pruebas de integración de servicios requieren el Compose de monitoreo implementado; no son ejecutables en el estado actual.

## Validar producción y alertas

No hay comando de despliegue documentado hasta que el equipo identifique servidor/runtime, registro y mecanismo de despliegue. Alertas solo con SLO, clasificación de errores, receiver, destinatarios, fallback y retención aprobados. Las caídas de servicios no se convierten en gates de merge/despliegue sin aprobación. Una health check aislada no demuestra disponibilidad continua; cualquier garantía requiere arquitectura y SLO aprobados.
