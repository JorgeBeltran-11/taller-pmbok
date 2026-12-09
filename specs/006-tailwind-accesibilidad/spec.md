# Spec 006 — Tailwind CSS y accesibilidad WCAG 2.2 AA

## Objetivo
Migrar los estilos a Tailwind CSS y revisar la accesibilidad del sitio según WCAG 2.2 nivel AA.

## Requisitos
- R1. Los estilos se definen con Tailwind (`resources/css/app.css`) y se compilan a `public/css/app.css`.
- R2. Se conservan los nombres de clase usados por las vistas y las pruebas.
- R3. Los contrastes de texto cumplen 4,5:1 y los no textuales 3:1.
- R4. Los errores de formulario se anuncian en un resumen con `role="alert"`.
- R5. Los semáforos no dependen solo del color.
- R6. La revisión queda documentada en `docs/accesibilidad.md`.

## Criterios de aceptación
- Las 102 pruebas existentes siguen pasando.
- La página de ingreso muestra el resumen de errores con credenciales inválidas.
