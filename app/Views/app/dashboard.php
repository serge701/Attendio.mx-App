<?php
$rate = $expected > 0 ? round($arrived / $expected * 100) : 0;
$ringColor = $rate >= 90 ? '#2fb344' : ($rate >= 75 ? '#f59f00' : '#d63939');
$maxBar = 1;
foreach ($chart as $c) $maxBar = max($maxBar, $c['on'] + $c['late'] + $c['absent']);
$lastId = $feed ? max(array_map(static fn($f) => (int) $f["id"], $feed)) : 0;
$actions = '<a href="' . url('attendance') . '" class="btn btn-outline-secondary"><i class="ti ti-calendar-check me-1"></i>Asistencia del día</a>'
    . (\App\Core\Auth::can('manage') ? '<a href="' . url('employees/new') . '" class="btn btn-primary"><i class="ti ti-user-plus me-1"></i>Nuevo empleado</a>' : '');
?>
<?php if ($company['status'] === 'trial' && $company['trial_ends_at']): ?>
<div class="alert alert-azure d-flex align-items-center">
    <i class="ti ti-gift fs-2 me-2"></i>
    <div>Tu periodo de prueba termina el <strong><?= e(fecha_larga($company['trial_ends_at'])) ?></strong>. Plan: <?= e($company['plan_name'] ?? '—') ?>.</div>
</div>
<?php endif; ?>
<?php if (!$devices): ?>
<div class="alert alert-warning d-flex align-items-center">
    <i class="ti ti-plug-connected-x fs-2 me-2"></i>
    <div>Aún no hay un reloj checador asociado. Cuando el técnico lo instale, las checadas aparecerán aquí en tiempo real.</div>
</div>
<?php endif; ?>
<?php if ($unknown): ?>
<div class="alert alert-info d-flex align-items-center">
    <i class="ti ti-user-question fs-2 me-2"></i>
    <div class="flex-fill">Hay <strong><?= $unknown ?></strong> número(s) que checan en el reloj pero no están dados de alta como empleados.</div>
    <a href="<?= url('employees?tab=device') ?>" class="btn btn-sm btn-info">Revisar</a>
</div>
<?php endif; ?>

