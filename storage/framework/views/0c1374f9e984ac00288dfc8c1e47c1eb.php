<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Estado del sistema · Gestor de proyectos PMBOK</title>
    <style>
        :root { color-scheme: light; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; background: #f8fafc; color: #0f172a; }
        main { max-width: 40rem; margin: 3rem auto; padding: 0 1rem; }
        h1 { font-size: 1.5rem; margin-bottom: 1.5rem; }
        .estado { padding: 1rem 1.25rem; border-radius: .5rem; border: 2px solid; font-size: 1.25rem; font-weight: 600; }
        .estado--operativo { background: #dcfce7; border-color: #166534; color: #14532d; }
        .estado--degradado { background: #fee2e2; border-color: #991b1b; color: #7f1d1d; }
        table { width: 100%; border-collapse: collapse; margin-top: 1.5rem; background: #fff; }
        th, td { text-align: left; padding: .75rem; border-bottom: 1px solid #cbd5e1; }
        th { background: #e2e8f0; }
        .ok { color: #14532d; font-weight: 600; }
        .falla { color: #7f1d1d; font-weight: 600; }
        footer { margin-top: 1.5rem; font-size: .875rem; color: #334155; }
        a:focus-visible { outline: 3px solid #1d4ed8; outline-offset: 2px; }
    </style>
</head>
<body>
<main>
    <h1>Estado del sistema</h1>

    <?php ($operativo = $estado['estado'] === 'operativo'); ?>
    <p class="estado <?php echo e($operativo ? 'estado--operativo' : 'estado--degradado'); ?>" role="status">
        <?php echo e($operativo ? '✔ Sistema operativo' : '✖ Sistema degradado'); ?>

    </p>

    <table>
        <caption class="sr-only" style="position:absolute;left:-9999px">Estado de cada componente</caption>
        <thead>
        <tr><th scope="col">Componente</th><th scope="col">Estado</th></tr>
        </thead>
        <tbody>
        <tr>
            <th scope="row">Aplicación</th>
            <td class="<?php echo e($estado['componentes']['aplicacion']); ?>"><?php echo e($estado['componentes']['aplicacion'] === 'ok' ? 'Funciona' : 'Falla'); ?></td>
        </tr>
        <tr>
            <th scope="row">MongoDB</th>
            <td class="<?php echo e($estado['componentes']['mongodb']); ?>"><?php echo e($estado['componentes']['mongodb'] === 'ok' ? 'Funciona' : 'Falla'); ?></td>
        </tr>
        </tbody>
    </table>

    <footer>
        <p>Versión: <strong><?php echo e($estado['version']); ?></strong></p>
        <p>Generado el <time datetime="<?php echo e($estado['generado_en']); ?>"><?php echo e($estado['generado_en']); ?></time></p>
    </footer>
</main>
</body>
</html>
<?php /**PATH /var/www/html/resources/views/estado.blade.php ENDPATH**/ ?>