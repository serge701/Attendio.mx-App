<?php
$prev = date('Y-m', strtotime($period . '-01 -1 month'));
$next = date('Y-m', strtotime($period . '-01 +1 month'));
$t = strtotime($period . '-01');
$label = ucfirst(MESES[(int) date('n', $t) - 1]) . ' ' . date('Y', $t);
$actions = '<form method="post" action="' . url('admin/billing/generate') . '" class="d-inline">' . csrf_field()
    . '<input type="hidden" name="period" value="' . e($period) . '"><button class="btn btn-primary"' . ($missing ? '' : ' disabled') . '><i class="ti ti-file-invoice me-1"></i>Generar cargos de ' . e($label)
    . ($missing ? ' <span class="badge bg-white text-primary ms-2">' . $missing . '</span>' : '') . '</button></form>';
$pct = $totals['total'] > 0 ? round($totals['paid'] / $totals['total'] * 100) : 0;
?>
<div class="d-flex align-items-center mb-3">
    <a href="?period=<?= $prev ?>" class="btn btn-icon btn-outline-secondary"><i class="ti ti-chevron-left"></i></a>
    <div class="h2 m-0 mx-3"><?= e($label) ?></div>
    <a href="?period=<?= $next ?>" class="btn btn-icon btn-outline-secondary"><i class="ti ti-chevron-right"></i></a>
</div>
<div class="row row-cards mb-3">
    <div class="col-md-4"><div class="card kpi text-primary"><div class="card-body"><div class="kpi-label">Facturado</div><div class="kpi-value text-body"><?= dinero($totals['total']) ?></div><div class="small text-secondary"><?= (int) $totals['n'] ?> cargos</div></div></div></div>
    <div class="col-md-4"><div class="card kpi text-green"><div class="card-body"><div class="kpi-label">Cobrado</div><div class="kpi-value text-body"><?= dinero($totals['paid']) ?></div>
        <div class="progress progress-sm mt-2"><div class="progress-bar bg-green" style="width:<?= $pct ?>%"></div></div></div></div></div>
    <div class="col-md-4"><div class="card kpi text-orange"><div class="card-body"><div class="kpi-label">Por cobrar</div><div class="kpi-value text-body"><?= dinero($totals['pending']) ?></div><div class="small text-secondary"><?= count($overdue) ?> vencidos (todos los meses)</div></div></div></div>
</div>

<div class="card">
    <div class="card-header">
        <ul class="nav nav-tabs card-header-tabs">
            <?php foreach (['' => 'Todos', 'pending' => 'Pendientes', 'paid' => 'Pagados', 'void' => 'Cancelados'] as $k => $l): ?>
            <li class="nav-item"><a class="nav-link<?= $status === $k ? ' active' : '' ?>" href="?period=<?= $period ?>&status=<?= $k ?>"><?= $l ?></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="table-responsive">
        <table class="table table-vcenter card-table">
            <thead><tr><th>Empresa</th><th>Plan</th><th>Monto</th><th>Vence</th><th>Estado</th><th class="w-1"></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $i): $late = $i['status'] === 'pending' && $i['due_date'] < date('Y-m-d'); ?>
            <tr>
                <td><a href="<?= url('admin/companies/' . $i['company_id']) ?>" class="text-reset fw-medium"><?= e($i['company_name']) ?></a></td>
                <td><?= e($i['plan_name']) ?></td>
                <td class="fw-semibold"><?= dinero($i['amount']) ?></td>
                <td class="<?= $late ? 'text-danger fw-medium' : '' ?>"><?= e(fecha_corta($i['due_date'])) ?><?= $late ? ' <i class="ti ti-alert-circle"></i>' : '' ?></td>
                <td><?= ['pending' => '<span class="badge bg-yellow-lt">Pendiente</span>', 'paid' => '<span class="badge bg-green-lt">Pagado</span>', 'void' => '<span class="badge bg-secondary-lt">Cancelado</span>'][$i['status']] ?>
                    <?php if ($i['status'] === 'paid'): ?><div class="small text-secondary"><?= e(fecha_corta($i['paid_at'])) ?><?= $i['payment_ref'] ? ' · ' . e($i['payment_ref']) : '' ?></div><?php endif; ?></td>
                <td class="text-nowrap">
                    <?php if ($i['status'] === 'pending'): ?>
                    <form method="post" action="<?= url('admin/billing/' . $i['id'] . '/paid') ?>" class="d-inline-flex gap-1">
                        <?= csrf_field() ?>
                        <input name="payment_ref" class="form-control form-control-sm" placeholder="Referencia" style="width:120px">
                        <button class="btn btn-sm btn-success"><i class="ti ti-check me-1"></i>Pagado</button>
                    </form>
                    <form method="post" action="<?= url('admin/billing/' . $i['id'] . '/void') ?>" class="d-inline" data-confirm="¿Cancelar este cargo?">
                        <?= csrf_field() ?><button class="btn btn-sm btn-ghost-danger" title="Cancelar"><i class="ti ti-x"></i></button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="6"><div class="empty"><div class="empty-icon"><i class="ti ti-receipt-off empty-illus"></i></div><p class="empty-title">Sin cargos en este periodo</p>
                <p class="empty-subtitle text-secondary">Usa «Generar cargos» para crear el cobro mensual de las empresas activas.</p></div></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
