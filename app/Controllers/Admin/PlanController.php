<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database as DB;

class PlanController extends Controller
{
    public function index(array $p): void
    {
        Auth::requireSuper();
        $this->render('admin/plans/index', [
            'title'    => 'Planes',
            'pretitle' => 'Suscripciones',
            'plans'    => DB::all(
                "SELECT p.*, (SELECT COUNT(*) FROM companies c WHERE c.plan_id = p.id AND c.status IN ('trial','active')) companies
                 FROM plans p ORDER BY p.price_monthly"
            ),
        ]);
    }

    public function store(array $p): void
    {
        Auth::requireSuper();
        Csrf::verify();
        if (input('name') === '') { flash('error', 'El plan necesita nombre.'); redirect('admin/plans'); }
        DB::insert('plans', $this->data());
        flash('success', 'Plan creado.');
        redirect('admin/plans');
    }

    public function update(array $p): void
    {
        Auth::requireSuper();
        Csrf::verify();
        DB::update('plans', $this->data() + ['active' => input('active') ? 1 : 0], 'id = :id', ['id' => (int) $p['id']]);
        flash('success', 'Plan actualizado. El nuevo precio aplica a la siguiente facturación.');
        redirect('admin/plans');
    }

    private function data(): array
    {
        return [
            'name'          => mb_substr((string) input('name'), 0, 60),
            'price_monthly' => max(0, (float) str_replace([',', '$'], '', (string) input('price_monthly'))),
            'max_employees' => max(1, (int) input('max_employees')),
            'max_devices'   => max(1, (int) input('max_devices')),
            'description'   => mb_substr((string) input('description'), 0, 255) ?: null,
        ];
    }
}
