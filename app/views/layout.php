<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Access Manager', ENT_QUOTES) ?></title>
    <meta name="description" content="Sistema de Gestion de Accesos y Registro de Usuarios">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <!-- Bootstrap CSS (para componentes en login/register) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Estilos propios (sistema de diseño Premium Dark) -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/app.css">
</head>
<body class="<?= htmlspecialchars($pageClass ?? '', ENT_QUOTES) ?>">

    <?= $viewContent ?>

    <!-- Scripts: jQuery → Handlebars → app.js -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"
            integrity="sha256-/JqT3SQfawRcv/BIHPThkBvs0OEvtFFmqPF/lYI/Cxo="
            crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/handlebars@4.7.8/dist/handlebars.min.js"></script>
    <script>
        window.APP_CONFIG = { baseUrl: '<?= BASE_URL ?>' };
    </script>
    <script src="<?= BASE_URL ?>/js/app.js"></script>
</body>
</html>