<?php
use App\Core\Auth;
use App\Services\Attendance;
$canManage = Auth::can('manage');
$colors = ['vacation' => 'teal', 'sick' => 'red', 'paid_leave' => 'blue', 'unpaid_leave' => 'orange', 'holiday' => 'purple', 'justified' => 'green', 'remote' => 'azure'];
?>
<div class="row row-cards">
    <?php if ($canManage): ?>
    <div class="col-lg-4">
        <form method="post" action="<?= url('attendance/incidents') ?>" class="card">
            <?= csrf_field() ?>
            <div class="card-header"><h3 class="card-title"><i class="ti ti-calendar-plus me-2 text-primary"></i>Registrar incidencia</h3></div>
            <div class="card-body">
                <div class="mb-3"><label class="form-label">Tipo</label>
                    <select name="type" class="form-select" required>
                        <?php foreach (Attendance::INCIDENTS as $k => $l): ?><option value="<?= $k ?>"><?= $l ?></option><?php endforeach; ?></select></div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label">Desde</label><input type="date" name="date_from" class="form-control" required></div>
                    <div class="col-6"><label class="form-label">Hasta</label><input type="date" name="date_to" class="form-control"></div>
                </div>
                <div class="mb-2"><label class="form-label">Empleados</label>
                    <select name="employee_ids[]" class="form-select" multiple size="7">
                        <?php foreach ($employees as $e): ?><option value="<?= $e['id'] ?>">#<?= e($e['pin']) ?> · <?= e($e['name']) ?></option><?php endforeach; ?></select>
                    <div class="form-hint">Ctrl/Cmd + clic para elegir varios.</div></div>
                <label class="form-check mb-3"><input type="checkbox" name="all" value="1" class="form-check-input"><span class="form-check-label">Todos los empleados activos (p. ej. día festivo)</span></label>
                <div class="mb-3"><label class="form-label">Nota</label><input name="note" class="form-control" placeholder="Folio de incapacidad, motivo…"></div>
                <button class="btn btn-primary w-100">Guardar</button>
            </div>
        </form>
    </div>
    <?php endif; ?>
    <div class="<?= $canManage ? 'col-lg-8' : 'col-12' ?>">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Registradas</h3></div>
            <div class="table-responsive">
                <table class="table table-vcenter card-table">
                    <thead><tr><th>Empleado</th><th>Tipo</th><th>Periodo</th><th>Nota</th><th class="w-1"></th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): $days = (int) ((strtotime($r['date_to']) - strtotime($r['date_from'])) / 86400) + 1; ?>
                    <tr>
                        <td><a href="<?= url('employees/' . $r['employee_id']) ?>" class="text-reset"><?= e($r['employee_name']) ?></a> <span class="small text-secondary">#<?= e($r['pin']) ?></span></td>
                        <td><span class="badge bg-<?= $colors[$r['type']] ?? 'secondary' ?>-lt"><?= e(Attendance::INCIDENTS[$r['type']] ?? $r['type']) ?></span></td>
                        <td class="small"><?= e(fecha_corta($r['date_from'])) ?><?= $days > 1 ? ' – ' . e(fecha_corta($r['date_to'])) . " <span class='text-secondary'>({$days} días)</span>" : '' ?></td>
                        <td class="small text-secondary"><?= e($r['note'] ?? '') ?><div><?= e($r['created_by'] ?? '') ?></div></td>
                        <td><?php if ($canManage): ?>
                            <form method="post" action="<?= url('attendance/incidents/' . $r['id'] . '/delete') ?>" data-confirm="¿Eliminar esta incidencia?">
                                <?= csrf_field() ?><button class="btn btn-sm btn-ghost-danger"><i class="ti ti-trash"></i></button></form>
                        <?php endif; ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$rows): ?><tr><td colspan="5"><div class="empty"><div class="empty-icon"><i class="ti ti-calendar-event empty-illus"></i></div><p class="empty-title">Sin incidencias</p>
                        <p class="empty-subtitle text-secondary">Las incidencias justifican ausencias: no cuentan como falta en reportes.</p></div></td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
