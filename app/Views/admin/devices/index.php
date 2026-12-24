<?php
$actions = '<a href="#" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modal-register"><i class="ti ti-plus me-1"></i>Registrar reloj</a>';
$tabs = ['' => 'Todos', 'unassigned' => 'Sin asignar', 'offline' => 'Sin conexión +1 h'];
?>
<div class="card mb-3 bg-primary-lt border-0">
    <div class="card-body d-flex flex-wrap align-items-center gap-3">
        <span class="avatar bg-primary text-white"><i class="ti ti-cloud-upload"></i></span>
        <div class="flex-fill">
            <div class="fw-semibold">Datos para configurar cualquier reloj (Menú › Comunicación › Servidor en la nube)</div>
            <div class="small">Al conectarse por primera vez, el reloj aparece aquí como «sin asignar» y conserva sus checadas hasta que lo asocies a una empresa.</div>
        </div>
        <span class="code-chip">Servidor: <strong><?= e($server['host']) ?></strong> <i class="ti ti-copy copy-btn" data-copy="<?= e($server['host']) ?>"></i></span>
        <span class="code-chip">Puerto: <strong><?= $server['port'] ?></strong></span>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <ul class="nav nav-tabs card-header-tabs">
            <?php foreach ($tabs as $k => $label): ?>
            <li class="nav-item"><a class="nav-link<?= $filter === $k ? ' active' : '' ?>" href="?f=<?= $k ?>"><?= $label ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table table-hover">
            <thead><tr><th>Número de serie</th><th>Empresa</th><th>Estado</th><th>Firmware</th><th>IP</th><th class="text-center">Hoy</th><th class="w-1"></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $d): ?>
            <tr>
                <td>
                    <a href="<?= url('admin/devices/' . $d['id']) ?>" class="fw-semibold font-monospace"><?= e($d['sn']) ?></a>
                    <div class="small text-secondary"><?= e($d['alias'] ?? '') ?></div>
                </td>
                <td>
                    <?php if ($d['company_id']): ?>
                        <a href="<?= url('admin/companies/' . $d['company_id']) ?>" class="text-reset"><?= e($d['company_name']) ?></a>
                        <?php if (!in_array($d['company_status'], ['active', 'trial'], true)): ?><?= company_status_badge($d['company_status']) ?><?php endif; ?>
                    <?php else: ?>
                        <form method="post" action="<?= url('admin/devices/' . $d['id'] . '/assign') ?>" class="d-flex gap-1">
                            <?= csrf_field() ?>
                            <select name="company_id" class="form-select form-select-sm" required style="min-width:180px">
                                <option value="">Asignar a…</option>
                                <?php foreach ($companies as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?>
                            </select>
                            <button class="btn btn-sm btn-primary"><i class="ti ti-link"></i></button>
                        </form>
                    <?php endif; ?>
                </td>
                <td><?= device_status_badge($d) ?></td>
                <td class="small text-secondary"><?= e($d['firmware'] ?? '—') ?></td>
                <td class="small text-secondary font-monospace"><?= e($d['ip'] ?? '—') ?></td>
                <td class="text-center"><?= (int) $d['today'] ?: '<span class="text-secondary">0</span>' ?></td>
                <td class="text-nowrap">
                    <a href="<?= url('admin/devices/' . $d['id']) ?>" class="btn btn-sm btn-ghost-secondary" title="Diagnóstico"><i class="ti ti-activity-heartbeat"></i></a>
                    <?php if (!$d['company_id']): ?>
                    <form method="post" action="<?= url('admin/devices/' . $d['id'] . '/delete') ?>" class="d-inline" data-confirm="¿Quitar este reloj del inventario?">
                        <?= csrf_field() ?><button class="btn btn-sm btn-ghost-danger"><i class="ti ti-trash"></i></button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
            <tr><td colspan="7"><div class="empty"><div class="empty-icon"><i class="ti ti-device-desktop-off empty-illus"></i></div>
                <p class="empty-title">No hay relojes aquí</p><p class="empty-subtitle text-secondary">Configura un reloj con los datos de arriba o regístralo por su número de serie.</p></div></td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal modal-blur fade" id="modal-register" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="post" action="<?= url('admin/devices') ?>">
            <?= csrf_field() ?>
            <div class="modal-header"><h5 class="modal-title">Registrar reloj por número de serie</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label required">Número de serie (SN)</label><input name="sn" class="form-control font-monospace text-uppercase" required></div>
                <div class="mb-3"><label class="form-label required">Empresa</label>
                    <select name="company_id" class="form-select" required><option value="">Elige…</option>
                        <?php foreach ($companies as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
                <div><label class="form-label">Nombre del reloj</label><input name="alias" class="form-control" placeholder="Ej. Entrada de personal"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-link" data-bs-dismiss="modal">Cancelar</button><button class="btn btn-primary">Registrar</button></div>
        </form>
    </div>
</div>
