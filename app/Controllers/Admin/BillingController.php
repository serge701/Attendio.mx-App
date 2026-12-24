<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database as DB;

/** Cobranza mensual: genera el cargo del mes de cada empresa activa y registra pagos. */
class BillingController extends Controller
{
    public function index(array $p): void
    {
        Auth::requireSuper();
        $period = (string) input('period', date('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $period)) $period = date('Y-m');
        $status = (string) input('status');

        $where = ['i.period = :p'];
        $par   = ['p' => $period];
        if ($status !== '') { $where[] = 'i.status = :s'; $par['s'] = $status; }

        $this->render('admin/billing/index', [
            'title'    => 'Cobranza',
            'pretitle' => 'Facturación mensual',
            'period'   => $period,
            'status'   => $status,
            'rows'     => DB::all(
                'SELECT i.*, c.name company_name, c.status company_status FROM invoices i JOIN companies c ON c.id = i.company_id
                 WHERE ' . implode(' AND ', $where) . ' ORDER BY i.status, c.name', $par
            ),
            'totals'   => DB::one(
                "SELECT COALESCE(SUM(amount),0) total, COALESCE(SUM(CASE WHEN status='paid' THEN amount END),0) paid,
                        COALESCE(SUM(CASE WHEN status='pending' THEN amount END),0) pending, COUNT(*) n
                 FROM invoices WHERE period = ? AND status <> 'void'", [$period]
            ),
            'overdue'  => DB::all(
                "SELECT i.*, c.name company_name FROM invoices i JOIN companies c ON c.id = i.company_id
                 WHERE i.status = 'pending' AND i.due_date < CURDATE() ORDER BY i.due_date LIMIT 10"
            ),
            'missing'  => (int) DB::value(
                "SELECT COUNT(*) FROM companies c WHERE c.status = 'active' AND c.plan_id IS NOT NULL
                 AND NOT EXISTS (SELECT 1 FROM invoices i WHERE i.company_id = c.id AND i.period = ?)", [$period]
            ),
        ]);
    }

    public function generate(array $p): void
    {
        Auth::requireSuper();
        Csrf::verify();
        $period = (string) input('period', date('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $period)) $period = date('Y-m');
        $rows = DB::all(
            "SELECT c.id, c.billing_day, p.name, p.price_monthly FROM companies c JOIN plans p ON p.id = c.plan_id
             WHERE c.status = 'active' AND NOT EXISTS (SELECT 1 FROM invoices i WHERE i.company_id = c.id AND i.period = ?)", [$period]
        );
        foreach ($rows as $r) {
            $due = $period . '-' . str_pad((string) min(28, max(1, (int) $r['billing_day'])), 2, '0', STR_PAD_LEFT);
            DB::insert('invoices', [
                'company_id' => $r['id'], 'period' => $period, 'plan_name' => $r['name'],
                'amount' => $r['price_monthly'], 'due_date' => date('Y-m-d', strtotime($due . ' +5 days')),
            ]);
        }
        flash('success', count($rows) ? count($rows) . ' cargos generados para ' . $period . '.' : 'Todas las empresas activas ya tienen su cargo de ' . $period . '.');
        redirect('admin/billing?period=' . $period);
    }

    public function paid(array $p): void
    {
        Auth::requireSuper();
        Csrf::verify();
        $i = DB::one('SELECT * FROM invoices WHERE id = ?', [(int) $p['id']]);
        if ($i) {
            DB::run("UPDATE invoices SET status = 'paid', paid_at = NOW(), payment_ref = ? WHERE id = ?", [mb_substr((string) input('payment_ref'), 0, 80) ?: null, $i['id']]);
            log_activity('invoice.paid', "Pago registrado de {$i['period']} (" . dinero($i['amount']) . ')', (int) $i['company_id']);
            flash('success', 'Pago registrado.');
        }
        back('admin/billing');
    }

    public function void(array $p): void
    {
        Auth::requireSuper();
        Csrf::verify();
        DB::run("UPDATE invoices SET status = 'void' WHERE id = ? AND status = 'pending'", [(int) $p['id']]);
        flash('success', 'Cargo cancelado.');
        back('admin/billing');
    }
}
