# Guía rápida: base técnica y pipeline de calidad

## Requisitos previos

- Docker Desktop (con Docker Compose)
- Git
- Cuenta en el servicio de SonarQube que elija el equipo (ver `research.md`)

## Esqueleto de Laravel

El esqueleto ya está en la raíz del repositorio (se tomó del repositorio oficial `laravel/laravel` y se añadieron `mongodb/laravel-mongodb` y Larastan en `composer.json`). No hay que crearlo de nuevo.

## Arrancar el sistema

```powershell
copy .env.example .env
docker compose up --build
```

Abre `http://localhost:8000/estado`. Debes ver "Sistema operativo".

## Arrancar SonarQube local (opcional)

```powershell
docker compose --profile quality up -d
```

SonarQube queda en `http://localhost:9000`.

## Verificar la calidad en local

```powershell
docker compose exec app ./vendor/bin/pint --test
docker compose exec app ./vendor/bin/phpstan analyse
docker compose exec app ./vendor/bin/phpunit --coverage-text
```

## Configurar el pipeline en GitHub (una sola vez)

1. En el repositorio, ve a Settings → Secrets and variables → Actions.
2. Crea `SONAR_TOKEN` y `SONAR_HOST_URL`.
3. En Settings → Branches, protege `main`: exige Pull Request y marca como obligatoria la verificación del Quality Gate.

## Validación de la spec (PR de prueba)

1. Abre un PR con un cambio mínimo y confirma que aparece el comentario con tests, cobertura y Quality Gate.
2. Provoca un fallo (por ejemplo, borra un test) y confirma que el PR queda bloqueado.
3. Corrige y confirma que queda habilitado.