<div class="row row-deck row-cards">
    <!-- Hero -->
    <div class="col-lg-5">
        <div class="card hero-card">
            <div class="card-body d-flex align-items-center gap-4">
                <div class="ring" style="--p:<?= $rate ?>;--c:<?= $ringColor ?>">
                    <div><div><div class="fs-1 fw-bold lh-1"><?= $rate ?>%</div><div class="small opacity-75">asistencia</div></div></div>
                </div>
                <div class="flex-fill">
                    <div class="small text-uppercase opacity-75 fw-bold mb-1">Hoy</div>
                    <div class="display-6 fw-bold lh-1"><?= $arrived ?><span class="fs-2 opacity-75"> / <?= $expected ?></span></div>
                    <div class="opacity-75 mb-3">empleados han llegado</div>
                    <div class="d-flex gap-3 small">
                        <div><i class="ti ti-building me-1"></i><strong><?= $counts['inside'] ?></strong> dentro ahora</div>
                        <div><i class="ti ti-moon me-1"></i><strong><?= $counts['rest'] ?></strong> descansan</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="row row-cards">
            <?php foreach ([
                ['A tiempo', $counts['present'], 'ti-circle-check', 'green'],
                ['Retardos', $counts['late'], 'ti-clock-exclamation', 'orange'],
                ['Faltas', $counts['absent'], 'ti-circle-x', 'red'],
                ['Sin llegar', $counts['pending'], 'ti-hourglass', 'azure'],
            ] as [$label, $n, $icon, $color]): ?>
            <div class="col-6 col-md-3">
                <div class="card kpi text-<?= $color ?>"><div class="card-body p-3">
                    <span class="kpi-icon bg-<?= $color ?>-lt mb-2"><i class="ti <?= $icon ?>"></i></span>
                    <div class="kpi-value text-body"><?= $n ?></div>
                    <div class="kpi-label"><?= $label ?></div>
                </div></div>
            </div>
            <?php endforeach; ?>
            <div class="col-12">
                <div class="card"><div class="card-body p-3 d-flex flex-wrap align-items-center gap-3">
                    <span class="text-secondary small"><i class="ti ti-device-desktop-analytics me-1"></i>Relojes</span>
                    <?php foreach ($devices as $d): ?>
                    <a href="<?= url('devices/' . $d['id']) ?>" class="d-flex align-items-center text-reset small">
                        <span class="status-dot <?= device_online($d['last_seen_at']) ? 'status-dot-animated bg-green' : 'bg-red' ?> me-2"></span>
                        <?= e($d['alias'] ?: $d['sn']) ?><span class="text-secondary ms-1">· <?= e(hace($d['last_seen_at'])) ?></span>
                    </a>
                    <?php endforeach; ?>
                    <?php if (!$devices): ?><span class="small text-secondary">Sin relojes</span><?php endif; ?>
                    <span class="ms-auto small text-secondary"><?= $employeeCount ?> empleados activos</span>
                </div></div>
            </div>
        </div>
    </div>

    <!-- Feed en vivo -->
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><span class="status-dot status-dot-animated bg-green me-2"></span>Checadas en vivo</h3>
                <div class="card-actions"><a href="<?= url('attendance/punches') ?>" class="btn btn-sm btn-ghost-primary">Ver todas</a></div>
            </div>
            <div class="list-group list-group-flush live-feed overflow-auto" id="live-feed" style="max-height:420px" data-after="<?= $lastId ?>">
                <?php foreach ($feed as $f): $name = $f['employee_name'] ?: 'PIN ' . $f['pin']; ?>
                <div class="list-group-item py-2">
                    <div class="d-flex align-items-center">
                        <span class="avatar avatar-sm me-3 bg-<?= avatar_color($f['employee_name'] ?: $f['pin']) ?>-lt"><?= e(iniciales($f['employee_name'] ?: '?')) ?></span>
                        <div class="flex-fill text-truncate">
                            <div class="fw-medium text-truncate"><?= e($name) ?><?= $f['employee_id'] ? '' : ' <span class="badge bg-yellow-lt">sin alta</span>' ?></div>
                            <div class="small text-secondary"><i class="ti <?= verify_icon($f['verify_type'] !== null ? (int) $f['verify_type'] : null) ?> me-1"></i><?= e($f['device_name'] ?? 'Manual') ?></div>
                        </div>
                        <div class="text-end">
                            <div class="fw-semibold tabular-nums"><?= hora($f['punched_at']) ?></div>
                            <div class="small text-secondary"><?= substr($f['punched_at'], 0, 10) === $today ? 'hoy' : e(fecha_corta($f['punched_at'])) ?></div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (!$feed): ?>
                <div class="list-group-item text-center text-secondary py-5" id="feed-empty"><i class="ti ti-fingerprint fs-1 d-block mb-2 opacity-50"></i>Esperando checadas…</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Semana -->
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Últimos 7 días</h3>
                <div class="card-actions small">
                    <span class="me-2"><span class="badge bg-green p-1 me-1"></span>A tiempo</span>
                    <span class="me-2"><span class="badge bg-orange p-1 me-1"></span>Retardo</span>
                    <span><span class="badge bg-red p-1 me-1"></span>Falta</span>
                </div>
            </div>
            <div class="card-body">
                <div class="mini-bars" style="height:220px">
                    <?php foreach ($chart as $date => $c): $tot = $c['on'] + $c['late'] + $c['absent']; ?>
                    <div class="bar-col" title="<?= e(fecha_larga($date)) ?>: <?= $c['on'] ?> a tiempo, <?= $c['late'] ?> retardos, <?= $c['absent'] ?> faltas">
                        <div class="bar-value"><?= $tot ?: '' ?></div>
                        <div class="bar" style="height:<?= max(2, round($tot / $maxBar * 100)) ?>%">
                            <?php if ($tot): ?>
                            <span style="height:<?= $c['on'] / $tot * 100 ?>%" class="bg-green"></span>
                            <span style="height:<?= $c['late'] / $tot * 100 ?>%" class="bg-orange"></span>
                            <span style="height:<?= $c['absent'] / $tot * 100 ?>%" class="bg-red"></span>
                            <?php endif; ?>
                        </div>
                        <div class="bar-label<?= $date === $today ? ' fw-bold text-primary' : '' ?>"><?= DIAS[(int) date('N', strtotime($date))] ?> <?= date('j', strtotime($date)) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Retardos y faltas de hoy -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-clock-exclamation me-2 text-orange"></i>Retardos de hoy</h3></div>
            <div class="list-group list-group-flush">
                <?php foreach ($lateList as $l): $n = trim($l['emp']['first_name'] . ' ' . $l['emp']['last_name']); ?>
                <a href="<?= url('employees/' . $l['emp']['id']) ?>" class="list-group-item list-group-item-action d-flex align-items-center">
                    <span class="avatar avatar-sm me-3 bg-<?= avatar_color($n) ?>-lt"><?= e(iniciales($n)) ?></span>
                    <div class="flex-fill"><div class="fw-medium"><?= e($n) ?></div><div class="small text-secondary">Llegó <?= hora($l['at']) ?></div></div>
                    <span class="badge bg-orange-lt">+<?= minutos_hm($l['min']) ?></span>
                </a>
                <?php endforeach; ?>
                <?php if (!$lateList): ?><div class="list-group-item text-center text-secondary py-4"><i class="ti ti-mood-happy fs-1 d-block text-green mb-1"></i>Sin retardos hoy</div><?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-circle-x me-2 text-red"></i>Faltas de hoy</h3></div>
            <div class="list-group list-group-flush overflow-auto" style="max-height:330px">
                <?php foreach ($absentList as $a): $n = trim($a['first_name'] . ' ' . $a['last_name']); ?>
                <a href="<?= url('employees/' . $a['id']) ?>" class="list-group-item list-group-item-action d-flex align-items-center">
                    <span class="avatar avatar-sm me-3 bg-<?= avatar_color($n) ?>-lt"><?= e(iniciales($n)) ?></span>
                    <div class="flex-fill"><div class="fw-medium"><?= e($n) ?></div><div class="small text-secondary"><?= e($a['position'] ?? '') ?> <?= $a['branch_name'] ? '· ' . e($a['branch_name']) : '' ?></div></div>
                </a>
                <?php endforeach; ?>
                <?php if (!$absentList): ?><div class="list-group-item text-center text-secondary py-4"><i class="ti ti-circle-check fs-1 d-block text-green mb-1"></i>Sin faltas registradas</div><?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php ob_start(); ?>
