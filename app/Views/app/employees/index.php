<?php
use App\Core\Auth;
$canManage = Auth::can('manage');
$used = (int) $counts['active'];
$max  = (int) ($company['max_employees'] ?? 0);
$subtitle = $max ? "<span class='text-secondary'>{$used} de {$max} empleados de tu plan</span>" : '';
$actions = '<a href="' . url('employees/export') . '" class="btn btn-outline-secondary"><i class="ti ti-file-spreadsheet me-1"></i>Exportar</a>'
    . ($canManage ? '<a href="' . url('employees/new') . '" class="btn btn-primary"><i class="ti ti-user-plus me-1"></i>Nuevo empleado</a>' : '');
?>
<div class="card">
    <div class="card-header">
        <ul class="nav nav-tabs card-header-tabs">
            <li class="nav-item"><a class="nav-link<?= $tab === 'active' ? ' active' : '' ?>" href="?tab=active"><i class="ti ti-users me-1"></i>Activos <span class="badge bg-primary-lt ms-1"><?= (int) $counts['active'] ?></span></a></li>
            <li class="nav-item"><a class="nav-link<?= $tab === 'inactive' ? ' active' : '' ?>" href="?tab=inactive"><i class="ti ti-user-off me-1"></i>Bajas <span class="badge bg-secondary-lt ms-1"><?= (int) $counts['inactive'] ?></span></a></li>
            <li class="nav-item"><a class="nav-link<?= $tab === 'device' ? ' active' : '' ?>" href="?tab=device"><i class="ti ti-device-desktop-search me-1"></i>En el reloj sin alta</a></li>
        </ul>
        <?php if ($tab !== 'device'): ?>
        <div class="ms-auto input-icon" style="width:260px">
            <span class="input-icon-addon"><i class="ti ti-search"></i></span>
            <input type="search" class="form-control" placeholder="Buscar…" data-table-filter="#emp-table">
        </div>
        <?php endif; ?>
    </div>

