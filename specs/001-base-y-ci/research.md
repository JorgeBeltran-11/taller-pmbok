# Investigación: Base técnica y pipeline de calidad

## Decisión 1: dónde corre SonarQube en el pipeline

- **Problema**: el Quality Gate debe ejecutarse en cada PR dentro de GitHub Actions, pero un SonarQube levantado con Docker en un portátil no es accesible desde los runners de GitHub.
- **Opciones**:
  1. **SonarQube Cloud** (servicio alojado de SonarQube). Es gratis para repositorios públicos, no requiere servidor propio y da un enlace de detalle accesible para todo el equipo.
  2. **SonarQube Community propio** en un servidor con IP pública o con un túnel. Cumple "SonarQube" al pie de la letra, pero hay que mantener el servidor encendido.
  3. **SonarQube efímero** como contenedor de servicio dentro del propio workflow. No necesita cuenta, pero el enlace al detalle deja de existir al terminar la ejecución.
- **Decisión para el plazo**: opción 1 si el repositorio es público; si es privado, evaluar opción 2. El workflow usa los secretos `SONAR_TOKEN` y `SONAR_HOST_URL`, así que cambiar de opción no obliga a reescribirlo.
- **Resuelto (2026-12-07)**: el repositorio `taller-pmbok` es público, así que se usa SonarQube Cloud (opción 1). Proyecto: `JorgeBeltran-11_taller-pmbok`, organización `jorgebeltran-11`.

## Decisión 2: protección de rama

- Para que el Quality Gate **bloquee** el merge hay que activar protección de rama en `main` y marcar las verificaciones como obligatorias.
- En repositorios privados con cuenta gratuita, GitHub puede no ofrecer esta función. En ese caso el bloqueo se documenta como regla del equipo y el estado queda visible en el PR.

## Decisión 3: cobertura

- PHPUnit genera el informe en formato Clover (`coverage.xml`), que SonarQube sabe leer.
- La cobertura necesita un motor (Xdebug o PCOV). En CI se usa PCOV por velocidad.
- El umbral de la constitución (80 %) se aplica al código nuevo en el Quality Gate.

## Decisión 4: comentario del PR

- Se usa `actions/github-script` para buscar un comentario previo con el marcador y editarlo, o crear uno nuevo si no existe.
- Los PR de ramas de forks no reciben secretos. Como el equipo trabaja con ramas del mismo repo, no se trata en esta spec; si el análisis no puede ejecutarse, el comentario lo indica (caso límite de la spec).

## Riesgos

| Riesgo | Impacto | Mitigación |
|---|---|---|
| Repo privado sin protección de rama | El merge no se bloquea técnicamente | Regla de equipo y estado visible en el PR |
| SonarQube Cloud pide cuenta y token | Retraso al arrancar | Crear la cuenta y el secreto antes de abrir el primer PR |
| Cobertura inicial baja con tan poco código | Quality Gate en rojo | Escribir los tests primero (constitución) y excluir de la cobertura el código generado por Laravel |
