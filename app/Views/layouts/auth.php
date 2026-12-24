<?php use App\Core\Config; ?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= e($title ?? 'Acceso') ?> · <?= e(Config::get('app.name')) ?></title>
    <link rel="icon" type="image/png" sizes="32x32" href="<?= asset('app/img/favicon-32.png') ?>">
    <link rel="apple-touch-icon" href="<?= asset('app/img/favicon-180.png') ?>">
    <script>
        (function () {
            var t = localStorage.getItem('attendio-theme') ||
                (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-bs-theme', t);
        })();
    </script>
    <link rel="stylesheet" href="<?= asset('tabler/css/tabler.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('tabler/icons/tabler-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('app/css/app.css') ?>">
</head>
<body class="antialiased auth-body">
<?= $content ?>
<script src="<?= asset('tabler/js/tabler.min.js') ?>"></script>
<script src="<?= asset('app/js/app.js') ?>"></script>
</body>
</html>
