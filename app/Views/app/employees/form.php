<?php
$e = $emp ?? [];
$val = static function (string $k, string $d = '') use ($e, $prefill): string {
    if (isset($_SESSION['_old'][$k])) return e($_SESSION['_old'][$k]);
    if ($e) return e($e[$k] ?? $d);
    return e(($prefill[$k] ?? '') !== '' ? $prefill[$k] : $d);
};
$sel = static fn(string $k, $id) => (string) ($_SESSION['_old'][$k] ?? ($e[$k] ?? '')) === (string) $id ? ' selected' : '';
?>
<form method="post" action="<?= url($emp ? 'employees/' . $emp['id'] : 'employees') ?>" autocomplete="off">
<?= csrf_field() ?>
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-id me-2 text-primary"></i>Datos del empleado</h3></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label required">Número en el reloj</label>
                        <input name="pin" class="form-control form-control-lg font-monospace fw-bold text-center" value="<?= $val('pin', $nextPin) ?>" inputmode="numeric" required>
                        <div class="form-hint">Con este número checa.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label required">Nombre(s)</label>
                        <input name="first_name" class="form-control form-control-lg" value="<?= $val('first_name') ?>" required autofocus>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label">Apellidos</label>
                        <input name="last_name" class="form-control form-control-lg" value="<?= $val('last_name') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">CURP</label>
                        <input name="curp" class="form-control font-monospace text-uppercase" value="<?= $val('curp') ?>" maxlength="18" placeholder="18 caracteres">
                        <div class="form-hint">Requerida en el registro electrónico de la jornada (STPS).</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Puesto o categoría</label>
                        <input name="position" class="form-control" value="<?= $val('position') ?>" placeholder="Ej. Cajero, Ayudante general">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Modalidad de trabajo</label>
                        <?php $wm = $_SESSION['_old']['work_mode'] ?? ($e['work_mode'] ?? 'onsite'); ?>
                        <div class="form-selectgroup w-100">
                            <?php foreach (['onsite' => ['Presencial', 'ti-building'], 'hybrid' => ['Híbrida', 'ti-arrows-exchange'], 'remote' => ['Teletrabajo', 'ti-home']] as $k => [$l, $i]): ?>
                            <label class="form-selectgroup-item flex-fill"><input type="radio" name="work_mode" value="<?= $k ?>" class="form-selectgroup-input"<?= $wm === $k ? ' checked' : '' ?>><span class="form-selectgroup-label"><i class="ti <?= $i ?> me-1"></i><?= $l ?></span></label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Fecha de ingreso</label>
                        <input type="date" name="hire_date" class="form-control" value="<?= $val('hire_date') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Tarjeta (RFID)</label>
                        <input name="card_number" class="form-control font-monospace" value="<?= $val('card_number') ?>" inputmode="numeric">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Correo</label>
                        <input type="email" name="email" class="form-control" value="<?= $val('email') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Teléfono</label>
                        <input name="phone" class="form-control" value="<?= $val('phone') ?>">
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-building-store me-2 text-teal"></i>Ubicación y horario</h3></div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Sucursal</label>
                    <select name="branch_id" class="form-select"><option value="">—</option>
                        <?php foreach ($branches as $b): ?><option value="<?= $b['id'] ?>"<?= $sel('branch_id', $b['id']) ?: (!$e && !isset($_SESSION['_old']) && count($branches) === 1 ? ' selected' : '') ?>><?= e($b['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Departamento</label>
                    <select name="department_id" class="form-select"><option value="">—</option>
                        <?php foreach ($departments as $d): ?><option value="<?= $d['id'] ?>"<?= $sel('department_id', $d['id']) ?>><?= e($d['name']) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label">Horario</label>
                    <select name="shift_id" class="form-select">
                        <option value="">Usar el predeterminado</option>
                        <?php foreach ($shifts as $s): ?>
                        <option value="<?= $s['id'] ?>"<?= $sel('shift_id', $s['id']) ?>><?= e($s['name']) ?> · <?= substr($s['start_time'], 0, 5) ?>–<?= substr($s['end_time'], 0, 5) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-hint">Define retardos, faltas y horas extra. <a href="<?= url('settings#shifts') ?>">Administrar horarios</a></div>
                </div>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-shield-lock me-2 text-purple"></i>Datos biométricos</h3></div>
            <div class="card-body">
                <?php $consent = isset($_SESSION['_old']) ? !empty($_SESSION['_old']['biometric_consent']) : !empty($e['biometric_consent_at']); ?>
                <label class="form-check form-switch">
                    <input type="checkbox" name="biometric_consent" value="1" class="form-check-input"<?= $consent ? ' checked' : '' ?>>
                    <span class="form-check-label">Aceptó el aviso de privacidad para usar rostro o huella</span>
                </label>
                <?php if (!empty($e['biometric_consent_at'])): ?><div class="small text-secondary">Desde el <?= e(fecha_corta($e['biometric_consent_at'])) ?></div><?php endif; ?>
                <div class="form-hint mt-2">Los biométricos son opcionales. Sin consentimiento, el empleado puede checar con tarjeta o contraseña en el reloj.</div>
            </div>
        </div>
        <div class="card">
            <div class="card-body">
                <button class="btn btn-primary w-100 btn-lg"><i class="ti ti-device-floppy me-1"></i><?= $emp ? 'Guardar cambios' : 'Dar de alta' ?></button>
                <?php if (!$emp): ?>
                <button name="another" value="1" class="btn btn-outline-primary w-100 mt-2"><i class="ti ti-plus me-1"></i>Guardar y agregar otro</button>
                <?php endif; ?>
                <a href="<?= url($emp ? 'employees/' . $emp['id'] : 'employees') ?>" class="btn btn-link w-100 mt-1">Cancelar</a>
                <div class="small text-secondary mt-2"><i class="ti ti-refresh me-1"></i>Al guardar, el empleado se envía automáticamente a todos los relojes de la empresa.</div>
            </div>
        </div>
    </div>
</div>
</form>
<?php clear_old(); ?>
