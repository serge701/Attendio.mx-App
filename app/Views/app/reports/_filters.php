<?php
$base = $tab === 'summary' ? 'reports' : 'reports/timesheet';
$q = http_build_query(array_filter(['range' => $range, 'from' => $range === 'custom' ? $from : null, 'to' => $range === 'custom' ? $to : null,
    'branch' => $f['branch_id'] ?: null, 'department' => $f['department_id'] ?: null, 'employee' => $f['employee_id'] ?: null, 'inactive' => $f['include_inactive'] ? 1 : null]));
?>
<div class="d-flex flex-wrap align-items-center mb-3 gap-2 d-print-none">
    <ul class="nav nav-pills">
        <li class="nav-item"><a class="nav-link<?= $tab === 'summary' ? ' active' : '' ?>" href="<?= url('reports?' . $q) ?>"><i class="ti ti-table me-1"></i>Resumen</a></li>
        <li class="nav-item"><a class="nav-link<?= $tab === 'timesheet' ? ' active' : '' ?>" href="<?= url('reports/timesheet?' . $q) ?>"><i class="ti ti-calendar-time me-1"></i>Tarjeta de tiempos</a></li>
    </ul>
    <div class="ms-auto btn-list">
        <a href="<?= url($base . '?' . $q . '&export=csv') ?>" class="btn btn-outline-secondary"><i class="ti ti-file-spreadsheet me-1"></i>CSV</a>
        <a href="<?= url($base . '?' . $q . '&export=json') ?>" class="btn btn-outline-secondary"><i class="ti ti-braces me-1"></i>JSON</a>
        <a href="#" onclick="window.print();return false" class="btn btn-outline-secondary"><i class="ti ti-file-type-pdf me-1"></i>PDF</a>
    </div>
</div>
<form method="get" class="card mb-3 d-print-none">
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-2"><label class="form-label small">Periodo</label>
            <select name="range" class="form-select" onchange="document.getElementById('custom-dates').classList.toggle('d-none', this.value !== 'custom'); if (this.value !== 'custom') this.form.submit();">
                <?php foreach ($ranges as $k => $l): ?><option value="<?= $k ?>"<?= selected($range, $k) ?>><?= $l ?></option><?php endforeach; ?></select></div>
        <div class="col-md-3 <?= $range === 'custom' ? '' : 'd-none' ?>" id="custom-dates">
            <label class="form-label small">Fechas (máx. 3 meses)</label>
            <div class="input-group"><input type="date" name="from" value="<?= e($from) ?>" class="form-control"><input type="date" name="to" value="<?= e($to) ?>" class="form-control"></div></div>
        <div class="col-md-2"><label class="form-label small">Sucursal</label>
            <select name="branch" class="form-select"><option value="">Todas</option>
                <?php foreach ($branches as $b): ?><option value="<?= $b['id'] ?>"<?= selected($f['branch_id'], $b['id']) ?>><?= e($b['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label small">Departamento</label>
            <select name="department" class="form-select"><option value="">Todos</option>
                <?php foreach ($departments as $d): ?><option value="<?= $d['id'] ?>"<?= selected($f['department_id'], $d['id']) ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label small">Empleado</label>
            <select name="employee" class="form-select"><option value="">Todos</option>
                <?php foreach ($employees as $e): ?><option value="<?= $e['id'] ?>"<?= selected($f['employee_id'], $e['id']) ?>>#<?= e($e['pin']) ?> <?= e($e['name']) ?></option><?php endforeach; ?></select></div>
        <div class="col-auto"><label class="form-check mb-2"><input type="checkbox" name="inactive" value="1" class="form-check-input"<?= $f['include_inactive'] ? ' checked' : '' ?>><span class="form-check-label small">Incluir bajas</span></label></div>
        <div class="col-auto"><button class="btn btn-primary"><i class="ti ti-filter me-1"></i>Aplicar</button></div>
    </div>
</form>
<!-- Encabezado para impresión / PDF -->
<div class="d-none d-print-block mb-3">
    <div class="d-flex align-items-center">
        <img src="<?= asset('app/img/logo_b.png') ?>" style="height:60px" alt="">
        <div class="ms-3">
            <div class="h3 m-0"><?= e($company['legal_name'] ?: $company['name']) ?></div>
            <div class="small">RFC: <?= e($company['tax_id'] ?: '—') ?> · Registro patronal: <?= e($company['employer_registration'] ?: '—') ?></div>
            <div class="small">Periodo: <?= e(fecha_corta($from)) ?> al <?= e(fecha_corta($to)) ?> · Generado <?= date('d/m/Y H:i') ?></div>
        </div>
    </div>
</div>
