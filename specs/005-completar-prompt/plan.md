# Plan técnico

- `RiesgoService` (puntaje, nivel, alta, cierre, baja) y `RiesgoController`; los riesgos se incrustan en `proyectos`.
- `ProyectoArchivadoException` + `Proyecto::exigirEditable()`; un manejador global en `bootstrap/app.php` la convierte en un mensaje de error.
- `SolicitudFase` guarda `resuelto_por` y `resuelto_en`; el comentario también se admite al aprobar.
- `CmiController::exportar` genera un CSV con BOM y separador «;» para que Excel lo abra bien; la impresión usa una hoja de estilos `@media print`; la gráfica usa Chart.js y la tabla sigue disponible como alternativa accesible.
- `CrearIndices` (comando Artisan) se ejecuta al iniciar Docker Compose.
- Seeder idempotente: renombra a los usuarios existentes y agrega los proyectos faltantes.