<script>
(function () {
    var feed = document.getElementById('live-feed');
    if (!feed) return;
    var base = document.querySelector('meta[name="base-url"]').content;
    var today = <?= json_encode($today) ?>;
    function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
    function poll() {
        fetch(base + '/api/live?after=' + feed.dataset.after, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (data) {
                if (!data || !data.punches.length) return;
                var empty = document.getElementById('feed-empty'); if (empty) empty.remove();
                data.punches.slice().reverse().forEach(function (p) {
                    var el = document.createElement('div');
                    el.className = 'list-group-item py-2 is-new';
                    el.innerHTML = '<div class="d-flex align-items-center">' +
                        '<span class="avatar avatar-sm me-3 bg-' + p.color + '-lt">' + esc(p.ini) + '</span>' +
                        '<div class="flex-fill text-truncate"><div class="fw-medium text-truncate">' + esc(p.name) + (p.known ? '' : ' <span class="badge bg-yellow-lt">sin alta</span>') + '</div>' +
                        '<div class="small text-secondary"><i class="ti ' + p.icon + ' me-1"></i>' + esc(p.device) + '</div></div>' +
                        '<div class="text-end"><div class="fw-semibold tabular-nums">' + p.time + '</div><div class="small text-secondary">' + (p.date === today ? 'hoy' : p.date) + '</div></div></div>';
                    feed.insertBefore(el, feed.firstChild);
                    setTimeout(function () { el.classList.remove('is-new'); }, 4000);
                });
                feed.dataset.after = Math.max.apply(null, data.punches.map(function (p) { return p.id; }));
                while (feed.children.length > 40) feed.removeChild(feed.lastChild);
            }).catch(function () {});
    }
    setInterval(poll, 15000);
})();
</script>
<?php $scripts = ob_get_clean(); ?>
