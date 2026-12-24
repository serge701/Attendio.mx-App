<?php
use App\Core\Auth;
$canManage = Auth::can('manage');
$on = device_online($d['last_seen_at']);
$cmdBadge = ['pending' => ['bg-secondary-lt', 'En cola'], 'sent' => ['bg-azure-lt', 'Enviada'], 'ok' => ['bg-green-lt', 'Hecha'], 'error' => ['bg-red-lt', 'Error']];
$actions = '<a href="' . url('devices') . '" class="btn btn-outline-secondary"><i class="ti ti-arrow-left me-1"></i>Relojes</a>';
?>
<div class="row row-cards">
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body text-center">
                <span class="avatar avatar-xl mb-2 <?= $on ? 'bg-green-lt' : 'bg-red-lt' ?>"><i class="ti ti-device-desktop-analytics fs-1"></i></span>
                <div><?= device_status_badge($d) ?></div>
                <div class="small text-secondary mt-2">Última conexión: <?= $d['last_seen_at'] ? e(date('d/m/Y H:i:s', strtotime($d['last_seen_at']))) : 'nunca' ?></div>
            </div>
            <div class="card-body border-top">
                <dl class="row small mb-0">
                    <dt class="col-5 text-secondary fw-normal">Número de serie</dt><dd class="col-7 font-monospace"><?= e($d['sn']) ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Firmware</dt><dd class="col-7"><?= e($d['firmware'] ?? '—') ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Usuarios</dt><dd class="col-7"><?= $d['user_count'] ?? '—' ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Rostros</dt><dd class="col-7"><?= $d['face_count'] ?? '—' ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Huellas</dt><dd class="col-7"><?= $d['fp_count'] ?? '—' ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Registros guardados</dt><dd class="col-7"><?= $d['log_count'] ?? '—' ?></dd>
                </dl>
            </div>
            <?php if ($canManage): ?>
            <form method="post" action="<?= url('devices/' . $d['id']) ?>" class="card-footer">
                <?= csrf_field() ?>
                <div class="mb-2"><label class="form-label small">Nombre</label><input name="alias" class="form-control" value="<?= e($d['alias'] ?? '') ?>" placeholder="Ej. Entrada principal"></div>
                <div class="mb-2"><label class="form-label small">Sucursal</label>
                    <select name="branch_id" class="form-select"><option value="">—</option>
                        <?php foreach ($branches as $b): ?><option value="<?= $b['id'] ?>"<?= selected($d['branch_id'], $b['id']) ?>><?= e($b['name']) ?></option><?php endforeach; ?>
                    </select></div>
                <button class="btn btn-outline-primary w-100">Guardar</button>
            </form>
            <?php endif; ?>
        </div>

        <?php if ($canManage): ?>
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="ti ti-remote me-2 text-primary"></i>Acciones remotas</h3></div>
            <div class="list-group list-group-flush">
                <?php foreach ([
                    ['sync_all', 'ti-users-group', 'Enviar todos los empleados', 'Úsalo al instalar o reemplazar el reloj', ''],
                    ['query_users', 'ti-list-search', 'Leer usuarios del reloj', 'Actualiza la lista y su biometría', ''],
                    ['info', 'ti-info-circle', 'Actualizar información', 'Contadores y firmware', ''],
                    ['reboot', 'ti-power', 'Reiniciar reloj', 'Si se quedó trabado', '¿Reiniciar el reloj?'],
                ] as [$act, $icon, $label, $hint, $confirm]): ?>
                <form method="post" action="<?= url('devices/' . $d['id'] . '/command') ?>"<?= $confirm ? ' data-confirm="' . e($confirm) . '"' : '' ?>>
                    <?= csrf_field() ?><input type="hidden" name="action" value="<?= $act ?>">
                    <button class="list-group-item list-group-item-action d-flex align-items-center border-0 w-100 text-start">
                        <i class="ti <?= $icon ?> fs-2 me-3 text-secondary"></i>
                        <div><div class="fw-medium"><?= $label ?></div><div class="small text-secondary"><?= $hint ?></div></div>
                    </button>
                </form>
                <?php endforeach; ?>
                <form method="post" action="<?= url('devices/' . $d['id'] . '/command') ?>" class="list-group-item">
                    <?= csrf_field() ?><input type="hidden" name="action" value="query_logs">
                    <div class="fw-medium mb-1"><i class="ti ti-history me-2 text-secondary"></i>Volver a pedir checadas</div>
                    <div class="d-flex gap-1">
                        <input type="date" name="from" class="form-control form-control-sm" value="<?= date('Y-m-d', strtotime('-7 days')) ?>">
                        <input type="date" name="to" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                        <button class="btn btn-sm btn-primary"><i class="ti ti-download"></i></button>
                    </div>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Últimas checadas de este reloj</h3></div>
            <div class="list-group list-group-flush">
                <?php foreach ($recent as $r): $n = $r['employee_name'] ?: 'PIN ' . $r['pin']; ?>
                <div class="list-group-item py-2 d-flex align-items-center<?= $r['is_ignored'] ? ' opacity-50' : '' ?>">
                    <span class="avatar avatar-sm me-3 bg-<?= avatar_color($n) ?>-lt"><?= e(iniciales($r['employee_name'] ?: '?')) ?></span>
                    <div class="flex-fill"><?= e($n) ?> <?= $r['employee_id'] ? '' : '<span class="badge bg-yellow-lt">sin alta</span>' ?><?= $r['is_ignored'] ? ' <span class="badge bg-secondary-lt">duplicada</span>' : '' ?></div>
                    <i class="ti <?= verify_icon($r['verify_type'] !== null ? (int) $r['verify_type'] : null) ?> text-teal me-2"></i>
                    <span class="tabular-nums"><?= e(fecha_corta($r['punched_at'])) ?> · <strong><?= hora($r['punched_at']) ?></strong></span>
                </div>
                <?php endforeach; ?>
                <?php if (!$recent): ?><div class="list-group-item text-center text-secondary py-4">Sin checadas todavía.</div><?php endif; ?>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">
                <h3 class="card-title">Usuarios dentro del reloj</h3>
                <div class="card-actions"><span class="badge bg-secondary-lt"><?= count($users) ?></span></div>
            </div>
            <div class="table-responsive" style="max-height:380px">
                <table class="table table-sm table-vcenter card-table">
                    <thead class="sticky-top"><tr><th>Núm.</th><th>Nombre en el reloj</th><th>Empleado en Attendio</th><th class="text-center">Rostro</th><th class="text-center">Huella</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td class="font-monospace"><?= e($u['pin']) ?></td>
                        <td><?= e($u['name'] ?: '—') ?><?= (int) $u['privilege'] >= 14 ? ' <span class="badge bg-purple-lt">admin</span>' : '' ?></td>
                        <td><?php if ($u['employee_id']): ?><a href="<?= url('employees/' . $u['employee_id']) ?>"><?= e($u['employee_name']) ?></a><?= $u['active'] ? '' : ' <span class="badge bg-red-lt">baja</span>' ?>
                            <?php else: ?><span class="badge bg-yellow-lt">Sin alta</span><?php endif; ?></td>
                        <td class="text-center"><?= $u['has_face'] ? '<i class="ti ti-circle-check-filled text-green"></i>' : '<span class="text-secondary">—</span>' ?></td>
                        <td class="text-center"><?= $u['has_fp'] ? '<i class="ti ti-circle-check-filled text-green"></i>' : '<span class="text-secondary">—</span>' ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$users): ?><tr><td colspan="5" class="text-center text-secondary py-3">El reloj aún no ha reportado usuarios. Usa «Leer usuarios del reloj».</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3 class="card-title">Órdenes enviadas al reloj</h3></div>
            <div class="table-responsive" style="max-height:320px">
                <table class="table table-sm table-vcenter card-table">
                    <thead class="sticky-top"><tr><th>Orden</th><th>Por</th><th>Estado</th><th>Cuándo</th></tr></thead>
                    <tbody>
                    <?php foreach ($commands as $c): [$cls, $lbl] = $cmdBadge[$c['status']]; ?>
                    <tr><td><?= e($c['description']) ?></td><td class="small text-secondary"><?= e($c['created_by']) ?></td>
                        <td><span class="badge <?= $cls ?>"><?= $lbl ?></span></td><td class="small text-secondary"><?= e(hace($c['created_at'])) ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$commands): ?><tr><td colspan="4" class="text-center text-secondary py-3">Sin órdenes.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
