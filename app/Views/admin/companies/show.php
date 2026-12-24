<?php
$cid = (int) $c['id'];
$subtitle = company_status_badge($c['status']) . ' <span class="ms-2">' . e($c['plan_name'] ?? 'Sin plan') . ($c['price_monthly'] !== null ? ' · ' . dinero($c['price_monthly']) . '/mes' : '') . '</span>';
$actions = '<a href="' . url('admin/companies/' . $cid . '/edit') . '" class="btn btn-outline-secondary"><i class="ti ti-pencil me-1"></i>Editar</a>'
         . '<form method="post" action="' . url('admin/companies/' . $cid . '/enter') . '" class="d-inline">' . csrf_field()
         . '<button class="btn btn-primary"><i class="ti ti-login-2 me-1"></i>Entrar al panel</button></form>';
$server = adms_server();
$usedPct = $c['max_employees'] ? min(100, round($stats['employees'] / $c['max_employees'] * 100)) : 0;
?>
<div class="row row-cards">
    <div class="col-lg-8">
        <div class="row row-cards">
            <?php foreach ([
                ['Empleados activos', $stats['employees'] . ' <span class="fs-5 text-secondary">/ ' . (int) $c['max_employees'] . '</span>', 'ti-users', 'primary'],
                ['Checadas hoy', number_format((int) $stats['today']), 'ti-fingerprint', 'teal'],
                ['Checadas 30 días', number_format((int) $stats['month']), 'ti-chart-line', 'purple'],
                ['Sucursales', (int) $stats['branches'], 'ti-building-store', 'orange'],
            ] as [$label, $val, $icon, $color]): ?>
            <div class="col-sm-6 col-md-3">
                <div class="card kpi text-<?= $color ?>"><div class="card-body p-3">
                    <span class="kpi-icon bg-<?= $color ?>-lt mb-2"><i class="ti <?= $icon ?>"></i></span>
                    <div class="kpi-value text-body fs-1"><?= $val ?></div>
                    <div class="kpi-label"><?= $label ?></div>
                </div></div>
            </div>
            <?php endforeach; ?>

            <!-- Relojes -->
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title"><i class="ti ti-device-desktop-analytics me-2 text-teal"></i>Relojes checadores</h3>
                        <div class="card-actions"><span class="text-secondary small"><?= count($devices) ?> de <?= (int) $c['max_devices'] ?> del plan</span></div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-vcenter card-table">
                            <thead><tr><th>Reloj</th><th>Sucursal</th><th>Estado</th><th>Usuarios / rostros / huellas</th><th class="w-1"></th></tr></thead>
                            <tbody>
                            <?php foreach ($devices as $d): ?>
                                <tr>
                                    <td><a href="<?= url('admin/devices/' . $d['id']) ?>" class="fw-medium"><?= e($d['alias'] ?: 'Reloj') ?></a><div class="small text-secondary font-monospace"><?= e($d['sn']) ?></div></td>
                                    <td><?= e($d['branch_name'] ?? '—') ?></td>
                                    <td><?= device_status_badge($d) ?></td>
                                    <td class="text-secondary"><?= $d['user_count'] ?? '—' ?> / <?= $d['face_count'] ?? '—' ?> / <?= $d['fp_count'] ?? '—' ?></td>
                                    <td>
                                        <form method="post" action="<?= url('admin/devices/' . $d['id'] . '/unassign') ?>" data-confirm="¿Desasociar este reloj de la empresa?">
                                            <?= csrf_field() ?><button class="btn btn-sm btn-ghost-danger" title="Desasociar"><i class="ti ti-unlink"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$devices): ?><tr><td colspan="5" class="text-center text-secondary py-3">Sin relojes asociados todavía.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer">
                        <form method="post" action="<?= url('admin/devices') ?>" class="row g-2 align-items-end">
                            <?= csrf_field() ?>
                            <input type="hidden" name="company_id" value="<?= $cid ?>">
                            <div class="col-md-5">
                                <label class="form-label small">Asociar reloj (SN)</label>
                                <input name="sn" class="form-control font-monospace text-uppercase" list="sns" placeholder="Número de serie" required>
                                <datalist id="sns"><?php foreach ($unassigned as $u): ?><option value="<?= e($u['sn']) ?>"><?= e(hace($u['last_seen_at'])) ?></option><?php endforeach; ?></datalist>
                            </div>
                            <div class="col-md-4"><label class="form-label small">Nombre</label><input name="alias" class="form-control" placeholder="Ej. Entrada principal"></div>
                            <div class="col-md-3"><button class="btn btn-teal w-100"><i class="ti ti-link me-1"></i>Asociar</button></div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Ficha de instalación -->
            <div class="col-12">
                <div class="card">
                    <div class="card-header"><h3 class="card-title"><i class="ti ti-tool me-2 text-orange"></i>Ficha de instalación para el técnico</h3></div>
                    <div class="card-body">
                        <div class="row g-4">
                            <div class="col-md-7">
                                <ul class="steps steps-vertical steps-primary">
                                    <li class="step-item"><div class="h4 m-0">Conectar a internet</div><div class="text-secondary">Cable de red o Wi-Fi del negocio. Verifica en el reloj que tenga IP y puerta de enlace.</div></li>
                                    <li class="step-item"><div class="h4 m-0">Configurar servidor en la nube</div><div class="text-secondary">Menú › Comunicación › <em>Servidor en la nube / ADMS</em>. Captura la dirección y el puerto de la derecha; HTTPS desactivado si el reloj no lo soporta.</div></li>
                                    <li class="step-item"><div class="h4 m-0">Verificar conexión</div><div class="text-secondary">En pocos segundos el reloj aparece «En línea» en esta ficha. Si su SN no estaba registrado, aparece en <a href="<?= url('admin/devices?f=unassigned') ?>">Relojes sin asignar</a>.</div></li>
                                    <li class="step-item"><div class="h4 m-0">Registrar rostros y huellas</div><div class="text-secondary">Los empleados dados de alta en Attendio llegan al reloj con su número. Ahí se enrola su rostro o huella.</div></li>
                                </ul>
                            </div>
                            <div class="col-md-5">
                                <div class="mb-3">
                                    <div class="small text-secondary mb-1">Dirección del servidor</div>
                                    <span class="code-chip"><?= e($server['host']) ?> <i class="ti ti-copy copy-btn" data-copy="<?= e($server['host']) ?>"></i></span>
                                </div>
                                <div class="mb-3">
                                    <div class="small text-secondary mb-1">Puerto</div>
                                    <span class="code-chip"><?= $server['port'] ?> <i class="ti ti-copy copy-btn" data-copy="<?= $server['port'] ?>"></i></span>
                                </div>
                                <div class="mb-3">
                                    <div class="small text-secondary mb-1">Zona horaria</div>
                                    <span class="code-chip"><?= e($c['timezone']) ?></span>
                                </div>
                                <div class="alert alert-info small mb-0"><i class="ti ti-info-circle me-1"></i>El reloj usa la ruta fija <code>/iclock/</code>: Attendio debe estar en la raíz del dominio.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Facturación -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Cargos</h3></div>
                    <div class="list-group list-group-flush">
                        <?php foreach ($invoices as $i): ?>
                        <div class="list-group-item d-flex align-items-center">
                            <div class="flex-fill"><div class="fw-medium"><?= e($i['period']) ?></div><div class="small text-secondary"><?= e($i['plan_name']) ?></div></div>
                            <div class="me-3 fw-semibold"><?= dinero($i['amount']) ?></div>
                            <?= ['pending' => '<span class="badge bg-yellow-lt">Pendiente</span>', 'paid' => '<span class="badge bg-green-lt">Pagado</span>', 'void' => '<span class="badge bg-secondary-lt">Cancelado</span>'][$i['status']] ?>
                        </div>
                        <?php endforeach; ?>
                        <?php if (!$invoices): ?><div class="list-group-item text-secondary text-center">Sin cargos todavía</div><?php endif; ?>
                    </div>
                </div>
            </div>
            <!-- Actividad -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Actividad reciente</h3></div>
                    <div class="list-group list-group-flush">
                        <?php foreach ($activity as $a): ?>
                        <div class="list-group-item py-2">
                            <div class="small"><?= e($a['detail'] ?: $a['action']) ?></div>
                            <div class="small text-secondary"><?= e($a['user_name'] ?? 'sistema') ?> · <?= e(hace($a['created_at'])) ?></div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (!$activity): ?><div class="list-group-item text-secondary text-center">Sin actividad</div><?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Columna derecha -->
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <span class="avatar avatar-lg me-3 bg-<?= avatar_color($c['name']) ?>-lt"><?= e(iniciales($c['name'])) ?></span>
                    <div><div class="h3 m-0"><?= e($c['name']) ?></div><div class="text-secondary small"><?= e($c['legal_name'] ?? '') ?></div></div>
                </div>
                <dl class="row small mb-0">
                    <dt class="col-5 text-secondary fw-normal">RFC</dt><dd class="col-7"><?= e($c['tax_id'] ?: '—') ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Contacto</dt><dd class="col-7"><?= e($c['contact_name'] ?: '—') ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Correo</dt><dd class="col-7 text-truncate"><?= e($c['email'] ?: '—') ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Teléfono</dt><dd class="col-7"><?= e($c['phone'] ?: '—') ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Zona</dt><dd class="col-7"><?= e($c['timezone']) ?></dd>
                    <dt class="col-5 text-secondary fw-normal">Alta</dt><dd class="col-7"><?= e(fecha_corta($c['created_at'])) ?></dd>
                    <?php if ($c['status'] === 'trial'): ?>
                    <dt class="col-5 text-secondary fw-normal">Fin de prueba</dt><dd class="col-7"><?= e(fecha_corta($c['trial_ends_at'])) ?></dd>
                    <?php endif; ?>
                    <dt class="col-5 text-secondary fw-normal">Día de cobro</dt><dd class="col-7"><?= (int) $c['billing_day'] ?></dd>
                </dl>
                <div class="mt-3">
                    <div class="small mb-1 d-flex"><span>Empleados del plan</span><span class="ms-auto"><?= $usedPct ?>%</span></div>
                    <div class="progress progress-sm"><div class="progress-bar" style="width:<?= $usedPct ?>%"></div></div>
                </div>
                <?php if ($c['notes']): ?><div class="alert alert-secondary small mt-3 mb-0"><?= nl2br(e($c['notes'])) ?></div><?php endif; ?>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title">Estado del servicio</h3></div>
            <div class="card-body">
                <form method="post" action="<?= url('admin/companies/' . $cid . '/status') ?>" class="d-grid gap-2">
                    <?= csrf_field() ?>
                    <?php if ($c['status'] !== 'active'): ?>
                    <button name="status" value="active" class="btn btn-success"><i class="ti ti-player-play me-1"></i>Activar servicio</button>
                    <?php endif; ?>
                    <?php if (in_array($c['status'], ['active', 'trial'], true)): ?>
                    <button name="status" value="suspended" class="btn btn-outline-warning" onclick="return confirm('¿Suspender? Sus usuarios no podrán entrar y los relojes retendrán las checadas.')"><i class="ti ti-player-pause me-1"></i>Suspender (falta de pago)</button>
                    <?php endif; ?>
                    <?php if ($c['status'] !== 'cancelled'): ?>
                    <button name="status" value="cancelled" class="btn btn-ghost-danger" onclick="return confirm('¿Cancelar la cuenta de esta empresa?')"><i class="ti ti-ban me-1"></i>Cancelar cuenta</button>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h3 class="card-title">Usuarios del cliente</h3></div>
            <div class="list-group list-group-flush">
                <?php foreach ($users as $u): ?>
                <div class="list-group-item">
                    <div class="d-flex align-items-center">
                        <span class="avatar avatar-sm me-2 bg-<?= avatar_color($u['name']) ?>-lt"><?= e(iniciales($u['name'])) ?></span>
                        <div class="flex-fill">
                            <div class="fw-medium"><?= e($u['name']) ?> <?= !$u['active'] ? '<span class="badge bg-secondary-lt">Inactivo</span>' : '' ?></div>
                            <div class="small text-secondary"><?= e($u['username']) ?> · <?= e(\App\Core\Auth::ROLES[$u['role']] ?? $u['role']) ?> · <?= $u['last_login_at'] ? 'entró ' . e(hace($u['last_login_at'])) : 'nunca ha entrado' ?></div>
                        </div>
                        <form method="post" action="<?= url('admin/companies/' . $cid . '/reset-password') ?>" data-confirm="¿Generar una nueva contraseña para <?= e($u['username']) ?>?">
                            <?= csrf_field() ?><input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                            <button class="btn btn-sm btn-ghost-secondary" title="Restablecer contraseña"><i class="ti ti-key"></i></button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>
