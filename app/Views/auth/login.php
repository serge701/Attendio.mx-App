<?php
// Disposiciones de la STPS convertidas en funciones del sistema.
$lawFeatures = [
    ['id-badge-2',         'Datos que exige la ley',    'Razón social, RFC y registro patronal; nombre, CURP y puesto del trabajador.'],
    ['shield-lock',        'Registro original intacto', 'Las checadas nunca se borran; cada ajuste guarda motivo, autor y fecha.'],
    ['clock-hour-4',       'Jornada completa por día',  'Entrada, salida, horas ordinarias y extra, incidencias y descansos.'],
    ['file-export',        'PDF, CSV y JSON',           'El registro de jornada listo para entregar a la autoridad laboral.'],
    ['wifi-off',           'Registro alternativo',      'Si falla la red, el reloj guarda y reenvía; también hay checada manual.'],
    ['fingerprint',        'Biométricos opcionales',    'Con aviso de privacidad y consentimiento de cada trabajador.'],
    ['building-community', 'Presencial y teletrabajo',  'Modalidad presencial, híbrida o remota por empleado.'],
    ['alert-triangle',     'Jornada de 46 horas',       'Alertas de semanas que rebasan el máximo vigente desde 2027.'],
];
?>
<div class="auth-split">
    <!-- Panel de marca -->
    <div class="auth-hero d-none d-lg-flex">
        <div class="auth-hero-inner">
            <div class="d-flex align-items-center gap-3 mb-4">
                <img src="<?= asset('app/img/mark.png') ?>" alt="" style="height:52px">
                <img src="<?= asset('app/img/wordmark_w.png') ?>" alt="Attendio" style="height:34px">
            </div>
            <h1 class="display-6 fw-bold text-white lh-sm mb-3">La asistencia de tu equipo,<br>en tiempo real y en la nube.</h1>
            <p class="text-white-50 fs-3 mb-4">Conecta tus relojes ZKTeco por ADMS y olvídate de USBs, Excel y servidores locales.</p>

            <div class="auth-feature auth-feature-sm"><span class="auth-feature-icon"><i class="ti ti-bolt"></i></span>
                <div><div class="fw-semibold text-white">Checadas al instante</div><div class="text-white-50">Cada rostro o huella llega en segundos desde cualquier sucursal.</div></div></div>
            <div class="auth-feature auth-feature-sm"><span class="auth-feature-icon"><i class="ti ti-refresh"></i></span>
                <div><div class="fw-semibold text-white">Empleados sincronizados</div><div class="text-white-50">Da de alta en el sistema y el reloj se actualiza solo.</div></div></div>
            <div class="auth-feature auth-feature-sm"><span class="auth-feature-icon"><i class="ti ti-report-analytics"></i></span>
                <div><div class="fw-semibold text-white">Reportes listos para nómina</div><div class="text-white-50">Horas, retardos, faltas y tiempo extra por periodo.</div></div></div>

            <!-- Cumplimiento: registro electrónico de la jornada -->
            <div class="auth-law mt-4">
                <div class="d-flex align-items-start gap-3 mb-3">
                    <span class="auth-law-seal"><i class="ti ti-scale"></i></span>
                    <div>
                        <div class="text-uppercase small fw-bold auth-law-kicker">Cumplimiento normativo</div>
                        <div class="fs-3 fw-bold text-white lh-sm">Listo para el registro electrónico de la jornada laboral</div>
                        <div class="small text-white-50 mt-1">LFT art. 132 fr. XXXIV · Disposiciones de la STPS (DOF 16/12/2026)</div>
                    </div>
                </div>
                <div class="row g-2">
<?php foreach ($lawFeatures as [$icon, $name, $text]): ?>
                    <div class="col-6">
                        <div class="auth-law-item">
                            <i class="ti ti-<?= $icon ?>"></i>
                            <div><div class="fw-semibold text-white"><?= $name ?></div><div class="text-white-50"><?= $text ?></div></div>
                        </div>
                    </div>
<?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Formulario -->
    <div class="auth-form">
        <div class="container-tight w-100 px-3">
            <div class="text-center mb-4">
                <img src="<?= asset('app/img/logo_b.png') ?>" alt="Attendio" class="logo-on-light" style="height:150px">
                <img src="<?= asset('app/img/logo_w.png') ?>" alt="Attendio" class="logo-on-dark" style="height:150px">
            </div>
            <h2 class="h1 mb-1">Bienvenido</h2>
            <p class="text-secondary mb-4">Ingresa a tu cuenta para continuar.</p>

            <?php if ($m = flash('error')): ?>
            <div class="alert alert-danger"><div class="d-flex"><i class="ti ti-alert-circle alert-icon"></i><div><?= e($m) ?></div></div></div>
            <?php endif; ?>
            <?php if ($m = flash('success')): ?>
            <div class="alert alert-success"><?= e($m) ?></div>
            <?php endif; ?>

            <form method="post" action="<?= url('login') ?>" autocomplete="on" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">Usuario o correo</label>
                    <div class="input-icon">
                        <span class="input-icon-addon"><i class="ti ti-user"></i></span>
                        <input type="text" name="login" class="form-control form-control-lg" value="<?= old('login') ?>" placeholder="tu.usuario" autofocus required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Contraseña</label>
                    <div class="input-group input-group-flat">
                        <span class="input-group-text"><i class="ti ti-lock"></i></span>
                        <input type="password" name="password" id="pwd" class="form-control form-control-lg" placeholder="••••••••" required>
                        <span class="input-group-text">
                            <a href="#" class="link-secondary" data-toggle-password="#pwd" title="Mostrar"><i class="ti ti-eye"></i></a>
                        </span>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-lg w-100 mt-2">
                    <i class="ti ti-login-2 me-2"></i>Entrar
                </button>
            </form>
            <div class="text-center text-secondary small mt-4">
                ¿Problemas para entrar? Escribe a soporte de Attendio.
            </div>

            <!-- Cumplimiento (pantallas chicas) -->
            <div class="card card-sm mt-4 d-lg-none">
                <div class="card-body">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="ti ti-scale text-primary fs-2"></i>
                        <div class="fw-bold">Listo para el registro electrónico de jornada</div>
                    </div>
                    <ul class="list-unstyled small text-secondary mb-0">
<?php foreach ($lawFeatures as [$icon, $name]): ?>
                        <li class="py-1"><i class="ti ti-<?= $icon ?> text-teal me-2"></i><?= $name ?></li>
<?php endforeach; ?>
                    </ul>
                    <div class="small text-secondary mt-2">LFT art. 132 fr. XXXIV · Disposiciones STPS</div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php clear_old(); ?>
