# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Estado del proyecto

Proyecto académico (UTPL) de gestión de proyectos. Aplicación Laravel con MongoDB, desarrollada por especificaciones con Spec Kit (`specs/NNN-nombre/`). Actualiza este archivo cuando se añada código o entregables.

### Comandos

```bash
docker compose up --build                                  # app en http://localhost:8000/estado
docker compose exec app vendor/bin/phpunit                 # tests
docker compose exec app vendor/bin/pint --test             # estilo
docker compose exec app vendor/bin/phpstan analyse         # análisis estático
```

### Arquitectura

MVC simple: Controllers delgados, Services para la lógica de negocio, Policies para la autorización y Form Requests para la validación. El pipeline de PR (`.github/workflows/ci.yml`) ejecuta Pint, Larastan, tests con cobertura y el Quality Gate de SonarQube, y comenta el resultado en el PR.

## Marco de referencia: PMBOK 7.ª edición

Todos los entregables de gestión de proyectos siguen la **7.ª edición del PMBOK**: 12 principios, 8 dominios de desempeño (interesados, equipo, enfoque de desarrollo y ciclo de vida, planificación, trabajo del proyecto, entrega, medición, incertidumbre), modelos/métodos/artefactos y adaptación (tailoring). No estructurar el trabajo por los 49 procesos ni las 10 áreas de conocimiento de la 6.ª edición salvo petición expresa.

## Skills del proyecto

Las skills viven en `.claude/skills/` y se instalaron con el CLI `skills`; `skills-lock.json` fija el repositorio de origen, el commit y el hash de cada una. No edites a mano las carpetas de skills: reinstala o actualiza con el CLI.

```bash
# Instalar una skill para Claude Code en este proyecto
npx skills add <url-del-repo> --skill <nombre> -a claude-code -y
```

| Skill | Origen | Uso |
|---|---|---|
| `pmbok-project-management` | zzafergok/skills | Inicio, planificación, riesgos, cambios, seguimiento y cierre de proyectos |
| `senior-architect` | alirezarezvani/claude-skills | Decisiones de arquitectura, ADRs, diagramas Mermaid (incluye scripts Python en `scripts/`) |
| `modern-web-guidance` | GoogleChrome/modern-web-guidance | Buenas prácticas actuales de HTML/CSS/JS del lado del cliente |
| `chrome-extensions` | GoogleChrome/modern-web-guidance | Extensiones de Chrome con Manifest V3 |
