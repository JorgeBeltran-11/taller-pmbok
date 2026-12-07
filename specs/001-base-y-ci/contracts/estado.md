# Contrato: página de estado

## `GET /estado`

Devuelve la página de estado en HTML, en español.

- **200**: todos los componentes están bien. Se muestra "Sistema operativo".
- **503**: algún componente falla. Se muestra "Sistema degradado" y se indica cuál componente falla.

La página debe cumplir WCAG 2.2 AA: contraste suficiente, título de página y estado comunicado también con texto, no solo con color.

## `GET /estado` con `Accept: application/json`

```json
{
  "estado": "operativo",
  "version": "a1b2c3d",
  "componentes": {
    "aplicacion": "ok",
    "mongodb": "ok"
  },
  "generado_en": "2026-12-07T15:00:00Z"
}
```

- **200** cuando `estado` es `operativo`.
- **503** cuando es `degradado`; el componente que falla aparece con valor `falla`.
