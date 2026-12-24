<?php
use App\Core\Auth;
use App\Core\Config;

$appName  = Config::get('app.name');
$user     = Auth::user();
$company  = Auth::company();
$platform = Auth::isSuper() && !Auth::impersonating();
$pageTitle = $title ?? $appName;
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?= e($pageTitle) ?> · <?= e($appName) ?></title>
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
    <meta name="csrf-token" content="<?= \App\Core\Csrf::token() ?>">
    <meta name="base-url" content="<?= e(Config::basePath()) ?>">
</head>
<body class="antialiased<?= Auth::impersonating() ? ' is-impersonating' : '' ?>">
<?php if (Auth::impersonating()): ?>
<div class="impersonate-bar d-print-none">
    <i class="ti ti-eye me-1"></i> Estás viendo el panel de <strong class="mx-1"><?= e($company['name'] ?? '') ?></strong> como soporte.
    <form method="post" action="<?= url('admin/exit') ?>" class="d-inline ms-2">
        <?= csrf_field() ?>
        <button class="btn btn-sm btn-light py-0">Volver a la plataforma</button>
    </form>
</div>
<?php endif; ?>
<div class="page">
    <!-- ── Barra lateral ── -->
    <aside class="navbar navbar-vertical navbar-expand-lg app-sidebar d-print-none" data-bs-theme="dark">
        <div class="container-fluid">
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar-menu" aria-label="Menú">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="navbar-brand navbar-brand-autodark">
                <a href="<?= url('/') ?>" class="app-brand">
                    <img src="<?= asset('app/img/mark.png') ?>" alt="" class="brand-mark">
                    <img src="<?= asset('app/img/wordmark_w.png') ?>" alt="Attendio" class="brand-wordmark">
                </a>
            </div>
            <div class="navbar-nav flex-row d-lg-none">
                <div class="nav-item dropdown">
                    <a href="#" class="nav-link d-flex lh-1 p-0 px-2" data-bs-toggle="dropdown">
                        <span class="avatar avatar-sm bg-<?= avatar_color($user['name']) ?>-lt"><?= e(iniciales($user['name'])) ?></span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                        <a href="<?= url('profile') ?>" class="dropdown-item">Mi perfil</a>
                        <a href="#" class="dropdown-item" data-logout>Cerrar sesión</a>
                    </div>
                </div>
            </div>
            <div class="collapse navbar-collapse" id="sidebar-menu">
                <?php if (!$platform && $company): ?>
                <div class="sidebar-company d-none d-lg-block">
                    <div class="text-uppercase small opacity-50 fw-bold">Empresa</div>
                    <div class="fw-semibold text-truncate text-white"><?= e($company['name']) ?></div>
                    <div class="small mt-1"><span class="badge bg-teal-lt"><?= e($company['plan_name'] ?? 'Sin plan') ?></span>
                        <?php if ($company['status'] === 'trial'): ?><span class="badge bg-azure-lt">Prueba</span><?php endif; ?></div>
                </div>
                <?php endif; ?>
                <ul class="navbar-nav pt-lg-2">
                <?php if ($platform): ?>
                    <li class="nav-subtitle">Plataforma</li>
                    <?php foreach ([
                        ['admin',           'ti-layout-dashboard', 'Resumen',      ['/admin'], true],
                        ['admin/companies', 'ti-building-skyscraper', 'Empresas',  ['/admin/companies'], false],
                        ['admin/devices',   'ti-device-desktop-analytics', 'Relojes', ['/admin/devices'], false],
                        ['admin/billing',   'ti-receipt-2', 'Cobranza',            ['/admin/billing'], false],
                        ['admin/plans',     'ti-stack-2', 'Planes',                ['/admin/plans'], false],
                    ] as [$href, $icon, $label, $match, $exact]):
                        $active = $exact ? (nav_active('/admin') && !nav_active(['/admin/']) ? ' active' : '') : nav_active($match); ?>
                    <li class="nav-item<?= $active ?>">
                        <a class="nav-link" href="<?= url($href) ?>"><span class="nav-link-icon"><i class="ti <?= $icon ?>"></i></span><span class="nav-link-title"><?= $label ?></span></a>
                    </li>
                    <?php endforeach; ?>
                <?php else: ?>
                    <li class="nav-subtitle">Operación</li>
                    <li class="nav-item<?= nav_active('/dashboard') ?>"><a class="nav-link" href="<?= url('dashboard') ?>"><span class="nav-link-icon"><i class="ti ti-layout-dashboard"></i></span><span class="nav-link-title">Tablero</span></a></li>
                    <li class="nav-item<?= nav_active('/attendance') && !nav_active(['/attendance/punches', '/attendance/incidents']) ? ' active' : '' ?>"><a class="nav-link" href="<?= url('attendance') ?>"><span class="nav-link-icon"><i class="ti ti-calendar-check"></i></span><span class="nav-link-title">Asistencia del día</span></a></li>
                    <li class="nav-item<?= nav_active('/attendance/punches') ?>"><a class="nav-link" href="<?= url('attendance/punches') ?>"><span class="nav-link-icon"><i class="ti ti-fingerprint"></i></span><span class="nav-link-title">Checadas</span></a></li>
                    <li class="nav-item<?= nav_active('/attendance/incidents') ?>"><a class="nav-link" href="<?= url('attendance/incidents') ?>"><span class="nav-link-icon"><i class="ti ti-calendar-event"></i></span><span class="nav-link-title">Incidencias</span></a></li>
                    <li class="nav-item<?= nav_active('/reports') ?>"><a class="nav-link" href="<?= url('reports') ?>"><span class="nav-link-icon"><i class="ti ti-report-analytics"></i></span><span class="nav-link-title">Reportes</span></a></li>
                    <li class="nav-subtitle">Administración</li>
                    <li class="nav-item<?= nav_active('/employees') ?>"><a class="nav-link" href="<?= url('employees') ?>"><span class="nav-link-icon"><i class="ti ti-users"></i></span><span class="nav-link-title">Empleados</span></a></li>
                    <li class="nav-item<?= nav_active('/devices') ?>"><a class="nav-link" href="<?= url('devices') ?>"><span class="nav-link-icon"><i class="ti ti-device-desktop-analytics"></i></span><span class="nav-link-title">Relojes checadores</span></a></li>
                    <?php if (Auth::can('manage')): ?>
                    <li class="nav-item<?= nav_active('/settings') ?>"><a class="nav-link" href="<?= url('settings') ?>"><span class="nav-link-icon"><i class="ti ti-settings"></i></span><span class="nav-link-title">Configuración</span></a></li>
                    <?php endif; ?>
                    <?php if (Auth::can('users')): ?>
                    <li class="nav-item<?= nav_active('/users') ?>"><a class="nav-link" href="<?= url('users') ?>"><span class="nav-link-icon"><i class="ti ti-user-shield"></i></span><span class="nav-link-title">Usuarios</span></a></li>
                    <?php endif; ?>
                <?php endif; ?>
                </ul>
                <div class="sidebar-foot d-none d-lg-block">
                    <i class="ti ti-cloud-check me-1"></i> ADMS · ZKTeco
                </div>
            </div>
        </div>
    </aside>

    <div class="page-wrapper">
        <!-- ── Barra superior ── -->
        <header class="navbar navbar-expand-md d-none d-lg-flex d-print-none app-topbar">
            <div class="container-xl">
                <div class="d-flex align-items-center text-secondary">
                    <i class="ti ti-clock me-1"></i>
                    <span id="live-clock" data-tz="<?= e($company['timezone'] ?? Config::get('app.timezone')) ?>" class="tabular-nums"></span>
                    <?php if ($company && !$platform): ?>
                    <span class="mx-2">·</span><span class="small"><?= e(str_replace('_', ' ', $company['timezone'])) ?></span>
                    <?php endif; ?>
                </div>
                <div class="navbar-nav flex-row ms-auto">
                    <div class="nav-item">
                        <a href="#" class="nav-link px-2" id="theme-toggle" title="Tema claro/oscuro"><i class="ti ti-moon fs-2"></i></a>
                    </div>
                    <div class="nav-item dropdown ms-2">
                        <a href="#" class="nav-link d-flex lh-1 text-reset p-0" data-bs-toggle="dropdown">
                            <span class="avatar avatar-sm bg-<?= avatar_color($user['name']) ?>-lt"><?= e(iniciales($user['name'])) ?></span>
                            <div class="d-none d-xl-block ps-2">
                                <div><?= e($user['name']) ?></div>
                                <div class="mt-1 small text-secondary"><?= $user['role'] === 'superadmin' ? 'Administrador de plataforma' : e(Auth::ROLES[$user['role']] ?? $user['role']) ?></div>
                            </div>
                        </a>
                        <div class="dropdown-menu dropdown-menu-end dropdown-menu-arrow">
                            <a href="<?= url('profile') ?>" class="dropdown-item"><i class="ti ti-user me-2"></i>Mi perfil</a>
                            <div class="dropdown-divider"></div>
                            <a href="#" class="dropdown-item text-danger" data-logout><i class="ti ti-logout me-2"></i>Cerrar sesión</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <?php if (!empty($title)): ?>
        <div class="page-header d-print-none">
            <div class="container-xl">
                <div class="row g-2 align-items-center">
                    <div class="col">
                        <?php if (!empty($pretitle)): ?><div class="page-pretitle"><?= e($pretitle) ?></div><?php endif; ?>
                        <h2 class="page-title"><?= e($title) ?></h2>
                        <?php if (!empty($subtitle)): ?><div class="text-secondary mt-1"><?= $subtitle ?></div><?php endif; ?>
                    </div>
                    <?php if (!empty($actions)): ?>
                    <div class="col-auto ms-auto d-print-none"><div class="btn-list"><?= $actions ?></div></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="page-body">
            <div class="container-xl">
                <?php foreach (['success' => 'ti-circle-check', 'error' => 'ti-alert-circle', 'warning' => 'ti-alert-triangle', 'info' => 'ti-info-circle'] as $type => $icon):
                    if (!($msg = flash($type))) continue; ?>
                <div class="alert alert-<?= $type === 'error' ? 'danger' : $type ?> alert-dismissible" role="alert">
                    <div class="d-flex"><i class="ti <?= $icon ?> alert-icon"></i><div><?= $msg ?></div></div>
                    <a class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></a>
                </div>
                <?php endforeach; ?>

                <?= $content ?>
            </div>
        </div>

        <footer class="footer footer-transparent d-print-none">
            <div class="container-xl text-secondary small d-flex justify-content-between">
                <span>&copy; <?= date('Y') ?> Attendio · Control de asistencia en la nube</span>
                <span>Compatible con relojes ZKTeco (ADMS)</span>
            </div>
        </footer>
    </div>
</div>

<form id="logout-form" method="post" action="<?= url('logout') ?>" class="d-none"><?= csrf_field() ?></form>
<script src="<?= asset('tabler/js/tabler.min.js') ?>"></script>
<script src="<?= asset('app/js/app.js') ?>"></script>
<?= $scripts ?? '' ?>
</body>
</html>
