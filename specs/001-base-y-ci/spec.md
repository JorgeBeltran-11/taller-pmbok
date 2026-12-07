# Especificación de funcionalidad: Base técnica y pipeline de calidad

**Rama**: `001-base-y-ci`
**Creada**: 2026-12-07
**Estado**: Implementada (fusionada en `main` mediante el PR #1)
**Entrada**: Como equipo de desarrollo necesitamos una base del sistema y un flujo de integración continua para que cada Pull Request reciba de forma automática retroalimentación de calidad antes de integrarse.

## Clarificaciones

### Sesión 2026-12-07

- P: ¿El repositorio es público o privado? → R: Público. El análisis de calidad corre en SonarQube Cloud, que es gratuito para repositorios públicos.
- P: ¿El Quality Gate debe bloquear el merge de verdad? → R: Sí. Se protege `main` con un ruleset que exige las verificaciones `estatico`, `tests` y `quality-gate`.
- P: ¿Con qué se levanta el entorno local? → R: Con Docker Desktop y Docker Compose, con un solo comando.

## Escenarios de usuario y pruebas *(obligatorio)*

### Historia 1 - Levantar el sistema en local con un solo comando (Prioridad: P1)

Como integrante del equipo, quiero levantar el sistema completo en mi computador con un solo comando y ver una página de estado, para empezar a trabajar sin pasar horas configurando mi entorno.

**Por qué esta prioridad**: Sin una base ejecutable, ninguna otra especificación (usuarios, portafolio, fases) puede desarrollarse ni demostrarse.

**Prueba independiente**: En un computador limpio con los requisitos previos documentados, ejecutar el comando de arranque y abrir la página de estado en el navegador.

**Escenarios de aceptación**:

1. **Dado** un repositorio recién clonado, **cuando** el integrante ejecuta el comando único de arranque, **entonces** el sistema queda disponible y muestra una página de estado.
2. **Dado** el sistema en ejecución, **cuando** se abre la página de estado, **entonces** se ve que el sistema está operativo y se indica la versión o el identificador de la compilación.
3. **Dado** que uno de los componentes necesarios no está disponible, **cuando** se abre la página de estado, **entonces** se informa claramente qué componente falla.

---

### Historia 2 - Verificación automática de calidad en cada Pull Request (Prioridad: P1)

Como integrante del equipo, quiero que cada Pull Request ejecute automáticamente el análisis estático, los tests con cobertura y un análisis de calidad con umbral, para detectar problemas antes de integrar el código.

**Por qué esta prioridad**: Es el requisito central de calidad continua de la constitución y evita que se integre código sin revisar.

**Prueba independiente**: Abrir un PR de prueba con un cambio mínimo y comprobar que se ejecutan las tres verificaciones y que sus resultados quedan visibles en el PR.

**Escenarios de aceptación**:

1. **Dado** un PR abierto o actualizado, **cuando** se publica el cambio, **entonces** se ejecutan el análisis estático, la suite de tests con informe de cobertura y el análisis de calidad.
2. **Dado** un PR cuyo análisis de calidad no cumple el umbral, **cuando** termina el análisis, **entonces** el PR queda marcado como no integrable.
3. **Dado** un PR que cumple todos los umbrales, **cuando** termina el análisis, **entonces** el PR queda habilitado para integrarse.

---

### Historia 3 - Comentario automático con los resultados en el PR (Prioridad: P2)

Como revisor de un PR, quiero recibir un comentario automático con el resumen de los tests, el porcentaje de cobertura y el estado del umbral de calidad, para decidir la revisión sin abrir cada herramienta por separado.

**Por qué esta prioridad**: Mejora la revisión, pero depende de que las verificaciones de la Historia 2 ya funcionen.

**Prueba independiente**: En un PR de prueba, esperar a que termine el flujo y comprobar que aparece un único comentario con los resultados y el enlace al detalle.

**Escenarios de aceptación**:

1. **Dado** un PR cuyo flujo terminó, **cuando** se revisa la conversación del PR, **entonces** hay un comentario con tests ejecutados y aprobados, porcentaje de cobertura y estado del umbral de calidad con enlace al detalle.
2. **Dado** un PR que recibe nuevos cambios, **cuando** el flujo vuelve a ejecutarse, **entonces** el comentario existente se actualiza en lugar de crear uno nuevo.
3. **Dado** un flujo que falla antes de producir resultados, **cuando** termina, **entonces** el comentario indica qué paso falló.

---

### Casos límite

- ¿Qué pasa si el servicio de análisis de calidad no responde? El PR no puede integrarse y el comentario explica que el análisis no se completó.
- ¿Qué pasa si no hay tests o la cobertura no se puede calcular? El flujo falla y lo informa; no se considera aprobado.
- ¿Qué pasa si dos PR se ejecutan a la vez? Cada uno recibe sus propios resultados sin mezclarse.
- ¿Qué pasa si el PR viene de una rama con los secretos de análisis no disponibles? El flujo informa la causa en lugar de fallar sin explicación.

## Requisitos *(obligatorio)*

### Requisitos funcionales

- **RF-001**: El sistema DEBE poder levantarse en local con un único comando documentado.
- **RF-002**: El sistema DEBE mostrar una página de estado que indique si está operativo.
- **RF-003**: Cada PR DEBE ejecutar automáticamente un análisis estático del código.
- **RF-004**: Cada PR DEBE ejecutar la suite de tests y generar un informe de cobertura.
- **RF-005**: Cada PR DEBE someterse a un análisis de calidad con un umbral (quality gate) con criterios mínimos definidos.
- **RF-006**: El incumplimiento del umbral de calidad DEBE bloquear la integración del PR.
- **RF-007**: Al terminar el flujo, el PR DEBE recibir un comentario automático con el resumen de tests, el porcentaje de cobertura y el estado del umbral con enlace al detalle.
- **RF-008**: El comentario automático DEBE actualizarse en cada nueva ejecución del mismo PR, sin duplicarse.
- **RF-009**: El sistema DEBE incluir documentación breve de requisitos previos y de uso del comando de arranque.
- **RF-010**: Los resultados de cada PR DEBEN conservarse y poder consultarse mientras el PR esté abierto.

### Entidades clave

- **Ejecución de verificación**: resultado de correr el flujo sobre un PR; incluye estado de cada paso, tests, cobertura y estado del umbral.
- **Umbral de calidad**: conjunto de criterios mínimos (por ejemplo, cobertura mínima y ausencia de problemas críticos nuevos) que un cambio debe cumplir para integrarse.
- **Página de estado**: vista mínima que confirma que el sistema está operativo.

## Criterios de éxito *(obligatorio)*

### Resultados medibles

- **CE-001**: Un integrante nuevo levanta el sistema en local en menos de 10 minutos siguiendo solo la documentación.
- **CE-002**: El 100 % de los PR abiertos reciben el comentario automático con resultados.
- **CE-003**: Un PR que incumple el umbral de calidad no puede integrarse en ningún caso.
- **CE-004**: El comentario aparece en menos de 15 minutos desde la publicación o actualización del PR.
- **CE-005**: Un PR de prueba demuestra el ciclo completo: falla el umbral, se corrige y queda habilitado.

## Supuestos

- El equipo usa GitHub y flujo de trabajo por ramas con PR hacia `main`.
- Existe un servicio de análisis de calidad al que el pipeline puede conectarse.
- Prometheus y Grafana quedan fuera de esta especificación (spec 011).
- El esqueleto no incluye funcionalidad de negocio; solo la página de estado.
- Los criterios exactos del umbral se definen en el plan, respetando la cobertura mínima del 80 % de la constitución.
