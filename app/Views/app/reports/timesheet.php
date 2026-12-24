<?php
use App\Services\Attendance;
require __DIR__ . '/_filters.php';
$abbr = ['present' => '', 'late' => '', 'incomplete' => '', 'absent' => 'F', 'rest' => 'D', 'pending' => '·', 'incident' => 'I', 'future' => '', 'na' => ''];
?>
<div class="card">
    <div class="card-header d-print-none">
        <div class="small d-flex flex-wrap gap-3">
            <span><span class="ts-cell ts-present d-inline-block px-2">08:00</span> a tiempo</span>
            <span><span class="ts-cell ts-late d-inline-block px-2">08:25</span> retardo</span>
            <span><span class="ts-cell ts-incomplete d-inline-block px-2">08:00</span> falta checada</span>
            <span><span class="ts-cell ts-absent d-inline-block px-2">F</span> falta</span>
            <span><span class="badge bg-purple-lt">I</span> incidencia</span>
            <span class="text-secondary">D = descanso</span>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered table-timesheet mb-0">
            <thead>
                <tr>
                    <th>Empleado</th>
                    <?php foreach ($att['dates'] as $date): $dow = (int) date('N', strtotime($date)); ?>
                    <th class="<?= $dow >= 6 ? 'bg-secondary-lt' : '' ?>"><?= DIAS[$dow] ?><br><?= date('j', strtotime($date)) ?></th>
                    <?php endforeach; ?>
                    <th>Total</th><th>Extra</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($att['employees'] as $eid => $e): $s = $att['summary'][$eid]; ?>
            <tr>
                <td><div class="fw-medium"><?= e(trim($e['first_name'] . ' ' . $e['last_name'])) ?></div><div class="text-secondary">#<?= e($e['pin']) ?></div></td>
                <?php foreach ($att['dates'] as $date): $d = $att['days'][$eid][$date]; ?>
                <td title="<?= e(fecha_larga($date)) ?><?= $d['incident'] ? ' · ' . e(Attendance::INCIDENTS[$d['incident']['type']] ?? '') : '' ?>">
                    <?php if ($d['first']): ?>
                        <span class="ts-cell ts-<?= $d['status'] ?>"><?= hora($d['first']) ?><br><?= !empty($d['open']) ? '…' : hora($d['last']) ?></span>
                        <span class="text-secondary"><?= $d['worked'] ? minutos_hm($d['worked']) : '' ?></span>
                    <?php elseif ($d['status'] === 'incident'): ?>
                        <span class="badge bg-purple-lt"><?= e(mb_substr(Attendance::INCIDENTS[$d['incident']['type']] ?? 'I', 0, 4)) ?></span>
                    <?php else: ?>
                        <span class="ts-cell ts-<?= $d['status'] ?>"><?= $abbr[$d['status']] ?? '' ?></span>
                    <?php endif; ?>
                </td>
                <?php endforeach; ?>
                <td class="fw-bold tabular-nums"><?= minutos_hm($s['worked']) ?></td>
                <td class="tabular-nums <?= $s['overtime'] ? 'text-purple fw-semibold' : 'text-secondary' ?>"><?= minutos_hm($s['overtime']) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$att['employees']): ?><tr><td colspan="<?= count($att['dates']) + 3 ?>" class="text-center text-secondary py-4">Sin empleados para estos filtros.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer small text-secondary">
        <i class="ti ti-certificate me-1"></i>Las exportaciones CSV/JSON de esta vista generan el <strong>registro electrónico de la jornada</strong>: una fila por trabajador y día con CURP, puesto, entrada, salida, horas ordinarias y extra, incidencias y descansos.
    </div>
</div>
