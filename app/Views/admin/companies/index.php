<?php
$actions = '<a href="' . url('admin/companies/new') . '" class="btn btn-primary"><i class="ti ti-building-plus me-1"></i>Nueva empresa</a>';
$statuses = ['' => 'Todas', 'active' => 'Activas', 'trial' => 'En prueba', 'suspended' => 'Suspendidas', 'cancelled' => 'Canceladas'];
?>
<div class="card">
    <div class="card-header">
        <form class="d-flex flex-wrap gap-2 w-100" method="get">
            <div class="input-icon flex-fill" style="max-width:380px">
                <span class="input-icon-addon"><i class="ti ti-search"></i></span>
                <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Buscar por nombre, razón social, RFC o correo…">
            </div>
            <div class="btn-group" role="group">
                <?php foreach ($statuses as $k => $label): ?>
                <a href="?status=<?= $k ?>&q=<?= urlencode($q) ?>" class="btn<?= $status === $k ? ' btn-primary' : '' ?>"><?= $label ?></a>
                <?php endforeach; ?>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover">
            <thead><tr>
                <th>Empresa</th><th>Plan</th><th>Uso</th><th>Relojes</th><th>Última checada</th><th>Estado</th><th class="w-1"></th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $c):
                $pct = $c['max_employees'] ? min(100, round($c['employees'] / $c['max_employees'] * 100)) : 0; ?>
                <tr>
                    <td>
                        <a href="<?= url('admin/companies/' . $c['id']) ?>" class="d-flex align-items-center text-reset">
                            <span class="avatar me-2 bg-<?= avatar_color($c['name']) ?>-lt"><?= e(iniciales($c['name'])) ?></span>
                            <div>
                                <div class="fw-semibold"><?= e($c['name']) ?></div>
                                <div class="small text-secondary"><?= e($c['contact_name'] ?? '') ?><?= $c['tax_id'] ? ' · ' . e($c['tax_id']) : '' ?></div>
                            </div>
                        </a>
                    </td>
                    <td><div><?= e($c['plan_name'] ?? '—') ?></div><div class="small text-secondary"><?= $c['price_monthly'] !== null ? dinero($c['price_monthly']) . '/mes' : '' ?></div></td>
                    <td style="min-width:140px">
                        <div class="small mb-1"><?= (int) $c['employees'] ?> / <?= (int) $c['max_employees'] ?> empleados</div>
                        <div class="progress progress-sm"><div class="progress-bar bg-<?= $pct > 90 ? 'red' : ($pct > 70 ? 'orange' : 'primary') ?>" style="width:<?= $pct ?>%"></div></div>
                    </td>
                    <td>
                        <?php if ($c['devices']): ?>
                            <?= (int) $c['devices'] ?>
                            <?= device_online($c['last_seen']) ? '<span class="status-dot status-dot-animated bg-green ms-1" title="En línea"></span>' : '<span class="status-dot bg-red ms-1" title="Fuera de línea"></span>' ?>
                        <?php else: ?><span class="text-secondary">—</span><?php endif; ?>
                    </td>
                    <td class="text-secondary"><?= $c['last_punch'] ? e(hace($c['last_punch'])) : '—' ?></td>
                    <td><?= company_status_badge($c['status']) ?>
                        <?php if ($c['status'] === 'trial' && $c['trial_ends_at']): ?><div class="small text-secondary">hasta <?= e(fecha_corta($c['trial_ends_at'])) ?></div><?php endif; ?></td>
                    <td>
                        <form method="post" action="<?= url('admin/companies/' . $c['id'] . '/enter') ?>">
                            <?= csrf_field() ?>
                            <button class="btn btn-sm btn-outline-primary" title="Entrar al panel de la empresa"><i class="ti ti-login-2"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="7"><div class="empty"><div class="empty-icon"><i class="ti ti-building-skyscraper empty-illus"></i></div><p class="empty-title">Sin resultados</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
