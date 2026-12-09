# Revisión de accesibilidad (WCAG 2.2 nivel AA)

Revisión manual del código y de las vistas Blade, más cálculo de contrastes.
Alcance: layout, ingreso, panel, proyectos, cuadro de mando, usuarios, solicitudes, auditoría y estado.

## Estilos
- Tailwind CSS 4 (`resources/css/app.css`) compilado a `public/css/app.css` (archivo estático versionado; no hace falta Node para ejecutar el sitio).
- Recompilar tras cambiar el CSS o las vistas: `npm i tailwindcss @tailwindcss/cli` y `npx @tailwindcss/cli -i resources/css/app.css -o public/css/app.css --minify`.

## Criterios revisados
| Criterio | Estado | Cómo se cumple |
|---|---|---|
| 1.1.1 Contenido no textual | Cumple | Gráfica del CMI con `role="img"` y `aria-label`; los mismos datos están en la tabla; barras de progreso con `aria-label`. |
| 1.3.1 Información y relaciones | Cumple | Encabezados jerárquicos, `label for`, `th`, listas semánticas, `nav` con nombre. |
| 1.4.1 Uso del color | Cumple | Los semáforos añaden texto oculto (`sr-only`) con el color; las insignias además muestran valor o etiqueta. |
| 1.4.3 Contraste mínimo | Cumple | Ver tabla de contrastes. |
| 1.4.10 Reflujo | Cumple | Rejillas `auto-fit` y tablas con desplazamiento horizontal propio; sin ancho fijo. |
| 1.4.11 Contraste no textual | Cumple | Bordes de campos `#64748b` (4,76:1), barras de progreso y foco ≥ 3:1. |
| 2.1.1 Teclado / 2.4.1 Saltar bloques | Cumple | Todo es navegable por teclado; enlace "Saltar al contenido" y `main` enfocable (`tabindex="-1"`). |
| 2.4.7 Foco visible | Cumple | Contorno de 3 px en enlaces, botones y campos. |
| 2.4.11 Foco no oculto (2.2) | Cumple | Cabecera no fija: nada tapa el elemento enfocado. |
| 2.5.8 Tamaño del objetivo (2.2) | Cumple | Botones y enlaces del menú ≥ 24×24 px; casilla "Recordarme" de 20 px. |
| 3.1.1 Idioma | Cumple | `<html lang="es">`. |
| 3.3.1 / 3.3.3 Errores | Cumple | Resumen de errores con `role="alert"` al inicio de `main` y mensaje junto a cada campo. |
| 3.3.2 Etiquetas | Cumple | Todos los campos tienen etiqueta visible o `aria-label`. |
| 3.3.7 Entrada redundante (2.2) | Cumple | Los formularios conservan lo escrito con `old()`. |
| 3.3.8 Autenticación accesible (2.2) | Cumple | Login con `autocomplete` y sin pruebas cognitivas. |
| 4.1.2 Nombre, función, valor | Cumple | `aria-current` en menú y fase; avisos con `role="status"`/`role="alert"`. |

## Contrastes (fórmula de luminancia relativa de WCAG)
| Elemento | Colores (texto / fondo) | Ratio | Mínimo |
|---|---|---|---|
| Texto principal | #0f172a / #f1f5f9 | 16,30:1 | 4,5:1 |
| Texto secundario | #475569 / #f1f5f9 | 6,92:1 | 4,5:1 |
| Enlaces | #2563eb / #f1f5f9 | 4,72:1 | 4,5:1 |
| Botón primario | #ffffff / #2563eb | 5,17:1 | 4,5:1 |
| Botón de peligro | #ffffff / #b91c1c | 6,47:1 | 4,5:1 |
| Menú sobre cabecera | #e0e7ff / #1e3a8a | 8,41:1 | 4,5:1 |
| Insignia verde | #14532d / #dcfce7 | 8,30:1 | 4,5:1 |
| Insignia ámbar | #92400e / #fef3c7 | 6,37:1 | 4,5:1 |
| Insignia roja | #7f1d1d / #fee2e2 | 8,20:1 | 4,5:1 |
| Mensaje de error | #991b1b / #ffffff | 8,31:1 | 4,5:1 |
| Borde de campos | #64748b / #ffffff | 4,76:1 | 3:1 |
| Barras verde / ámbar / roja | #15803d, #b45309, #b91c1c sobre #e2e8f0 | 4,07 / 4,07 / 5,25:1 | 3:1 |

## Cambios aplicados
- Resumen de errores global (`role="alert"`) en el layout.
- `main` enfocable para el enlace de salto.
- Texto oculto en los semáforos (CMI, EVM, indicadores).
- Bordes de campos y barras de progreso oscurecidos para cumplir 3:1.
- Casilla "Recordarme" con tamaño mínimo; se eliminó el estilo en línea del login.
- Usuarios de demostración del login actualizados (`julio@pmbok.test`).

## Limitaciones
Revisión manual, sin lector de pantalla real ni auditoría externa. Conviene complementar con Lighthouse o axe en el navegador.
