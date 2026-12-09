# Plan técnico: Gestor funcional

## Arquitectura (MVC simple de Laravel, constitución VII)

- **Controladores delgados** (`app/Http/Controllers`): reciben la petición, llaman a un servicio y devuelven vista o redirección.
- **Servicios** (`app/Services`): reglas de negocio — `ProyectoService`, `CmiService`, `UsuarioService`, `AuditoriaService`.
- **Form Requests** (`app/Http/Requests`): validación con mensajes en español.
- **Middleware `RequiereRol`**: autorización por rol; el aislamiento por proyecto lo hace `ProyectoService::encontrarVisible` (404 si es ajeno).
- **Enums** (`app/Enums`): `Fase`, `EstadoProyecto`, `Rol`, `Perspectiva`, `DominioDesempeno` — el vocabulario de PMBOK 7 y del CMI vive en un solo lugar.

## Datos en MongoDB

| Colección | Contenido |
|---|---|
| `users` | nombre, correo, contraseña con hash, `rol`, `activo` |
| `proyectos` | datos generales, `gerente_id`, `fase`, `estado`, presupuesto y costo real, `dominios` (documento incrustado) e `indicadores` (arreglo incrustado) |
| `auditorias` | usuario, acción, entidad, detalle, fecha |

Decisión: dominios e indicadores se **incrustan** en el proyecto porque siempre se leen junto con él y nunca se consultan solos; así se evita un modelo relacional innecesario.

## Pruebas

PHPUnit contra MongoDB real (`pmbok_test`, vaciada antes de cada prueba): ingreso, roles, aislamiento, CRUD, fases, dominios, CMI, usuarios y auditoría. En CI el job `tests` levanta un servicio `mongo:7`.
