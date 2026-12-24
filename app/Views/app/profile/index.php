<form method="post" action="<?= url('profile') ?>" class="row g-4" autocomplete="off">
    <?= csrf_field() ?>
    <div class="col-lg-4">
        <div class="card"><div class="card-body text-center py-4">
            <span class="avatar avatar-xl mb-3 bg-<?= avatar_color($u['name']) ?>-lt fs-1"><?= e(iniciales($u['name'])) ?></span>
            <h3 class="m-0"><?= e($u['name']) ?></h3>
            <div class="text-secondary"><?= e($u['username']) ?></div>
            <div class="small text-secondary mt-2">Último acceso: <?= $u['last_login_at'] ? e(date('d/m/Y H:i', strtotime($u['last_login_at']))) : '—' ?></div>
        </div></div>
    </div>
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Datos</h3></div>
            <div class="card-body row g-3">
                <div class="col-md-6"><label class="form-label">Nombre</label><input name="name" class="form-control" value="<?= e($u['name']) ?>"></div>
                <div class="col-md-6"><label class="form-label">Correo</label><input type="email" name="email" class="form-control" value="<?= e($u['email']) ?>"></div>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h3 class="card-title">Cambiar contraseña</h3></div>
            <div class="card-body row g-3">
                <div class="col-md-4"><label class="form-label">Actual</label><input type="password" name="current_password" class="form-control"></div>
                <div class="col-md-4"><label class="form-label">Nueva</label><input type="password" name="new_password" class="form-control" minlength="8"></div>
                <div class="col-md-4"><label class="form-label">Confirmar</label><input type="password" name="confirm_password" class="form-control"></div>
            </div>
            <div class="card-footer text-end"><button class="btn btn-primary">Guardar</button></div>
        </div>
    </div>
</form>
