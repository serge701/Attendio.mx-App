<div class="row row-cards">
    <?php foreach ($plans as $i => $pl): $featured = $i === 1; ?>
    <div class="col-md-6 col-xl-4">
        <form method="post" action="<?= url('admin/plans/' . $pl['id']) ?>" class="card card-md<?= $featured ? ' border-primary' : '' ?>">
            <?= csrf_field() ?>
            <?php if ($featured): ?><div class="ribbon ribbon-top bg-primary"><i class="ti ti-star"></i></div><?php endif; ?>
            <div class="card-body text-center">
                <div class="text-uppercase text-secondary fw-bold small"><?= e($pl['name']) ?></div>
                <div class="display-6 fw-bold my-3"><?= dinero($pl['price_monthly']) ?><span class="fs-4 text-secondary fw-normal">/mes</span></div>
                <ul class="list-unstyled lh-lg">
                    <li><i class="ti ti-users text-primary me-1"></i>Hasta <strong><?= (int) $pl['max_employees'] ?></strong> empleados</li>
                    <li><i class="ti ti-device-desktop text-primary me-1"></i><strong><?= (int) $pl['max_devices'] ?></strong> reloj<?= $pl['max_devices'] > 1 ? 'es' : '' ?> checador<?= $pl['max_devices'] > 1 ? 'es' : '' ?></li>
                    <li class="text-secondary"><?= e($pl['description'] ?? '') ?></li>
                </ul>
                <div class="mt-2"><span class="badge bg-green-lt"><?= (int) $pl['companies'] ?> empresas con este plan</span>
                    <?php if (!$pl['active']): ?><span class="badge bg-secondary-lt">Inactivo</span><?php endif; ?></div>
            </div>
            <div class="card-footer">
                <details>
                    <summary class="text-primary small">Editar plan</summary>
                    <div class="row g-2 mt-2">
                        <div class="col-12"><input name="name" class="form-control form-control-sm" value="<?= e($pl['name']) ?>"></div>
                        <div class="col-4"><label class="form-label small">Precio</label><input name="price_monthly" class="form-control form-control-sm" value="<?= e($pl['price_monthly']) ?>"></div>
                        <div class="col-4"><label class="form-label small">Empleados</label><input type="number" name="max_employees" class="form-control form-control-sm" value="<?= (int) $pl['max_employees'] ?>"></div>
                        <div class="col-4"><label class="form-label small">Relojes</label><input type="number" name="max_devices" class="form-control form-control-sm" value="<?= (int) $pl['max_devices'] ?>"></div>
                        <div class="col-12"><input name="description" class="form-control form-control-sm" value="<?= e($pl['description']) ?>" placeholder="Descripción"></div>
                        <div class="col-6"><label class="form-check form-switch m-0"><input type="checkbox" name="active" value="1" class="form-check-input" <?= $pl['active'] ? 'checked' : '' ?>><span class="form-check-label small">Disponible</span></label></div>
                        <div class="col-6 text-end"><button class="btn btn-sm btn-primary">Guardar</button></div>
                    </div>
                </details>
            </div>
        </form>
    </div>
    <?php endforeach; ?>

    <div class="col-md-6 col-xl-4">
        <form method="post" action="<?= url('admin/plans') ?>" class="card card-md border-dashed h-100">
            <?= csrf_field() ?>
            <div class="card-body">
                <h3 class="card-title"><i class="ti ti-plus me-1"></i>Nuevo plan</h3>
                <div class="mb-2"><input name="name" class="form-control" placeholder="Nombre" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-4"><input name="price_monthly" class="form-control" placeholder="Precio"></div>
                    <div class="col-4"><input type="number" name="max_employees" class="form-control" placeholder="Empleados"></div>
                    <div class="col-4"><input type="number" name="max_devices" class="form-control" placeholder="Relojes"></div>
                </div>
                <div class="mb-3"><input name="description" class="form-control" placeholder="Descripción"></div>
                <button class="btn btn-outline-primary w-100">Crear plan</button>
            </div>
        </form>
    </div>
</div>
