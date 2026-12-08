# Guía rápida: Portafolio de proyectos y motor de fases

## Preparar

```bash
git checkout main && git pull
git checkout 003-portafolio-fases
docker compose up --build
docker compose exec app php artisan db:seed
```

Usuarios de prueba (los crea el seeder de la spec 002 o, si aún no está, `ProyectoDemoSeeder`): un Superadmin y dos gerentes. Ver `database/seeders/`.

## Verificar a mano

1. **Superadmin** → `/proyectos`: ve los 4 proyectos demo. Filtra por fase Inicio: quedan 2.
2. **Superadmin** → "Nuevo proyecto": crea `PRY-2026-010` asignado al gerente A. Aparece en Inicio, Activo.
3. **Gerente B** → `/proyectos/{id de PRY-2026-010}`: recibe 404.
4. **Gerente A** → abre el proyecto: ve "Fase 1 de 5: Inicio" y "Faltan 2 entregables obligatorios". Intenta "Solicitar paso": el sistema lista los pendientes.
5. **Gerente A** → completa los 2 entregables con evidencia y solicita el paso con un comentario.
6. **Superadmin** → `/solicitudes`: aprueba con comentario. El proyecto queda en Planificación y el historial muestra la aprobación.
7. **Superadmin** → "Retroceder a Inicio" con justificación: el historial muestra el retroceso.

## Antes de hacer push

```bash
docker compose exec app vendor/bin/pint
docker compose exec app vendor/bin/phpstan analyse --memory-limit=1G
docker compose exec app vendor/bin/phpunit
```

El Quality Gate exige 80 % de cobertura en el código nuevo.
