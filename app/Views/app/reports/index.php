<?php
require __DIR__ . '/_filters.php';
$tot = ['worked' => 0, 'ordinary' => 0, 'overtime' => 0, 'late' => 0, 'absent' => 0, 'incomplete' => 0, 'incident' => 0, 'days' => 0];
foreach ($att['summary'] as $s) foreach ($tot as $k => $_) $tot[$k] += $s[$k];
$n = max(1, count($att['employees']));
?>
<div class="row row-cards mb-3">
    <?php foreach ([
        ['Horas trabajadas', minutos_hm($tot['worked']), 'ti-clock-hour-4', 'primary', 'Promedio ' . minutos_hm(intdiv($tot['worked'], $n)) . ' por empleado'],
        ['Horas extra', minutos_hm($tot['overtime']), 'ti-bolt', 'purple', 'Ordinarias ' . minutos_hm($tot['ordinary'])],
        ['Retardos', $tot['late'], 'ti-clock-exclamation', 'orange', $tot['incomplete'] . ' registros incompletos'],
        ['Faltas', $tot['absent'], 'ti-circle-x', 'red', $tot['incident'] . ' días con incidencia'],
    ] as [$l, $v, $i, $c, $sub]): ?>
    <div class="col-sm-6 col-lg-3">
        <div class="card kpi text-<?= $c ?>"><div class="card-body">
            <div class="d-flex align-items-center"><span class="kpi-icon bg-<?= $c ?>-lt me-3"><i class="ti <?= $i ?>"></i></span>
                <div><div class="kpi-value text-body"><?= $v ?></div><div class="kpi-label"><?= $l ?></div></div></div>
            <div class="small text-secondary mt-2"><?= $sub ?></div>
        </div></div>
    </div>
    <?php endforeach; ?>
</div>

<?php if ($weekly): ?>
<div class="alert alert-warning d-print-none">
    <i class="ti ti-alert-triangle me-1"></i><strong><?= count($weekly) ?> empleado(s)</strong> superaron las <strong><?= $maxWeekly ?> horas semanales</strong> de jornada máxima en al menos una semana del periodo (LFT, vigente desde el 1 de enero de 2027). Revisa el pago de horas extra.
</div>
<?php endif; ?>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover">
            <thead><tr>
                <th>Empleado</th><th class="text-center">Días</th><th class="text-center">Trabajadas</th><th class="text-center">Ordinarias</th><th class="text-center">Extra</th>
                <th class="text-center">Retardos</th><th class="text-center">Faltas</th><th class="text-center">Incompl.</th><th class="text-center">Incid.</th><th>Asistencia</th>
            </tr></thead>
            <tbody>
            <?php foreach ($att['employees'] as $eid => $e): $s = $att['summary'][$eid]; $name = trim($e['first_name'] . ' ' . $e['last_name']);
                $rate = $s['expected'] > 0 ? round(($s['expected'] - $s['absent']) / $s['expected'] * 100) : null; ?>
            <tr>
                <td><a href="<?= url('employees/' . $eid) ?>" class="text-reset fw-medium"><?= e($name) ?></a>
                    <div class="small text-secondary">#<?= e($e['pin']) ?><?= $e['curp'] ? ' · ' . e($e['curp']) : '' ?></div></td>
                <td class="text-center"><?= $s['days'] ?></td>
                <td class="text-center tabular-nums fw-semibold"><?= minutos_hm($s['worked']) ?></td>
                <td class="text-center tabular-nums"><?= minutos_hm($s['ordinary']) ?></td>
                <td class="text-center tabular-nums <?= $s['overtime'] ? 'text-purple fw-semibold' : 'text-secondary' ?>"><?= minutos_hm($s['overtime']) ?>
                    <?php if (!empty($weekly[$eid])): ?><i class="ti ti-alert-triangle text-warning" title="Superó <?= $maxWeekly ?> h en <?= count($weekly[$eid]) ?> semana(s)"></i><?php endif; ?></td>
                <td class="text-center"><?= $s['late'] ? '<span class="badge bg-orange-lt">' . $s['late'] . ' · ' . minutos_hm($s['late_min']) . '</span>' : '<span class="text-secondary">0</span>' ?></td>
                <td class="text-center"><?= $s['absent'] ? '<span class="badge bg-red-lt">' . $s['absent'] . '</span>' : '<span class="text-secondary">0</span>' ?></td>
                <td class="text-center"><?= $s['incomplete'] ? '<span class="badge bg-yellow-lt">' . $s['incomplete'] . '</span>' : '<span class="text-secondary">0</span>' ?></td>
                <td class="text-center"><?= $s['incident'] ? '<span class="badge bg-purple-lt">' . $s['incident'] . '</span>' : '<span class="text-secondary">0</span>' ?></td>
                <td style="min-width:120px"><?php if ($rate !== null): ?>
                    <div class="d-flex align-items-center"><span class="small me-2 tabular-nums"><?= $rate ?>%</span>
                    <div class="progress progress-sm flex-fill"><div class="progress-bar bg-<?= $rate >= 95 ? 'green' : ($rate >= 85 ? 'orange' : 'red') ?>" style="width:<?= $rate ?>%"></div></div></div>
                    <?php else: ?><span class="text-secondary">—</span><?php endif; ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$att['employees']): ?><tr><td colspan="10" class="text-center text-secondary py-4">Sin empleados para estos filtros.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer small text-secondary"><i class="ti ti-info-circle me-1"></i>Horas extra = tiempo trabajado por encima del horario asignado en días laborales, más todo lo trabajado en días de descanso.</div>
</div>
