<?php $max = (int) ($company['max_devices'] ?? 0); ?>
<?php if (!$devices): ?>
<div class="card">
    <div class="card-body">
        <div class="empty">
            <div class="empty-icon"><img src="<?= asset('app/img/mark.png') ?>" alt="" style="height:80px;opacity:.85"></div>
            <p class="empty-title">Aún no tienes relojes asociados</p>
            <p class="empty-subtitle text-secondary">El técnico de Attendio configura tu reloj ZKTeco con los datos de abajo. En cuanto se conecte, aparecerá aquí y empezará a enviar checadas.</p>
            <div class="d-flex gap-2 justify-content-center mt-2">
                <span class="code-chip">Servidor: <strong><?= e($server['host']) ?></strong></span>
                <span class="code-chip">Puerto: <strong><?= $server['port'] ?></strong></span>
            </div>
        </div>
    </div>
</div>
<?php else: ?>
<div class="row row-cards">
    <?php foreach ($devices as $d): $on = device_online($d['last_seen_at']); ?>
    <div class="col-md-6 col-xl-4">
        <div class="card card-link card-link-pop">
            <div class="card-status-top bg-<?= $on ? 'green' : 'red' ?>"></div>
            <a href="<?= url('devices/' . $d['id']) ?>" class="card-body text-reset text-decoration-none">
                <div class="d-flex align-items-center mb-3">
                    <span class="avatar avatar-lg me-3 <?= $on ? 'bg-green-lt' : 'bg-red-lt' ?>"><i class="ti ti-device-desktop-analytics fs-1"></i></span>
                    <div class="flex-fill">
                        <div class="h3 m-0"><?= e($d['alias'] ?: 'Reloj checador') ?></div>
                        <div class="small text-secondary font-monospace"><?= e($d['sn']) ?></div>
                    </div>
                </div>
                <div class="mb-3"><?= device_status_badge($d) ?> <?php if ($d['queued']): ?><span class="badge bg-azure-lt"><i class="ti ti-clock me-1"></i><?= $d['queued'] ?> en cola</span><?php endif; ?></div>
                <div class="row text-center g-0 border rounded py-2">
                    <div class="col border-end"><div class="fs-2 fw-bold"><?= (int) $d['today'] ?></div><div class="small text-secondary">hoy</div></div>
                    <div class="col border-end"><div class="fs-2 fw-bold"><?= $d['user_count'] ?? '—' ?></div><div class="small text-secondary">usuarios</div></div>
                    <div class="col border-end"><div class="fs-2 fw-bold"><?= $d['face_count'] ?? '—' ?></div><div class="small text-secondary">rostros</div></div>
                    <div class="col"><div class="fs-2 fw-bold"><?= $d['fp_count'] ?? '—' ?></div><div class="small text-secondary">huellas</div></div>
                </div>
                <div class="small text-secondary mt-3 d-flex">
                    <span><i class="ti ti-building-store me-1"></i><?= e($d['branch_name'] ?? 'Sin sucursal') ?></span>
                    <span class="ms-auto">Última checada: <?= $d['last_punch'] ? e(hace($d['last_punch'])) : '—' ?></span>
                </div>
            </a>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<div class="text-secondary small mt-3"><i class="ti ti-info-circle me-1"></i>Tu plan incluye <?= $max ?> reloj(es). Para agregar otro, contacta a Attendio.</div>
<?php endif; ?>
