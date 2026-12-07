# Constitución del Gestor de proyectos de software PMBOK

## Principios fundamentales

### I. Marco PMBOK 7.ª edición

El ciclo de vida del proyecto es Inicio → Planificación → Ejecución → Seguimiento y control → Cierre. Cada entregable se asocia a uno o más de los 8 dominios de desempeño. No se avanza de fase sin los entregables obligatorios y una aprobación registrada.

### II. Aislamiento por proyecto y mínimo privilegio

El Superadmin (líder de la PMO) ve todo el portafolio. El Administrador (gerente de proyecto) solo ve y gestiona los proyectos que tiene asignados. Toda acción se autoriza por proyecto y se prueba con tests.

### III. Trazabilidad

Toda acción relevante queda en una bitácora de auditoría (quién, qué, cuándo, valor anterior y nuevo). Las líneas base solo cambian mediante solicitudes de cambio aprobadas.

### IV. Test-first (NO NEGOCIABLE)

Los tests se escriben antes de la implementación. La cobertura es ≥ 80 % en la lógica de negocio y en las Policies. Los cálculos de EVM y KPIs se prueban con casos numéricos conocidos.

### V. Calidad continua

Cada Pull Request ejecuta el pipeline de CI: análisis estático, tests, SonarQube con Quality Gate bloqueante y, cuando exista, monitoreo con Prometheus y Grafana. El pipeline publica un comentario automático con los resultados.

### VI. Usabilidad y accesibilidad

Se aplican las heurísticas de Nielsen y WCAG 2.2 AA. La interfaz está en español, es responsive y ofrece navegación guiada por fases.

### VII. Arquitectura MVC simple en Laravel

Controllers delgados, Policies para la autorización, Form Requests para la validación y Services para la lógica de negocio. MongoDB como base de datos. No se añaden dependencias ni capas sin justificarlas en el plan.

### VIII. Specs pequeñas e incrementales

Cada spec produce valor utilizable y demostrable con datos semilla.

## Gobernanza

Esta constitución prevalece sobre otras prácticas del proyecto. Toda enmienda se documenta y se aprueba por el equipo. Los planes y los PR deben verificar el cumplimiento de estos principios.

**Versión**: 1.0.0 | **Ratificada**: 2026-12-07 | **Última enmienda**: 2026-12-07
