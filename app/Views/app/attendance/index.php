<?php
use App\Core\Auth;
use App\Services\Attendance;
$prev = date('Y-m-d', strtotime($date . ' -1 day'));
$next = date('Y-m-d', strtotime($date . ' +1 day'));
$qs = static fn(array $over) => '?' . http_build_query(array_merge(['date' => $date, 'branch' => $f['branch_id'] ?: null, 'department' => $f['department_id'] ?: null, 'status' => $status ?: null], $over));
$actions = (Auth::can('manage') ? '<a href="#" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modal-manual"><i class="ti ti-hand-click me-1"></i>Checada manual</a>' : '')
    . '<a href="' . url('attendance/incidents') . '" class="btn btn-outline-secondary"><i class="ti ti-calendar-event me-1"></i>Incidencias</a>'
    . '<a href="#" onclick="window.print();return false" class="btn btn-outline-secondary"><i class="ti ti-printer"></i></a>';
$chips = ['' => ['Todos', 'secondary'], 'present' => ['A tiempo', 'green'], 'late' => ['Retardo', 'orange'], 'incomplete' => ['Incompleto', 'yellow'],
          'absent' => ['Falta', 'red'], 'pending' => ['Sin llegar', 'azure'], 'incident' => ['Incidencia', 'purple'], 'rest' => ['Descanso', 'secondary']];
?>
<div class="card mb-3">
    <div class="card-body py-2 d-flex flex-wrap align-items-center gap-2">
        <div class="btn-group">
            <a href="<?= $qs(['date' => $prev]) ?>" class="btn btn-icon"><i class="ti ti-chevron-left"></i></a>
            <form method="get" class="d-flex"><input type="date" name="date" value="<?= e($date) ?>" class="form-control rounded-0" data-autosubmit max="<?= e($today) ?>"></form>
            <a href="<?= $qs(['date' => $next]) ?>" class="btn btn-icon<?= $date >= $today ? ' disabled' : '' ?>"><i class="ti ti-chevron-right"></i></a>
        </div>
        <?php if ($date !== $today): ?><a href="<?= $qs(['date' => $today]) ?>" class="btn btn-ghost-primary">Hoy</a><?php endif; ?>
        <form method="get" class="d-flex gap-2 ms-auto">
            <input type="hidden" name="date" value="<?= e($date) ?>">
            <select name="branch" class="form-select" data-autosubmit><option value="">Todas las sucursales</option>
                <?php foreach ($branches as $b): ?><option value="<?= $b['id'] ?>"<?= selected($f['branch_id'], $b['id']) ?>><?= e($b['name']) ?></option><?php endforeach; ?></select>
            <select name="department" class="form-select" data-autosubmit><option value="">Todos los departamentos</option>
                <?php foreach ($departments as $d): ?><option value="<?= $d['id'] ?>"<?= selected($f['department_id'], $d['id']) ?>><?= e($d['name']) ?></option><?php endforeach; ?></select>
        </form>
    </div>
    <div class="card-footer py-2 d-flex flex-wrap gap-2">
        <?php foreach ($chips as $k => [$label, $color]): $n = $k === '' ? count($att['employees']) : $counts[$k]; if ($k !== '' && !$n) continue; ?>
        <a href="<?= $qs(['status' => $k ?: null]) ?>" class="btn btn-sm <?= $status === $k ? "btn-$color" : 'btn-outline-secondary' ?>">
            <?= $label ?> <span class="badge <?= $status === $k ? 'bg-white text-dark' : "bg-$color-lt" ?> ms-2"><?= $n ?></span></a>
        <?php endforeach; ?>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover">
            <thead><tr><th>Empleado</th><th>Horario</th><th>Entrada</th><th>Salida</th><th>Checadas</th><th class="text-center">Trabajado</th><th class="text-center">Retardo</th><th>Estado</th></tr></thead>
            <tbody>
            <?php $shown = 0; foreach ($att['employees'] as $eid => $emp):
                $d = $att['days'][$eid][$date];
                if ($status !== '' && $d['status'] !== $status) continue;
                $shown++; $name = trim($emp['first_name'] . ' ' . $emp['last_name']); ?>
            <tr>
                <td><a href="<?= url('employees/' . $eid) ?>" class="d-flex align-items-center text-reset">
                    <span class="avatar avatar-sm me-2 bg-<?= avatar_color($name) ?>-lt"><?= e(iniciales($name)) ?></span>
                    <div><div class="fw-medium"><?= e($name) ?></div><div class="small text-secondary">#<?= e($emp['pin']) ?> · <?= e($emp['position'] ?? '') ?></div></div></a></td>
                <td class="small text-secondary"><?= $d['shift'] ? substr($d['shift']['start_time'], 0, 5) . '–' . substr($d['shift']['end_time'], 0, 5) : '—' ?></td>
                <td class="fw-semibold tabular-nums <?= $d['late'] ? 'text-orange' : '' ?>"><?= hora($d['first']) ?></td>
                <td class="fw-semibold tabular-nums"><?= !empty($d['open']) ? '<span class="badge bg-green-lt">Dentro</span>' : hora($d['last']) ?></td>
                <td><?php foreach ($d['punches'] as $pu): ?><span class="punch-chip<?= $pu['source'] === 'manual' ? ' manual' : '' ?>"><i class="ti <?= verify_icon($pu['verify_type'] !== null ? (int) $pu['verify_type'] : null) ?>"></i><?= hora($pu['punched_at']) ?></span><?php endforeach; ?></td>
                <td class="text-center tabular-nums"><?= $d['worked'] ? minutos_hm($d['worked']) : '' ?></td>
                <td class="text-center tabular-nums text-orange"><?= $d['late'] ? '+' . minutos_hm($d['late']) : '' ?></td>
                <td><?= Attendance::badge($d['status'], $d['incident']['type'] ?? null) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$shown): ?><tr><td colspan="8"><div class="empty"><div class="empty-icon"><i class="ti ti-calendar-off empty-illus"></i></div><p class="empty-title">Sin empleados en esta vista</p></div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (Auth::can('manage')): ?>
<div class="modal modal-blur fade" id="modal-manual" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="<?= url('attendance/punches') ?>">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title"><i class="ti ti-hand-click me-2"></i>Registrar checada manual</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="alert alert-info small"><i class="ti ti-info-circle me-1"></i>Registro alternativo para cuando el reloj falle u olvido de checar. Queda marcada como <strong>manual</strong>, con tu nombre y el motivo.</div>
                <div class="mb-3"><label class="form-label required">Empleado</label>
                    <select name="employee_id" class="form-select" required><option value="">Elige…</option>
                        <?php foreach ($employees as $e): ?><option value="<?= $e['id'] ?>">#<?= e($e['pin']) ?> · <?= e($e['name']) ?></option><?php endforeach; ?></select></div>
                <div class="row g-2 mb-3">
                    <div class="col-7"><label class="form-label required">Fecha</label><input type="date" name="date" class="form-control" value="<?= e($date) ?>" max="<?= e($today) ?>" required></div>
                    <div class="col-5"><label class="form-label required">Hora</label><input type="time" name="time" class="form-control" required></div>
                </div>
                <div><label class="form-label required">Motivo</label><input name="reason" class="form-control" minlength="5" required placeholder="Ej. El reloj estaba sin energía"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-link" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Registrar</button></div>
        </form>
    </div>
</div>
<?php endif; ?>
