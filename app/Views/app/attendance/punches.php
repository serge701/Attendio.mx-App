<?php
use App\Core\Auth;
$canManage = Auth::can('manage');
$q = http_build_query(['from' => $from, 'to' => $to, 'employee' => $emp ?: null, 'device' => $dev ?: null, 'source' => $src ?: null]);
$actions = '<div class="dropdown"><a href="#" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown"><i class="ti ti-download me-1"></i>Exportar</a>'
    . '<div class="dropdown-menu dropdown-menu-end">'
    . '<a class="dropdown-item" href="?' . $q . '&export=csv"><i class="ti ti-file-spreadsheet me-2"></i>CSV (Excel)</a>'
    . '<a class="dropdown-item" href="?' . $q . '&export=json"><i class="ti ti-braces me-2"></i>JSON</a>'
    . '<a class="dropdown-item" href="#" onclick="window.print();return false"><i class="ti ti-file-type-pdf me-2"></i>PDF (imprimir)</a></div></div>';
?>
<div class="card mb-3 d-print-none">
    <form method="get" class="card-body row g-2 align-items-end">
        <div class="col-6 col-md-2"><label class="form-label small">Desde</label><input type="date" name="from" value="<?= e($from) ?>" class="form-control"></div>
        <div class="col-6 col-md-2"><label class="form-label small">Hasta</label><input type="date" name="to" value="<?= e($to) ?>" class="form-control"></div>
        <div class="col-md-3"><label class="form-label small">Empleado</label>
            <select name="employee" class="form-select"><option value="">Todos</option>
                <?php foreach ($employees as $e): ?><option value="<?= $e['id'] ?>"<?= selected($emp, $e['id']) ?>>#<?= e($e['pin']) ?> · <?= e($e['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label small">Reloj</label>
            <select name="device" class="form-select"><option value="">Todos</option>
                <?php foreach ($devices as $d): ?><option value="<?= $d['id'] ?>"<?= selected($dev, $d['id']) ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label small">Mostrar</label>
            <select name="source" class="form-select">
                <?php foreach (['' => 'Todas', 'manual' => 'Solo manuales', 'ignored' => 'Descartadas', 'unknown' => 'Sin empleado'] as $k => $l): ?><option value="<?= $k ?>"<?= selected($src, $k) ?>><?= $l ?></option><?php endforeach; ?></select></div>
        <div class="col-md-1"><button class="btn btn-primary w-100"><i class="ti ti-filter"></i></button></div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title"><?= count($rows) ?> checadas <span class="text-secondary fw-normal small">· <?= e(fecha_corta($from)) ?> – <?= e(fecha_corta($to)) ?></span></h3>
        <div class="card-actions small text-secondary d-print-none"><i class="ti ti-lock me-1"></i>Las checadas no se borran: se descartan con motivo y queda el historial.</div>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-sm">
            <thead><tr><th>Fecha</th><th>Hora</th><th>Empleado</th><th>Verificación</th><th>Origen</th><th>Nota</th><?php if ($canManage): ?><th class="w-1 d-print-none"></th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): $n = $r['employee_name'] ?: null; ?>
            <tr class="<?= $r['is_ignored'] ? 'text-decoration-line-through opacity-50' : '' ?>">
                <td class="text-nowrap"><?= DIAS[(int) date('N', strtotime($r['punched_at']))] ?> <?= e(fecha_corta($r['punched_at'])) ?></td>
                <td class="fw-semibold tabular-nums"><?= date('H:i:s', strtotime($r['punched_at'])) ?></td>
                <td><?php if ($n): ?><a href="<?= url('employees/' . $r['employee_id']) ?>" class="text-reset"><?= e($n) ?></a> <span class="text-secondary small">#<?= e($r['pin']) ?></span>
                    <?php else: ?><span class="badge bg-yellow-lt">PIN <?= e($r['pin']) ?> sin alta</span><?php endif; ?></td>
                <td class="small"><i class="ti <?= verify_icon($r['verify_type'] !== null ? (int) $r['verify_type'] : null) ?> me-1 text-teal"></i><?= e(verify_label($r['verify_type'] !== null ? (int) $r['verify_type'] : null)) ?></td>
                <td class="small"><?= $r['source'] === 'manual' ? '<span class="badge bg-orange-lt">Manual</span> <span class="text-secondary">' . e($r['created_by_name'] ?? '') . '</span>' : e($r['device_name'] ?? 'Reloj') ?></td>
                <td class="small text-secondary" style="max-width:260px"><div class="text-truncate" title="<?= e($r['last_reason'] ?? $r['note']) ?>"><?= e($r['last_reason'] ?? $r['note'] ?? '') ?></div></td>
                <?php if ($canManage): ?>
                <td class="d-print-none">
                    <form method="post" action="<?= url('attendance/punches/' . $r['id'] . '/toggle') ?>" class="punch-toggle">
                        <?= csrf_field() ?><input type="hidden" name="reason">
                        <button class="btn btn-sm <?= $r['is_ignored'] ? 'btn-ghost-success' : 'btn-ghost-danger' ?>" title="<?= $r['is_ignored'] ? 'Restaurar' : 'Descartar' ?>"
                                data-msg="<?= $r['is_ignored'] ? 'Motivo para restaurar esta checada:' : 'Motivo para descartar esta checada (no se borra):' ?>">
                            <i class="ti <?= $r['is_ignored'] ? 'ti-arrow-back-up' : 'ti-ban' ?>"></i></button>
                    </form>
                </td>
                <?php endif; ?>
            </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="7"><div class="empty"><div class="empty-icon"><i class="ti ti-fingerprint-off empty-illus"></i></div><p class="empty-title">Sin checadas en el periodo</p></div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php ob_start(); ?>
<script>
document.querySelectorAll('.punch-toggle').forEach(function (f) {
    f.addEventListener('submit', function (e) {
        var why = window.prompt(f.querySelector('button').dataset.msg);
        if (!why || why.trim().length < 5) { e.preventDefault(); if (why !== null) alert('Escribe un motivo de al menos 5 caracteres.'); return; }
        f.querySelector('[name=reason]').value = why.trim();
    });
});
</script>
<?php $scripts = ob_get_clean(); ?>
