<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Config;
use App\Core\Controller;
use App\Core\Database as DB;

class AdminDashboardController extends Controller
{
    public function index(array $p): void
    {
        Auth::requireSuper();
        Auth::stopImpersonating();
        $online = (int) Config::get('adms.online_seconds', 180);

        $companies = DB::one(
            "SELECT COUNT(*) total, SUM(status='active') active, SUM(status='trial') trial,
                    SUM(status='suspended') suspended, SUM(status='cancelled') cancelled FROM companies"
        );
        $mrr = (float) DB::value(
            "SELECT COALESCE(SUM(p.price_monthly),0) FROM companies c JOIN plans p ON p.id = c.plan_id WHERE c.status = 'active'"
        );
        $devices = DB::one(
            "SELECT COUNT(*) total,
                    SUM(company_id IS NULL) unassigned,
                    SUM(company_id IS NOT NULL AND last_seen_at >= NOW() - INTERVAL $online SECOND) online,
                    SUM(company_id IS NOT NULL AND (last_seen_at IS NULL OR last_seen_at < NOW() - INTERVAL $online SECOND)) offline
             FROM devices"
        );
        $employees = (int) DB::value('SELECT COUNT(*) FROM employees WHERE active = 1');
        $punchesToday = (int) DB::value('SELECT COUNT(*) FROM punches WHERE created_at >= CURDATE()');
        $pending = DB::one("SELECT COUNT(*) n, COALESCE(SUM(amount),0) total FROM invoices WHERE status = 'pending'");

        // Checadas recibidas por día (14 días)
        $series = [];
        foreach (DB::all("SELECT DATE(created_at) d, COUNT(*) n FROM punches WHERE created_at >= CURDATE() - INTERVAL 13 DAY GROUP BY DATE(created_at)") as $r) {
            $series[$r['d']] = (int) $r['n'];
        }
        $chart = [];
        for ($i = 13; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i day"));
            $chart[] = ['d' => $d, 'n' => $series[$d] ?? 0];
        }

        $this->render('admin/dashboard', [
            'title'        => 'Resumen de la plataforma',
            'pretitle'     => 'Attendio',
            'companies'    => array_map('intval', $companies),
            'mrr'          => $mrr,
            'devices'      => array_map('intval', $devices),
            'employees'    => $employees,
            'punchesToday' => $punchesToday,
            'pending'      => $pending,
            'chart'        => $chart,
            'recent'       => DB::all(
                'SELECT c.*, p.name plan_name,
                        (SELECT COUNT(*) FROM employees e WHERE e.company_id = c.id AND e.active = 1) employees,
                        (SELECT COUNT(*) FROM devices d WHERE d.company_id = c.id) devices
                 FROM companies c LEFT JOIN plans p ON p.id = c.plan_id ORDER BY c.id DESC LIMIT 6'
            ),
            'unassigned'   => DB::all('SELECT * FROM devices WHERE company_id IS NULL ORDER BY last_seen_at DESC LIMIT 6'),
            'offline'      => DB::all(
                "SELECT d.*, c.name company_name FROM devices d JOIN companies c ON c.id = d.company_id
                 WHERE c.status IN ('active','trial') AND (d.last_seen_at IS NULL OR d.last_seen_at < NOW() - INTERVAL 1 HOUR)
                 ORDER BY d.last_seen_at LIMIT 6"
            ),
            'trialsEnding' => DB::all(
                "SELECT * FROM companies WHERE status = 'trial' AND trial_ends_at IS NOT NULL
                 AND trial_ends_at <= CURDATE() + INTERVAL 7 DAY ORDER BY trial_ends_at LIMIT 6"
            ),
        ]);
    }
}
