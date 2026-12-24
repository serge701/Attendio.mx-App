<?php
$actions = '<a href="' . url('admin/devices') . '" class="btn btn-outline-secondary"><i class="ti ti-arrow-left me-1"></i>Relojes</a>';
$cmdBadge = ['pending' => 'bg-secondary-lt', 'sent' => 'bg-azure-lt', 'ok' => 'bg-green-lt', 'error' => 'bg-red-lt'];
?>
<div class="row row-cards">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-body text-center">
                <span class="avatar avatar-xl mb-3 <?= device_online($d['last_seen_at']) ? 'bg-green-lt' : 'bg-secondary-lt' ?>"><i class="ti ti-device-desktop-analytics fs-1"></i></span>
                <h3 class="m-0 font-monospace"><?= e($d['sn']) ?></h3>
                <div class="text-secondary mb-2"><?= e($d['alias'] ?? 'Sin nombre') ?></div>
                <?= device_status_badge($d) ?>
            </div>
            <div class="card-body border-top">
                <dl class="row small mb-0">
                    <dt class="col-5 text-secondary fw-normal">Empresa</dt><dd class="col-7"><?= $d['company_id'] ? '<a href="' . url('admin/companies/' . $d['company_id']) . '">' . e($d['company_name']) . '</a>' : '<span class="badge bg-orange-lt">Sin asignar</span>' ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Última conexión</dt><dd class="col-7"><?= $d['last_seen_at'] ? e(date('d/m/Y H:i:s', strtotime($d['last_seen_at']))) : '—' ?></dd>
                    <dt class="col-5 text-secondary fw-normal">IP pública</dt><dd class="col-7 font-monospace"><?= e($d['ip'] ?? '—') ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Firmware</dt><dd class="col-7"><?= e($d['firmware'] ?? '—') ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Versión PUSH</dt><dd class="col-7"><?= e($d['push_version'] ?? '—') ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Usuarios</dt><dd class="col-7"><?= $d['user_count'] ?? '—' ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Rostros / huellas</dt><dd class="col-7"><?= $d['face_count'] ?? '—' ?> / <?= $d['fp_count'] ?? '—' ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Registros</dt><dd class="col-7"><?= $d['log_count'] ?? '—' ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Stamp ATTLOG</dt><dd class="col-7 font-monospace"><?= e($d['attlog_stamp'] ?? '—') ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Primer contacto</dt><dd class="col-7"><?= e(fecha_corta($d['created_at'])) ?></dd>
                </dl>
            </div>
            <div class="card-footer">
                <?php if (!$d['company_id']): ?>
                <form method="post" action="<?= url('admin/devices/' . $d['id'] . '/assign') ?>">
                    <?= csrf_field() ?>
                    <label class="form-label">Asignar a empresa</label>
                    <select name="company_id" class="form-select mb-2" required><option value="">Elige…</option>
                        <?php foreach ($companies as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option><?php endforeach; ?></select>
                    <input name="alias" class="form-control mb-2" placeholder="Nombre del reloj (opcional)">
                    <button class="btn btn-primary w-100"><i class="ti ti-link me-1"></i>Asignar</button>
                </form>
                <?php else: ?>
                <form method="post" action="<?= url('admin/devices/' . $d['id'] . '/unassign') ?>" data-confirm="¿Desasociar el reloj? Dejará de registrar checadas para esta empresa.">
                    <?= csrf_field() ?><button class="btn btn-outline-danger w-100"><i class="ti ti-unlink me-1"></i>Desasociar de la empresa</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Órdenes enviadas</h3></div>
            <div class="table-responsive" style="max-height:280px">
                <table class="table table-sm table-vcenter card-table">
                    <thead><tr><th>#</th><th>Descripción</th><th>Estado</th><th>Creada</th></tr></thead>
                    <tbody>
                    <?php foreach ($commands as $cm): ?>
                    <tr><td class="text-secondary"><?= $cm['id'] ?></td><td><?= e($cm['description']) ?></td>
                        <td><span class="badge <?= $cmdBadge[$cm['status']] ?>"><?= e($cm['status']) ?></span></td>
                        <td class="small text-secondary"><?= e(hace($cm['created_at'])) ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$commands): ?><tr><td colspan="4" class="text-center text-secondary">Sin órdenes</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><i class="ti ti-terminal-2 me-2"></i>Tráfico ADMS</h3>
                <div class="card-actions"><a href="" class="btn btn-sm btn-ghost-secondary"><i class="ti ti-refresh"></i></a></div>
            </div>
            <div class="table-responsive" style="max-height:560px">
                <table class="table table-sm card-table">
                    <thead class="sticky-top"><tr><th>Hora</th><th>Petición</th><th>Cuerpo</th><th>Respuesta</th></tr></thead>
                    <tbody class="font-monospace small">
                    <?php foreach ($traffic as $t): ?>
                    <tr>
                        <td class="text-nowrap text-secondary"><?= e(date('d/m H:i:s', strtotime($t['created_at']))) ?></td>
                        <td class="text-nowrap"><span class="badge <?= $t['method'] === 'POST' ? 'bg-purple-lt' : 'bg-azure-lt' ?>"><?= e($t['method']) ?></span>
                            <?= e(preg_replace('#^.*?/iclock/#', '/iclock/', strtok($t['path'], '&') ?: '')) ?>
                            <?php if ($t['http_code'] != 200): ?><span class="badge bg-red-lt"><?= $t['http_code'] ?></span><?php endif; ?></td>
                        <td style="max-width:260px"><div class="text-truncate" title="<?= e($t['body']) ?>"><?= e(mb_substr((string) $t['body'], 0, 120)) ?></div></td>
                        <td style="max-width:200px"><div class="text-truncate" title="<?= e($t['response']) ?>"><?= e(mb_substr((string) $t['response'], 0, 80)) ?></div></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$traffic): ?><tr><td colspan="4" class="text-center text-secondary py-3">Sin tráfico registrado</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
