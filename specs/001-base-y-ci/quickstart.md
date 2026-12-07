# Guía rápida: base técnica y pipeline de calidad

## Requisitos previos

- Docker Desktop (con Docker Compose)
- Git
- Cuenta en el servicio de SonarQube que elija el equipo (ver `research.md`)

## Crear el esqueleto de Laravel (una sola vez)

La raíz del repo ya tiene archivos, así que `composer create-project` no se puede ejecutar ahí directamente. Se crea en una carpeta temporal y se mueve:

```powershell
docker run --rm -v ${PWD}:/work -w /work composer:2 composer create-project laravel/laravel _tmp
# Mueve el contenido de _tmp a la raíz sin sobrescribir CLAUDE.md, plan.md, prompt.md ni .specify
# Luego elimina _tmp
docker run --rm -v ${PWD}:/work -w /work composer:2 composer require mongodb/laravel-mongodb
```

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
docker compose exec app ./vendor/bin/pest --coverage
```

## Configurar el pipeline en GitHub (una sola vez)

1. En el repositorio, ve a Settings → Secrets and variables → Actions.
2. Crea `SONAR_TOKEN` y `SONAR_HOST_URL`.
3. En Settings → Branches, protege `main`: exige Pull Request y marca como obligatoria la verificación del Quality Gate.

## Validación de la spec (PR de prueba)

1. Abre un PR con un cambio mínimo y confirma que aparece el comentario con tests, cobertura y Quality Gate.
2. Provoca un fallo (por ejemplo, borra un test) y confirma que el PR queda bloqueado.
3. Corrige y confirma que queda habilitado.
