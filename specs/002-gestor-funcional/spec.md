# Especificación: Gestor funcional (usuarios, roles, proyectos, fases, dominios y CMI)

**Rama**: `002-gestor-funcional` · **Estado**: Implementada · **Depende de**: 001-base-y-ci

> Esta spec reúne en una sola entrega lo mínimo de las specs 002 (usuarios y roles), 003 (portafolio y fases)
> y un CMI básico, porque el equipo reducido necesitaba un sitio completo y presentable para el Taller 1.

## Historias de usuario

1. **US1 (P1) Ingresar con rol.** Como persona usuaria quiero ingresar con correo y contraseña para acceder según mi rol (Superadmin/PMO o Administrador de proyecto).
2. **US2 (P1) Gestionar proyectos.** Como Superadmin quiero crear, editar, eliminar y asignar un administrador a cada proyecto; como Administrador quiero ver solo mis proyectos.
3. **US3 (P1) Recorrer el ciclo de vida.** Como administrador quiero avanzar o retroceder la fase (Inicio, Planificación, Ejecución, Monitoreo y control, Cierre).
4. **US4 (P2) Evaluar dominios PMBOK 7.** Como administrador quiero valorar de 1 a 5 los ocho dominios de desempeño con una nota.
5. **US5 (P2) Cuadro de mando integral.** Como administrador quiero definir indicadores por perspectiva (financiera, clientes, procesos, aprendizaje), actualizar su valor y ver el cumplimiento con semáforo.
6. **US6 (P3) Usuarios y auditoría.** Como Superadmin quiero crear usuarios, activarlos/desactivarlos y consultar la bitácora de acciones.

## Requisitos funcionales

- RF-01 Autenticación por sesión; cuentas desactivadas no pueden ingresar; límite de intentos de ingreso.
- RF-02 Dos roles; las rutas de usuarios, auditoría y alta/edición/baja de proyectos son solo del Superadmin (403 para otros).
- RF-03 Aislamiento por proyecto: un administrador solo accede a sus proyectos; los ajenos responden 404.
- RF-04 Código de proyecto único (se guarda en mayúsculas); el gerente debe ser un administrador activo.
- RF-05 Las fases siguen el orden del ciclo de vida; no se puede retroceder desde Inicio ni avanzar desde Cierre; un proyecto cerrado no cambia de fase.
- RF-06 Evaluación de dominios: nivel entero 1–5, nota opcional.
- RF-07 Cumplimiento de indicador = valor actual / meta (tope 100 %); semáforo verde ≥ 90, ámbar ≥ 60, rojo en otro caso.
- RF-08 Toda creación, cambio o baja queda registrada en auditoría (quién, qué, cuándo).
- RF-09 Interfaz en español, accesible (etiquetas, foco visible, contraste, salto al contenido).

## Criterios de éxito

- Todas las pruebas pasan en CI contra MongoDB real y el Quality Gate de SonarQube queda aprobado.
- Con `docker compose up` y los datos de demostración se puede recorrer el sitio sin pasos extra.
