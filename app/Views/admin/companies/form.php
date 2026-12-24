<?php
$isNew = $company === null;
$c = $company ?? [];
$v = static fn(string $k, $d = '') => $isNew ? old($k, $d) : e($c[$k] ?? $d);
$action = $isNew ? url('admin/companies') : url('admin/companies/' . $c['id']);
?>
<form method="post" action="<?= $action ?>" autocomplete="off">
<?= csrf_field() ?>
<div class="row g-4">
    <div class="col-lg-8">
        <!-- 1. Datos de la empresa -->
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title"><span class="badge bg-primary text-white me-2">1</span>Datos de la empresa</h3>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label required">Nombre comercial</label>
                        <input name="name" class="form-control" value="<?= $v('name') ?>" placeholder="Ej. Panadería La Espiga" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Razón social</label>
                        <input name="legal_name" class="form-control" value="<?= $v('legal_name') ?>" placeholder="La Espiga S.A. de C.V.">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">RFC</label>
                        <input name="tax_id" class="form-control text-uppercase" value="<?= $v('tax_id') ?>" maxlength="13">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Registro patronal</label>
                        <input name="employer_registration" class="form-control text-uppercase" value="<?= $v('employer_registration') ?>" maxlength="20">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Correo de la empresa</label>
                        <input type="email" name="email" class="form-control" value="<?= $v('email') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Teléfono</label>
                        <input name="phone" class="form-control" value="<?= $v('phone') ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Dirección</label>
                        <input name="address" class="form-control" value="<?= $v('address') ?>">
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Zona horaria</label>
                        <select name="timezone" class="form-select">
                            <?php foreach ($timezones as $tz => $label): ?>
                            <option value="<?= e($tz) ?>"<?= selected($c['timezone'] ?? ($_SESSION['_old']['timezone'] ?? 'America/Mexico_City'), $tz) ?>><?= e($label) ?> — <?= e($tz) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-hint">El reloj checador ajusta su hora con esta zona.</div>
                    </div>
                    <?php if (!$isNew): ?>
                    <div class="col-md-4">
                        <label class="form-label">Contacto</label>
                        <input name="contact_name" class="form-control" value="<?= $v('contact_name') ?>">
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($isNew): ?>
        <!-- 2. Responsable -->
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title"><span class="badge bg-primary text-white me-2">2</span>Usuario propietario</h3>
                <div class="card-subtitle ms-2 text-secondary">Con este acceso el cliente entra a su panel</div>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label required">Nombre del responsable</label>
                        <input name="owner_name" class="form-control" value="<?= old('owner_name') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Correo del responsable</label>
                        <input type="email" name="owner_email" class="form-control" value="<?= old('owner_email') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required">Usuario</label>
                        <div class="input-icon">
                            <span class="input-icon-addon"><i class="ti ti-at"></i></span>
                            <input name="owner_username" class="form-control" value="<?= old('owner_username') ?>" placeholder="laespiga" required>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Contraseña</label>
                        <input type="text" name="owner_password" class="form-control" placeholder="Vacío = se genera una segura">
                        <div class="form-hint">Se mostrará una sola vez al guardar.</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. Instalación -->
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="card-title"><span class="badge bg-primary text-white me-2">3</span>Instalación</h3>
                <div class="card-subtitle ms-2 text-secondary">Opcional: también se puede asociar el reloj después</div>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Nombre de la sucursal principal</label>
                        <input name="branch_name" class="form-control" value="<?= old('branch_name', 'Matriz') ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Número de serie del reloj (SN)</label>
                        <input name="device_sn" class="form-control font-monospace text-uppercase" value="<?= old('device_sn') ?>" list="unassigned-sns" placeholder="Ej. CQZ7232460123">
                        <datalist id="unassigned-sns">
                            <?php foreach ($unassigned as $u): ?><option value="<?= e($u['sn']) ?>"><?= e($u['ip'] ?? '') ?> · <?= e(hace($u['last_seen_at'])) ?></option><?php endforeach; ?>
                        </datalist>
                        <div class="form-hint">
                            <?= $unassigned ? count($unassigned) . ' reloj(es) conectados esperando empresa: aparecen al escribir.' : 'Viene en la etiqueta del reloj o en Menú › Info. del sistema.' ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <label class="form-label">Notas internas</label>
                <textarea name="notes" class="form-control" rows="2" placeholder="Solo visibles para Attendio"><?= $v('notes') ?></textarea>
            </div>
        </div>
    </div>

    <!-- Plan -->
    <div class="col-lg-4">
        <div class="card position-sticky" style="top:1rem">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-stack-2 me-2 text-primary"></i>Suscripción</h3></div>
            <div class="card-body">
                <div class="form-selectgroup form-selectgroup-boxes d-flex flex-column mb-3">
                    <?php foreach ($plans as $i => $pl): ?>
                    <label class="form-selectgroup-item flex-fill">
                        <input type="radio" name="plan_id" value="<?= $pl['id'] ?>" class="form-selectgroup-input"
                            <?= ($isNew ? ($_SESSION['_old']['plan_id'] ?? $plans[0]['id']) : $c['plan_id']) == $pl['id'] ? 'checked' : '' ?>>
                        <div class="form-selectgroup-label d-flex align-items-center p-3">
                            <div class="me-3"><span class="form-selectgroup-check"></span></div>
                            <div class="flex-fill">
                                <div class="fw-semibold"><?= e($pl['name']) ?></div>
                                <div class="small text-secondary"><?= (int) $pl['max_employees'] ?> empleados · <?= (int) $pl['max_devices'] ?> reloj<?= $pl['max_devices'] > 1 ? 'es' : '' ?></div>
                            </div>
                            <div class="fw-bold"><?= dinero($pl['price_monthly']) ?></div>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>

                <?php if ($isNew): ?>
                <label class="form-label">Inicio</label>
                <div class="form-selectgroup w-100 mb-3">
                    <label class="form-selectgroup-item flex-fill"><input type="radio" name="status" value="trial" class="form-selectgroup-input" checked><span class="form-selectgroup-label"><i class="ti ti-gift me-1"></i>Prueba</span></label>
                    <label class="form-selectgroup-item flex-fill"><input type="radio" name="status" value="active" class="form-selectgroup-input"><span class="form-selectgroup-label"><i class="ti ti-credit-card me-1"></i>Activa</span></label>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label">Días de prueba</label><input type="number" name="trial_days" class="form-control" value="<?= old('trial_days', '14') ?>" min="1" max="90"></div>
                    <div class="col-6"><label class="form-label">Día de cobro</label><input type="number" name="billing_day" class="form-control" value="<?= old('billing_day', (string) min(28, (int) date('j'))) ?>" min="1" max="28"></div>
                </div>
                <?php else: ?>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label">Fin de prueba</label><input type="date" name="trial_ends_at" class="form-control" value="<?= e($c['trial_ends_at'] ?? '') ?>"></div>
                    <div class="col-6"><label class="form-label">Día de cobro</label><input type="number" name="billing_day" class="form-control" value="<?= (int) $c['billing_day'] ?>" min="1" max="28"></div>
                </div>
                <?php endif; ?>

                <button class="btn btn-primary w-100 btn-lg"><i class="ti ti-device-floppy me-1"></i><?= $isNew ? 'Dar de alta empresa' : 'Guardar cambios' ?></button>
                <a href="<?= url($isNew ? 'admin/companies' : 'admin/companies/' . $c['id']) ?>" class="btn btn-link w-100 mt-1">Cancelar</a>
                <?php if ($isNew): ?>
                <div class="small text-secondary mt-2"><i class="ti ti-info-circle me-1"></i>Se crean automáticamente: sucursal principal, departamento «General» y horario de 8:00 a 17:00 (L-V).</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</form>
<?php clear_old(); ?>