<?php if ($tab === 'device'): ?>
    <form method="post" action="<?= url('employees/import-device') ?>">
        <?= csrf_field() ?>
        <div class="card-body border-bottom small text-secondary">
            <i class="ti ti-info-circle me-1"></i>Números que existen dentro de tus relojes o que ya están checando, pero que no están dados de alta en Attendio.
            Selecciónalos para darlos de alta de una vez; sus checadas anteriores quedan ligadas automáticamente.
        </div>
        <div class="table-responsive">
            <table class="table table-vcenter card-table">
                <thead><tr><th class="w-1"><input type="checkbox" class="form-check-input" onclick="document.querySelectorAll('.pin-check').forEach(c => c.checked = this.checked)"></th>
                    <th>Número</th><th>Nombre en el reloj</th><th>Checadas sin ligar</th><th>Última</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($unregistered as $u): ?>
                <tr>
                    <td><input type="checkbox" name="pins[]" value="<?= e($u['pin']) ?>" class="form-check-input pin-check"<?= $canManage ? '' : ' disabled' ?>></td>
                    <td class="fw-semibold font-monospace"><?= e($u['pin']) ?></td>
                    <td><input name="names[<?= e($u['pin']) ?>]" class="form-control form-control-sm" value="<?= e($u['name'] ?? '') ?>" placeholder="Nombre completo" style="max-width:260px"></td>
                    <td><?= (int) $u['punches'] ?: '<span class="text-secondary">0</span>' ?></td>
                    <td class="text-secondary"><?= $u['last_punch'] ? e(hace($u['last_punch'])) : '—' ?></td>
                    <td><?php if ($canManage): ?><a href="<?= url('employees/new?pin=' . urlencode($u['pin']) . '&name=' . urlencode((string) $u['name'])) ?>" class="btn btn-sm btn-ghost-primary">Alta completa</a><?php endif; ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$unregistered): ?>
                <tr><td colspan="6"><div class="empty"><div class="empty-icon"><i class="ti ti-circle-check empty-illus"></i></div>
                    <p class="empty-title">Todo en orden</p><p class="empty-subtitle text-secondary">Cada número de tus relojes corresponde a un empleado.</p></div></td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($unregistered && $canManage): ?>
        <div class="card-footer text-end"><button class="btn btn-primary"><i class="ti ti-user-plus me-1"></i>Dar de alta seleccionados</button></div>
        <?php endif; ?>
    </form>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover" id="emp-table">
            <thead><tr><th class="w-1">Núm.</th><th>Empleado</th><th>Sucursal / Depto.</th><th>Horario</th><th>Biometría</th><th>Última checada</th><th class="w-1"></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): $name = trim($r['first_name'] . ' ' . $r['last_name']); ?>
            <tr>
                <td><span class="badge bg-secondary-lt font-monospace fs-5"><?= e($r['pin']) ?></span></td>
                <td>
                    <a href="<?= url('employees/' . $r['id']) ?>" class="d-flex align-items-center text-reset">
                        <span class="avatar avatar-sm me-2 bg-<?= avatar_color($name) ?>-lt"><?= e(iniciales($name)) ?></span>
                        <div><div class="fw-medium"><?= e($name) ?></div><div class="small text-secondary"><?= e($r['position'] ?? '') ?></div></div>
                    </a>
                </td>
                <td><div><?= e($r['branch_name'] ?? '—') ?></div><div class="small text-secondary"><?= e($r['department_name'] ?? '') ?></div></td>
                <td class="small"><?= e($r['shift_name'] ?? 'Predeterminado') ?></td>
                <td>
                    <?php if (!$deviceCount): ?><span class="text-secondary small">—</span>
                    <?php elseif (!$r['on_devices']): ?><span class="badge bg-yellow-lt" title="Aún no se confirma en el reloj"><i class="ti ti-clock me-1"></i>Pendiente</span>
                    <?php else: ?>
                        <span class="badge <?= $r['has_face'] ? 'bg-teal-lt' : 'bg-secondary-lt opacity-50' ?>" title="Rostro"><i class="ti ti-face-id"></i></span>
                        <span class="badge <?= $r['has_fp'] ? 'bg-teal-lt' : 'bg-secondary-lt opacity-50' ?>" title="Huella"><i class="ti ti-fingerprint"></i></span>
                    <?php endif; ?>
                </td>
                <td class="text-secondary small"><?= $r['last_punch'] ? e(fecha_corta($r['last_punch'])) . ' ' . hora($r['last_punch']) : '—' ?></td>
                <td class="text-nowrap">
                    <?php if ($canManage): ?>
                    <a href="<?= url('employees/' . $r['id'] . '/edit') ?>" class="btn btn-sm btn-ghost-secondary" title="Editar"><i class="ti ti-pencil"></i></a>
                    <form method="post" action="<?= url('employees/' . $r['id'] . '/toggle') ?>" class="d-inline"
                          data-confirm="<?= $r['active'] ? '¿Dar de baja a ' . e($name) . '? Se quitará de los relojes.' : '¿Reactivar a ' . e($name) . '?' ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm <?= $r['active'] ? 'btn-ghost-danger' : 'btn-ghost-success' ?>" title="<?= $r['active'] ? 'Dar de baja' : 'Reactivar' ?>"><i class="ti <?= $r['active'] ? 'ti-user-minus' : 'ti-user-check' ?>"></i></button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
            <tr><td colspan="7"><div class="empty"><div class="empty-icon"><i class="ti ti-users empty-illus"></i></div>
                <p class="empty-title"><?= $tab === 'active' ? 'Aún no hay empleados' : 'Sin bajas' ?></p>
                <?php if ($tab === 'active' && $canManage): ?><p class="empty-subtitle text-secondary">Da de alta a tu personal: cada uno recibe un número que se envía al reloj para registrar su rostro o huella.</p>
                <div class="empty-action"><a href="<?= url('employees/new') ?>" class="btn btn-primary"><i class="ti ti-user-plus me-1"></i>Nuevo empleado</a></div><?php endif; ?>
            </div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
</div>
