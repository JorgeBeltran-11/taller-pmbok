# Contrato: rutas web de portafolio y fases

Todas exigen el middleware `auth`. "SA" = Superadmin; "G" = gerente asignado al proyecto. Un gerente que pide un proyecto ajeno recibe **404**; un rol sin permiso sobre una acción de un proyecto que sí ve recibe **403**. Los errores de validación vuelven al formulario con mensajes en español junto al campo.

| Método | Ruta | Nombre | Quién | Resultado |
|---|---|---|---|---|
| GET | `/proyectos` | `proyectos.index` | SA, G | Portafolio. Filtros por query: `fase`, `gerente`, `estado`. G solo ve los suyos (el filtro `gerente` se ignora) |
| GET | `/proyectos/crear` | `proyectos.create` | SA | Formulario |
| POST | `/proyectos` | `proyectos.store` | SA | 302 a `proyectos.show`; proyecto en Inicio y Activo |
| GET | `/proyectos/{proyecto}` | `proyectos.show` | SA, G | Detalle con indicador de ciclo de vida, entregables de la fase actual, solicitud pendiente e historial |
| GET | `/proyectos/{proyecto}/editar` | `proyectos.edit` | SA | Formulario |
| PUT | `/proyectos/{proyecto}` | `proyectos.update` | SA | Datos generales, gerente y estado |
| PATCH | `/proyectos/{proyecto}/entregables/{clave}` | `proyectos.entregables.update` | G | Cuerpo: `accion=completar` (+ `evidencia`) o `accion=reabrir`. Solo entregables de la fase actual |
| POST | `/proyectos/{proyecto}/solicitudes` | `proyectos.solicitudes.store` | G | Cuerpo: `comentario`. 422 con la lista de pendientes si faltan obligatorios |
| POST | `/solicitudes/{solicitud}/aprobar` | `solicitudes.aprobar` | SA | Cuerpo: `comentario` (obligatorio). 409 si el proyecto ya cambió de fase |
| POST | `/solicitudes/{solicitud}/rechazar` | `solicitudes.rechazar` | SA | Cuerpo: `comentario` (obligatorio) |
| GET | `/solicitudes` | `solicitudes.index` | SA | Bandeja de solicitudes pendientes |
| POST | `/proyectos/{proyecto}/retroceder` | `proyectos.retroceder` | SA | Cuerpo: `justificacion` (obligatoria) |
| GET | `/configuracion/entregables` | `entregables-config.index` | SA | Plantillas agrupadas por fase |
| POST | `/configuracion/entregables` | `entregables-config.store` | SA | Nueva plantilla |
| PUT | `/configuracion/entregables/{plantilla}` | `entregables-config.update` | SA | Editar (la `clave` no cambia) o desactivar |

## Punto de integración para las specs 004 a 009

```php
app(MotorFasesService::class)->marcarEntregable(
    proyecto: $proyecto,
    clave: 'acta_constitucion',
    completo: true,
    actor: $user,
    evidencia: 'Acta aprobada por el sponsor',
);
```

Lanza `EntregableNoEncontrado` si la clave no existe en la fase actual del proyecto.
