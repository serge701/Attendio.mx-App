<?php
$c = $company;
$maxWeekly = (int) \App\Core\Config::get('labor.max_weekly_hours', 46);
$weeklyHours = static function (array $s): float {
    $start = strtotime('2000-01-01 ' . $s['start_time']);
    $end = strtotime('2000-01-01 ' . $s['end_time']);
    if ($end <= $start) $end += 86400;
    return round(($end - $start) / 3600 * count(explode(',', $s['work_days'])), 1);
};
?>
<div class="row g-4">
    <div class="col-lg-3">
        <div class="card position-sticky" style="top:1rem">
            <div class="list-group list-group-flush">
                <a href="#company" class="list-group-item list-group-item-action"><i class="ti ti-building me-2"></i>Empresa</a>
                <a href="#privacy" class="list-group-item list-group-item-action"><i class="ti ti-shield-lock me-2"></i>Aviso de privacidad</a>
                <a href="#shifts" class="list-group-item list-group-item-action"><i class="ti ti-clock-cog me-2"></i>Horarios</a>
                <a href="#branches" class="list-group-item list-group-item-action"><i class="ti ti-building-store me-2"></i>Sucursales</a>
                <a href="#departments" class="list-group-item list-group-item-action"><i class="ti ti-sitemap me-2"></i>Departamentos</a>
            </div>
            <div class="card-body border-top small text-secondary">
                Plan <strong><?= e($c['plan_name'] ?? '—') ?></strong>: <?= (int) $c['max_employees'] ?> empleados · <?= (int) $c['max_devices'] ?> relojes.
            </div>
        </div>
    </div>
    <div class="col-lg-9">
        <form method="post" action="<?= url('settings/company') ?>" class="card mb-4" id="company">
            <?= csrf_field() ?>
            <div class="card-header"><h3 class="card-title">Datos de la empresa</h3><div class="card-subtitle ms-2 text-secondary">Aparecen en el registro de jornada</div></div>
            <div class="card-body row g-3">
                <div class="col-md-6"><label class="form-label required">Nombre comercial</label><input name="name" class="form-control" value="<?= e($c['name']) ?>" required></div>
                <div class="col-md-6"><label class="form-label">Razón social</label><input name="legal_name" class="form-control" value="<?= e($c['legal_name']) ?>"></div>
                <div class="col-md-4"><label class="form-label">RFC</label><input name="tax_id" class="form-control text-uppercase" value="<?= e($c['tax_id']) ?>" maxlength="13"></div>
                <div class="col-md-4"><label class="form-label">Registro patronal</label><input name="employer_registration" class="form-control text-uppercase" value="<?= e($c['employer_registration']) ?>" maxlength="20"></div>
                <div class="col-md-4"><label class="form-label">Contacto</label><input name="contact_name" class="form-control" value="<?= e($c['contact_name']) ?>"></div>
                <div class="col-md-4"><label class="form-label">Correo</label><input type="email" name="email" class="form-control" value="<?= e($c['email']) ?>"></div>
                <div class="col-md-4"><label class="form-label">Teléfono</label><input name="phone" class="form-control" value="<?= e($c['phone']) ?>"></div>
                <div class="col-md-4"><label class="form-label">Zona horaria</label>
                    <select name="timezone" class="form-select"><?php foreach ($timezones as $tz => $l): ?><option value="<?= e($tz) ?>"<?= selected($c['timezone'], $tz) ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
                <div class="col-12"><label class="form-label">Dirección</label><input name="address" class="form-control" value="<?= e($c['address']) ?>"></div>
                <div class="col-12" id="privacy">
                    <label class="form-label">Aviso de privacidad para datos biométricos</label>
                    <textarea name="privacy_notice" class="form-control" rows="4" placeholder="Texto que se da a conocer al trabajador antes de registrar su rostro o huella…"><?= e($c['privacy_notice']) ?></textarea>
                    <div class="form-hint">Los biométricos solo pueden usarse si son estrictamente necesarios, con aviso de privacidad previo y protección de datos sensibles. Registra el consentimiento en la ficha de cada empleado.</div>
                </div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Guardar</button></div>
        </form>

        <!-- Horarios -->
        <div class="card mb-4" id="shifts">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-clock-cog me-2 text-primary"></i>Horarios</h3></div>
            <div class="card-body small text-secondary border-bottom">Definen retardos, faltas y horas extra. Desde 2027 la jornada ordinaria máxima es de <?= $maxWeekly ?> horas semanales.</div>
            <div class="list-group list-group-flush">
                <?php foreach ($shifts as $s): $wh = $weeklyHours($s); $days = array_map('intval', explode(',', $s['work_days'])); ?>
                <div class="list-group-item">
                    <form method="post" action="<?= url('settings/shifts/' . $s['id']) ?>" class="row g-2 align-items-end">
                        <?= csrf_field() ?>
                        <div class="col-md-3"><label class="form-label small">Nombre <?= $s['is_default'] ? '<span class="badge bg-primary-lt">Predeterminado</span>' : '' ?></label><input name="name" class="form-control form-control-sm" value="<?= e($s['name']) ?>"></div>
                        <div class="col-6 col-md-2"><label class="form-label small">Entrada</label><input type="time" name="start_time" class="form-control form-control-sm" value="<?= substr($s['start_time'], 0, 5) ?>"></div>
                        <div class="col-6 col-md-2"><label class="form-label small">Salida</label><input type="time" name="end_time" class="form-control form-control-sm" value="<?= substr($s['end_time'], 0, 5) ?>"></div>
                        <div class="col-md-1"><label class="form-label small">Tolerancia</label><input type="number" name="tolerance_minutes" class="form-control form-control-sm" value="<?= (int) $s['tolerance_minutes'] ?>" min="0" max="120"></div>
                        <div class="col-md-4">
                            <label class="form-label small">Días laborales</label>
                            <div class="btn-group btn-group-sm w-100" role="group">
                                <?php foreach (DIAS as $n => $l): ?>
                                <input type="checkbox" class="btn-check" name="work_days[]" value="<?= $n ?>" id="d<?= $s['id'] . $n ?>"<?= in_array($n, $days, true) ? ' checked' : '' ?>>
                                <label class="btn btn-outline-primary px-1" for="d<?= $s['id'] . $n ?>"><?= mb_substr($l, 0, 2) ?></label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="col-12 d-flex align-items-center gap-2 small">
                            <span class="<?= $wh > $maxWeekly ? 'text-danger fw-semibold' : 'text-secondary' ?>"><i class="ti ti-clock me-1"></i><?= $wh ?> h/semana<?= $wh > $maxWeekly ? " (supera {$maxWeekly} h)" : '' ?></span>
                            <span class="text-secondary">· <?= (int) $s['employees'] ?> empleados</span>
                            <?php if (!$s['is_default']): ?><label class="form-check form-check-inline m-0 ms-2"><input type="checkbox" name="is_default" value="1" class="form-check-input"><span class="form-check-label">Hacer predeterminado</span></label><?php endif; ?>
                            <button class="btn btn-sm btn-primary ms-auto">Guardar</button>
                            <?php if (!$s['is_default']): ?><button form="del-shift-<?= $s['id'] ?>" class="btn btn-sm btn-ghost-danger"><i class="ti ti-trash"></i></button><?php endif; ?>
                        </div>
                    </form>
                    <form id="del-shift-<?= $s['id'] ?>" method="post" action="<?= url('settings/shifts/' . $s['id'] . '/delete') ?>" data-confirm="¿Eliminar este horario?"><?= csrf_field() ?></form>
                </div>
                <?php endforeach; ?>
            </div>
            <form method="post" action="<?= url('settings/shifts') ?>" class="card-footer row g-2 align-items-end">
                <?= csrf_field() ?>
                <div class="col-md-3"><label class="form-label small">Nuevo horario</label><input name="name" class="form-control form-control-sm" placeholder="Ej. Turno vespertino" required></div>
                <div class="col-6 col-md-2"><label class="form-label small">Entrada</label><input type="time" name="start_time" class="form-control form-control-sm" value="14:00"></div>
                <div class="col-6 col-md-2"><label class="form-label small">Salida</label><input type="time" name="end_time" class="form-control form-control-sm" value="22:00"></div>
                <div class="col-md-1"><label class="form-label small">Tol.</label><input type="number" name="tolerance_minutes" class="form-control form-control-sm" value="10"></div>
                <div class="col-md-3">
                    <div class="btn-group btn-group-sm w-100">
                        <?php foreach (DIAS as $n => $l): ?><input type="checkbox" class="btn-check" name="work_days[]" value="<?= $n ?>" id="nd<?= $n ?>"<?= $n <= 5 ? ' checked' : '' ?>><label class="btn btn-outline-primary px-1" for="nd<?= $n ?>"><?= mb_substr($l, 0, 2) ?></label><?php endforeach; ?>
                    </div>
                </div>
                <div class="col-md-1"><button class="btn btn-sm btn-outline-primary w-100"><i class="ti ti-plus"></i></button></div>
            </form>
        </div>

        <!-- Sucursales y departamentos -->
        <div class="row g-4">
            <?php foreach ([['branches', 'Sucursales', 'ti-building-store', $branches], ['departments', 'Departamentos', 'ti-sitemap', $departments]] as [$type, $label, $icon, $items]): ?>
            <div class="col-md-6" id="<?= $type ?>">
                <div class="card h-100">
                    <div class="card-header"><h3 class="card-title"><i class="ti <?= $icon ?> me-2 text-teal"></i><?= $label ?></h3></div>
                    <div class="list-group list-group-flush">
                        <?php foreach ($items as $it): ?>
                        <div class="list-group-item">
                            <form method="post" action="<?= url("settings/$type/" . $it['id']) ?>" class="d-flex gap-2 align-items-center">
                                <?= csrf_field() ?>
                                <input name="name" class="form-control form-control-sm" value="<?= e($it['name']) ?>">
                                <?php if ($type === 'branches'): ?><input name="address" class="form-control form-control-sm" value="<?= e($it['address']) ?>" placeholder="Dirección"><?php endif; ?>
                                <span class="badge bg-secondary-lt" title="Empleados"><?= (int) $it['employees'] ?></span>
                                <button class="btn btn-sm btn-ghost-primary"><i class="ti ti-check"></i></button>
                                <button form="del-<?= $type . $it['id'] ?>" class="btn btn-sm btn-ghost-danger"><i class="ti ti-trash"></i></button>
                            </form>
                            <form id="del-<?= $type . $it['id'] ?>" method="post" action="<?= url("settings/$type/" . $it['id'] . '/delete') ?>" data-confirm="¿Eliminar?"><?= csrf_field() ?></form>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <form method="post" action="<?= url("settings/$type") ?>" class="card-footer d-flex gap-2">
                        <?= csrf_field() ?>
                        <input name="name" class="form-control form-control-sm" placeholder="Agregar…" required>
                        <button class="btn btn-sm btn-outline-primary"><i class="ti ti-plus"></i></button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
