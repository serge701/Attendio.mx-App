<?php
use App\Core\Auth;
$actions = '<a href="#" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-user"><i class="ti ti-user-plus me-1"></i>Nuevo usuario</a>';
$roleHelp = ['owner' => 'Todo, incluidos usuarios', 'admin' => 'Empleados, relojes, correcciones y configuración', 'viewer' => 'Solo consulta de asistencia y reportes'];
?>
<div class="alert alert-info"><i class="ti ti-info-circle me-1"></i>Los usuarios entran al panel. Los <a href="<?= url('employees') ?>">empleados</a> que checan en el reloj no necesitan usuario.</div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead><tr><th>Usuario</th><th>Rol</th><th>Último acceso</th><th>Estado</th><th class="w-1"></th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
            <tr class="<?= $u['active'] ? '' : 'opacity-50' ?>">
                <td><div class="d-flex align-items-center"><span class="avatar avatar-sm me-2 bg-<?= avatar_color($u['name']) ?>-lt"><?= e(iniciales($u['name'])) ?></span>
                    <div><div class="fw-medium"><?= e($u['name']) ?><?= (int) $u['id'] === Auth::id() ? ' <span class="badge bg-primary-lt">tú</span>' : '' ?></div><div class="small text-secondary"><?= e($u['username']) ?><?= $u['email'] ? ' · ' . e($u['email']) : '' ?></div></div></div></td>
                <td><span class="badge bg-<?= ['owner' => 'purple', 'admin' => 'blue', 'viewer' => 'secondary'][$u['role']] ?? 'secondary' ?>-lt"><?= e(Auth::ROLES[$u['role']] ?? $u['role']) ?></span></td>
                <td class="text-secondary small"><?= $u['last_login_at'] ? e(hace($u['last_login_at'])) : 'Nunca' ?></td>
                <td><?= $u['active'] ? '<span class="badge bg-green-lt">Activo</span>' : '<span class="badge bg-secondary-lt">Inactivo</span>' ?></td>
                <td class="text-nowrap">
                    <a href="#" class="btn btn-sm btn-ghost-secondary" data-bs-toggle="collapse" data-bs-target="#edit-<?= $u['id'] ?>"><i class="ti ti-pencil"></i></a>
                    <?php if ((int) $u['id'] !== Auth::id()): ?>
                    <form method="post" action="<?= url('users/' . $u['id'] . '/toggle') ?>" class="d-inline"><?= csrf_field() ?>
                        <button class="btn btn-sm <?= $u['active'] ? 'btn-ghost-danger' : 'btn-ghost-success' ?>"><i class="ti <?= $u['active'] ? 'ti-user-off' : 'ti-user-check' ?>"></i></button></form>
                    <?php endif; ?>
                </td>
            </tr>
            <tr class="collapse" id="edit-<?= $u['id'] ?>"><td colspan="5" class="bg-secondary-lt">
                <form method="post" action="<?= url('users/' . $u['id']) ?>" class="row g-2 align-items-end">
                    <?= csrf_field() ?>
                    <div class="col-md-3"><label class="form-label small">Nombre</label><input name="name" class="form-control form-control-sm" value="<?= e($u['name']) ?>"></div>
                    <div class="col-md-3"><label class="form-label small">Correo</label><input name="email" class="form-control form-control-sm" value="<?= e($u['email']) ?>"></div>
                    <div class="col-md-2"><label class="form-label small">Rol</label>
                        <select name="role" class="form-select form-select-sm"<?= (int) $u['id'] === Auth::id() ? ' disabled' : '' ?>><?php foreach (Auth::ROLES as $k => $l): ?><option value="<?= $k ?>"<?= selected($u['role'], $k) ?>><?= $l ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-2"><label class="form-check m-0"><input type="checkbox" name="reset" value="1" class="form-check-input"><span class="form-check-label small">Nueva contraseña</span></label></div>
                    <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Guardar</button></div>
                </form>
            </td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal modal-blur fade" id="modal-user" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="<?= url('users') ?>" autocomplete="off">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title">Nuevo usuario</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label required">Nombre</label><input name="name" class="form-control" required></div>
                <div class="row g-2 mb-3">
                    <div class="col-6"><label class="form-label required">Usuario</label><input name="username" class="form-control" required></div>
                    <div class="col-6"><label class="form-label">Correo</label><input type="email" name="email" class="form-control"></div>
                </div>
                <div class="mb-3"><label class="form-label">Contraseña</label><input name="password" class="form-control" placeholder="Vacío = se genera una"></div>
                <label class="form-label">Rol</label>
                <div class="form-selectgroup form-selectgroup-boxes d-flex flex-column">
                    <?php foreach (Auth::ROLES as $k => $l): ?>
                    <label class="form-selectgroup-item"><input type="radio" name="role" value="<?= $k ?>" class="form-selectgroup-input"<?= $k === 'admin' ? ' checked' : '' ?>>
                        <span class="form-selectgroup-label d-flex align-items-center p-2"><span class="form-selectgroup-check me-2"></span><span><strong><?= $l ?></strong><br><span class="small text-secondary"><?= $roleHelp[$k] ?></span></span></span></label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-link" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Crear</button></div>
        </form>
    </div>
</div>
