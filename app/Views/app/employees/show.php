<?php
use App\Core\Auth;
use App\Services\Attendance;
$name = trim($emp['first_name'] . ' ' . $emp['last_name']);
$t = strtotime($month . '-01');
$monthLabel = ucfirst(MESES[(int) date('n', $t) - 1]) . ' ' . date('Y', $t);
$prev = date('Y-m', strtotime('-1 month', $t));
$next = date('Y-m', strtotime('+1 month', $t));
$actions = '';
if (Auth::can('manage')) {
    $actions .= '<form method="post" action="' . url('employees/' . $emp['id'] . '/resync') . '" class="d-inline">' . csrf_field()
        . '<button class="btn btn-outline-secondary" title="Volver a enviar a los relojes"><i class="ti ti-refresh me-1"></i>Reenviar al reloj</button></form>'
        . '<a href="' . url('employees/' . $emp['id'] . '/edit') . '" class="btn btn-primary"><i class="ti ti-pencil me-1"></i>Editar</a>';
}
$punctuality = ($sum['days'] ?? 0) > 0 ? round(($sum['days'] - $sum['late']) / $sum['days'] * 100) : 0;
$attendanceRate = ($sum['expected'] ?? 0) > 0 ? round(($sum['expected'] - $sum['absent']) / $sum['expected'] * 100) : 0;
$firstDow = (int) date('N', $t);
?>
<div class="row row-cards">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body text-center py-4">
                <span class="avatar avatar-xl mb-3 bg-<?= avatar_color($name) ?>-lt fs-1"><?= e(iniciales($name)) ?></span>
                <h3 class="m-0"><?= e($name) ?></h3>
                <div class="text-secondary"><?= e($emp['position'] ?? '') ?></div>
                <div class="mt-3">
                    <span class="badge bg-secondary-lt font-monospace fs-4 px-3">#<?= e($emp['pin']) ?></span>
                    <?= $emp['active'] ? '<span class="badge bg-green-lt fs-5">Activo</span>' : '<span class="badge bg-red-lt fs-5">Baja</span>' ?>
                </div>
            </div>
            <div class="card-body border-top">
                <dl class="row small mb-0">
                    <dt class="col-5 text-secondary fw-normal">Sucursal</dt><dd class="col-7"><?= e($emp['branch_name'] ?? '—') ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Departamento</dt><dd class="col-7"><?= e($emp['department_name'] ?? '—') ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Horario</dt><dd class="col-7"><?= $emp['shift_name'] ? e($emp['shift_name']) . '<br><span class="text-secondary">' . substr($emp['start_time'], 0, 5) . '–' . substr($emp['end_time'], 0, 5) . '</span>' : 'Predeterminado' ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Ingreso</dt><dd class="col-7"><?= e(fecha_corta($emp['hire_date'])) ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Correo</dt><dd class="col-7 text-truncate"><?= e($emp['email'] ?: '—') ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Teléfono</dt><dd class="col-7"><?= e($emp['phone'] ?: '—') ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Tarjeta</dt><dd class="col-7 font-monospace"><?= e($emp['card_number'] ?: '—') ?></dd>
                </dl>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-scan me-2 text-teal"></i>En los relojes</h3></div>
            <div class="list-group list-group-flush">
                <?php $byDev = array_column($biometrics, null, 'device_id');
                foreach ($devices as $d): $b = $byDev[$d['id']] ?? null; ?>
                <div class="list-group-item d-flex align-items-center">
                    <i class="ti ti-device-desktop me-2 text-secondary"></i>
                    <div class="flex-fill"><?= e($d['name']) ?></div>
                    <?php if (!$b): ?><span class="badge bg-yellow-lt">No confirmado</span>
                    <?php else: ?>
                        <span class="badge <?= $b['has_face'] ? 'bg-teal-lt' : 'bg-secondary-lt opacity-50' ?> me-1" title="Rostro"><i class="ti ti-face-id"></i></span>
                        <span class="badge <?= $b['has_fp'] ? 'bg-teal-lt' : 'bg-secondary-lt opacity-50' ?>" title="Huella"><i class="ti ti-fingerprint"></i></span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                <?php if (!$devices): ?><div class="list-group-item text-secondary small">Sin relojes asociados.</div><?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="d-flex align-items-center mb-3">
            <a href="?month=<?= $prev ?>" class="btn btn-icon btn-outline-secondary"><i class="ti ti-chevron-left"></i></a>
            <h3 class="m-0 mx-3"><?= e($monthLabel) ?></h3>
            <a href="?month=<?= $next ?>" class="btn btn-icon btn-outline-secondary"><i class="ti ti-chevron-right"></i></a>
        </div>
        <div class="row row-cards mb-3">
            <?php foreach ([
                ['Horas trabajadas', minutos_hm($sum['worked'] ?? 0), 'ti-clock-hour-4', 'primary'],
                ['Asistencia', $attendanceRate . '%', 'ti-calendar-check', 'green'],
                ['Puntualidad', $punctuality . '%', 'ti-target-arrow', 'teal'],
                ['Retardos', ($sum['late'] ?? 0) . ' <span class="fs-5 text-secondary">(' . minutos_hm($sum['late_min'] ?? 0) . ')</span>', 'ti-clock-exclamation', 'orange'],
                ['Faltas', $sum['absent'] ?? 0, 'ti-circle-x', 'red'],
                ['Tiempo extra', minutos_hm($sum['overtime'] ?? 0), 'ti-bolt', 'purple'],
            ] as [$l, $v, $i, $c]): ?>
            <div class="col-6 col-md-4">
                <div class="card kpi text-<?= $c ?>"><div class="card-body p-3 d-flex align-items-center">
                    <span class="kpi-icon bg-<?= $c ?>-lt me-3"><i class="ti <?= $i ?>"></i></span>
                    <div><div class="fs-2 fw-bold text-body lh-1"><?= $v ?></div><div class="kpi-label"><?= $l ?></div></div>
                </div></div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <div class="table-responsive">
                <table class="table table-vcenter card-table table-sm">
                    <thead><tr><th>Día</th><th>Checadas</th><th class="text-center">Trabajado</th><th class="text-center">Retardo</th><th>Estado</th></tr></thead>
                    <tbody>
                    <?php foreach ($days as $date => $d): if ($d['status'] === 'future' && !$d['punches']) continue; $dow = (int) date('N', strtotime($date)); ?>
                    <tr class="<?= in_array($d['status'], ['rest', 'na'], true) && !$d['punches'] ? 'text-secondary' : '' ?>">
                        <td class="text-nowrap"><span class="fw-medium"><?= DIAS[$dow] ?> <?= date('j', strtotime($date)) ?></span></td>
                        <td><?php foreach ($d['punches'] as $pu): ?><span class="punch-chip<?= $pu['source'] === 'manual' ? ' manual' : '' ?>" title="<?= e(verify_label($pu['verify_type'] !== null ? (int) $pu['verify_type'] : null)) ?>"><i class="ti <?= verify_icon($pu['verify_type'] !== null ? (int) $pu['verify_type'] : null) ?>"></i><?= hora($pu['punched_at']) ?></span><?php endforeach; ?></td>
                        <td class="text-center tabular-nums"><?= $d['worked'] ? minutos_hm($d['worked']) : '' ?></td>
                        <td class="text-center tabular-nums text-orange"><?= $d['late'] ? '+' . minutos_hm($d['late']) : '' ?></td>
                        <td><?= Attendance::badge($d['status']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
