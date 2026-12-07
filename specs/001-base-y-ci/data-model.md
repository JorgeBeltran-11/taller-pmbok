# Modelo de datos: Base técnica y pipeline de calidad

Esta spec **no crea colecciones de MongoDB**. La aplicación solo verifica que puede conectarse a la base de datos.

## Entidades de la especificación y dónde viven

| Entidad | Dónde se guarda | Observación |
|---|---|---|
| Ejecución de verificación | GitHub Actions y el comentario del PR | Dura mientras el PR esté abierto (RF-010) |
| Umbral de calidad | Configuración de SonarQube (Quality Gate) | Se versiona el resumen en `sonar-project.properties` |
| Página de estado | Respuesta calculada en cada petición | Sin persistencia |

## Resultado de la comprobación de salud (en memoria)

| Campo | Tipo | Descripción |
|---|---|---|
| `estado` | texto | `operativo` o `degradado` |
| `version` | texto | Identificador de la compilación (commit corto o `dev`) |
| `componentes.aplicacion` | texto | `ok` o `falla` |
| `componentes.mongodb` | texto | `ok` o `falla` |
| `generado_en` | fecha y hora | Momento de la comprobación |

Las colecciones y los índices de negocio llegan con las specs 002 y 003.
