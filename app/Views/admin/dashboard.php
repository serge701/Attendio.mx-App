<?php
$actions = '<a href="' . url('admin/devices?f=unassigned') . '" class="btn btn-outline-secondary"><i class="ti ti-device-desktop-plus me-1"></i>Relojes sin asignar'
         . ($devices['unassigned'] ? ' <span class="badge bg-orange text-white ms-2">' . $devices['unassigned'] . '</span>' : '') . '</a>'
         . '<a href="' . url('admin/companies/new') . '" class="btn btn-primary"><i class="ti ti-building-plus me-1"></i>Nueva empresa</a>';
$maxChart = max(1, max(array_column($chart, 'n')));
?>
<div class="row row-deck row-cards">
    <!-- KPIs -->
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi text-primary"><div class="card-body">
            <div class="d-flex align-items-center mb-3"><span class="kpi-icon bg-primary-lt"><i class="ti ti-building-skyscraper"></i></span>
                <span class="ms-auto badge bg-azure-lt"><?= $companies['trial'] ?> en prueba</span></div>
            <div class="kpi-value text-body"><?= $companies['active'] + $companies['trial'] ?></div>
            <div class="kpi-label">Empresas con servicio · <?= $companies['active'] ?> pagando</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi text-green"><div class="card-body">
            <div class="d-flex align-items-center mb-3"><span class="kpi-icon bg-green-lt"><i class="ti ti-currency-dollar"></i></span>
                <span class="ms-auto small text-secondary">ARR <?= dinero($mrr * 12) ?></span></div>
            <div class="kpi-value text-body"><?= dinero($mrr) ?></div>
            <div class="kpi-label">Ingreso mensual recurrente (MRR)</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi text-teal"><div class="card-body">
            <div class="d-flex align-items-center mb-3"><span class="kpi-icon bg-teal-lt"><i class="ti ti-device-desktop-analytics"></i></span>
                <span class="ms-auto">
                    <span class="badge bg-green-lt"><?= $devices['online'] ?> en línea</span>
                    <?php if ($devices['offline']): ?><span class="badge bg-red-lt"><?= $devices['offline'] ?> off</span><?php endif; ?>
                </span></div>
            <div class="kpi-value text-body"><?= $devices['total'] - $devices['unassigned'] ?></div>
            <div class="kpi-label">Relojes instalados</div>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi text-purple"><div class="card-body">
            <div class="d-flex align-items-center mb-3"><span class="kpi-icon bg-purple-lt"><i class="ti ti-fingerprint"></i></span>
                <span class="ms-auto small text-secondary"><?= number_format($employees) ?> empleados</span></div>
            <div class="kpi-value text-body"><?= number_format($punchesToday) ?></div>
            <div class="kpi-label">Checadas recibidas hoy</div>
        </div></div>
    </div>

    <!-- Gráfica -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-chart-bar me-2 text-primary"></i>Checadas recibidas · últimos 14 días</h3></div>
            <div class="card-body">
                <div class="mini-bars" style="height:200px">
                    <?php foreach ($chart as $c): $h = round($c['n'] / $maxChart * 100); ?>
                    <div class="bar-col" title="<?= e(fecha_corta($c['d'])) ?>: <?= $c['n'] ?>">
                        <div class="bar-value"><?= $c['n'] ?: '' ?></div>
                        <div class="bar" style="height:<?= max(2, $h) ?>%"><span style="height:100%;background:linear-gradient(180deg,#1f5fd6,#0cc7b5)"></span></div>
                        <div class="bar-label"><?= DIAS[(int) date('N', strtotime($c['d']))] ?> <?= date('j', strtotime($c['d'])) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Cobranza / alertas -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-bell-ringing me-2 text-orange"></i>Atención</h3></div>
            <div class="list-group list-group-flush">
                <a href="<?= url('admin/billing?status=pending') ?>" class="list-group-item list-group-item-action d-flex align-items-center">
                    <span class="avatar avatar-sm bg-yellow-lt me-3"><i class="ti ti-receipt"></i></span>
                    <div class="flex-fill"><div class="fw-medium"><?= (int) $pending['n'] ?> cargos pendientes</div><div class="small text-secondary">Por cobrar <?= dinero($pending['total']) ?></div></div>
                    <i class="ti ti-chevron-right text-secondary"></i>
                </a>
                <a href="<?= url('admin/devices?f=unassigned') ?>" class="list-group-item list-group-item-action d-flex align-items-center">
                    <span class="avatar avatar-sm bg-orange-lt me-3"><i class="ti ti-plug-connected-x"></i></span>
                    <div class="flex-fill"><div class="fw-medium"><?= $devices['unassigned'] ?> relojes sin asignar</div><div class="small text-secondary">Se conectaron y esperan empresa</div></div>
                    <i class="ti ti-chevron-right text-secondary"></i>
                </a>
                <a href="<?= url('admin/devices?f=offline') ?>" class="list-group-item list-group-item-action d-flex align-items-center">
                    <span class="avatar avatar-sm bg-red-lt me-3"><i class="ti ti-wifi-off"></i></span>
                    <div class="flex-fill"><div class="fw-medium"><?= count($offline) ?> relojes sin conexión +1 h</div><div class="small text-secondary">Revisar internet o energía</div></div>
                    <i class="ti ti-chevron-right text-secondary"></i>
                </a>
                <?php foreach ($trialsEnding as $t): ?>
                <a href="<?= url('admin/companies/' . $t['id']) ?>" class="list-group-item list-group-item-action d-flex align-items-center">
                    <span class="avatar avatar-sm bg-azure-lt me-3"><i class="ti ti-hourglass-low"></i></span>
                    <div class="flex-fill"><div class="fw-medium text-truncate"><?= e($t['name']) ?></div><div class="small text-secondary">Prueba termina <?= e(fecha_corta($t['trial_ends_at'])) ?></div></div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Empresas recientes -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Empresas recientes</h3>
                <div class="card-actions"><a href="<?= url('admin/companies') ?>" class="btn btn-sm btn-ghost-primary">Ver todas</a></div>
            </div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead><tr><th>Empresa</th><th>Plan</th><th class="text-center">Empleados</th><th class="text-center">Relojes</th><th>Estado</th></tr></thead>
                    <tbody>
                    <?php foreach ($recent as $c): ?>
                        <tr>
                            <td><a href="<?= url('admin/companies/' . $c['id']) ?>" class="d-flex align-items-center text-reset">
                                <span class="avatar avatar-sm me-2 bg-<?= avatar_color($c['name']) ?>-lt"><?= e(iniciales($c['name'])) ?></span>
                                <div><div class="fw-medium"><?= e($c['name']) ?></div><div class="small text-secondary">Alta <?= e(fecha_corta($c['created_at'])) ?></div></div></a></td>
                            <td><?= e($c['plan_name'] ?? '—') ?></td>
                            <td class="text-center"><?= (int) $c['employees'] ?></td>
                            <td class="text-center"><?= (int) $c['devices'] ?></td>
                            <td><?= company_status_badge($c['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$recent): ?><tr><td colspan="5" class="text-center text-secondary py-4">Aún no hay empresas. <a href="<?= url('admin/companies/new') ?>">Da de alta la primera</a>.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Relojes sin asignar -->
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Relojes esperando empresa</h3></div>
            <div class="list-group list-group-flush">
                <?php foreach ($unassigned as $d): ?>
                <a href="<?= url('admin/devices/' . $d['id']) ?>" class="list-group-item list-group-item-action">
                    <div class="d-flex align-items-center">
                        <i class="ti ti-device-desktop text-orange fs-2 me-3"></i>
                        <div class="flex-fill"><div class="fw-medium font-monospace"><?= e($d['sn']) ?></div><div class="small text-secondary"><?= e($d['ip'] ?? '') ?> · <?= e(hace($d['last_seen_at'])) ?></div></div>
                        <?= device_online($d['last_seen_at']) ? '<span class="status-dot status-dot-animated bg-green"></span>' : '' ?>
                    </div>
                </a>
                <?php endforeach; ?>
                <?php if (!$unassigned): ?>
                <div class="list-group-item text-center text-secondary py-4"><i class="ti ti-circle-check fs-1 d-block mb-1 text-green"></i>Todo asignado</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
