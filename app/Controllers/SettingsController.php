<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Controllers\Admin\CompanyController;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database as DB;

/** Datos de la empresa y catálogos: sucursales, departamentos y horarios. */
class SettingsController extends Controller
{
    private const TYPES = ['branches' => 'Sucursal', 'departments' => 'Departamento', 'shifts' => 'Horario'];

    public function index(array $p): void
    {
        $company = Auth::requireCompany('manage');
        $cid = (int) $company['id'];
        $count = static fn(string $col) => "(SELECT COUNT(*) FROM employees e WHERE e.$col = x.id AND e.active = 1)";
        $this->render('app/settings/index', [
            'title'       => 'Configuración',
            'pretitle'    => $company['name'],
            'company'     => $company,
            'timezones'   => CompanyController::TIMEZONES,
            'branches'    => DB::all('SELECT x.*, ' . $count('branch_id') . ' employees, (SELECT COUNT(*) FROM devices d WHERE d.branch_id = x.id) devices FROM branches x WHERE x.company_id = ? ORDER BY x.name', [$cid]),
            'departments' => DB::all('SELECT x.*, ' . $count('department_id') . ' employees FROM departments x WHERE x.company_id = ? ORDER BY x.name', [$cid]),
            'shifts'      => DB::all('SELECT x.*, ' . $count('shift_id') . ' employees FROM shifts x WHERE x.company_id = ? ORDER BY x.is_default DESC, x.name', [$cid]),
        ]);
    }

    public function company(array $p): void
    {
        $company = Auth::requireCompany('manage');
        Csrf::verify();
        if (input('name') === '') { flash('error', 'El nombre es obligatorio.'); redirect('settings'); }
        $tz = (string) input('timezone');
        DB::update('companies', [
            'name'                  => mb_substr((string) input('name'), 0, 120),
            'legal_name'            => input('legal_name') ?: null,
            'tax_id'                => strtoupper((string) input('tax_id')) ?: null,
            'employer_registration' => strtoupper((string) input('employer_registration')) ?: null,
            'contact_name'          => input('contact_name') ?: null,
            'email'                 => input('email') ?: null,
            'phone'                 => input('phone') ?: null,
            'address'               => input('address') ?: null,
            'timezone'              => isset(CompanyController::TIMEZONES[$tz]) ? $tz : $company['timezone'],
            'privacy_notice'        => input('privacy_notice') ?: null,
        ], 'id = :id', ['id' => $company['id']]);
        log_activity('company.settings', 'Datos de la empresa actualizados');
        flash('success', 'Datos de la empresa guardados.');
        redirect('settings');
    }

    public function store(array $p): void
    {
        $company = Auth::requireCompany('manage');
        Csrf::verify();
        $type = $this->type($p['type']);
        $data = $this->data($type);
        $data['company_id'] = (int) $company['id'];
        if ($type === 'shifts' && !DB::value('SELECT 1 FROM shifts WHERE company_id = ?', [$company['id']])) $data['is_default'] = 1;
        DB::insert($type, $data);
        flash('success', self::TYPES[$type] . ' agregado.');
        redirect('settings#' . $type);
    }

    public function update(array $p): void
    {
        $company = Auth::requireCompany('manage');
        Csrf::verify();
        $type = $this->type($p['type']);
        $id = (int) $p['id'];
        if (!DB::value("SELECT 1 FROM `$type` WHERE id = ? AND company_id = ?", [$id, $company['id']])) redirect('settings');
        DB::update($type, $this->data($type), 'id = :id', ['id' => $id]);
        if ($type === 'shifts' && input('is_default')) {
            DB::run('UPDATE shifts SET is_default = (id = ?) WHERE company_id = ?', [$id, $company['id']]);
        }
        flash('success', 'Cambios guardados.');
        redirect('settings#' . $type);
    }

    public function destroy(array $p): void
    {
        $company = Auth::requireCompany('manage');
        Csrf::verify();
        $type = $this->type($p['type']);
        $id = (int) $p['id'];
        $col = ['branches' => 'branch_id', 'departments' => 'department_id', 'shifts' => 'shift_id'][$type];
        $used = (int) DB::value("SELECT COUNT(*) FROM employees WHERE $col = ? AND company_id = ? AND active = 1", [$id, $company['id']]);
        if ($used) { flash('error', "No se puede eliminar: {$used} empleado(s) activos lo usan."); redirect('settings#' . $type); }
        if ($type === 'shifts' && DB::value('SELECT is_default FROM shifts WHERE id = ?', [$id])) { flash('error', 'No se puede eliminar el horario predeterminado.'); redirect('settings#shifts'); }
        DB::run("DELETE FROM `$type` WHERE id = ? AND company_id = ?", [$id, $company['id']]);
        flash('success', self::TYPES[$type] . ' eliminado.');
        redirect('settings#' . $type);
    }

    private function type(string $t): string
    {
        if (!isset(self::TYPES[$t])) { http_response_code(404); view('errors/404'); exit; }
        return $t;
    }

    private function data(string $type): array
    {
        $name = mb_substr((string) input('name'), 0, 100);
        if ($name === '') { flash('error', 'El nombre es obligatorio.'); redirect('settings#' . $type); }
        return match ($type) {
            'branches'    => ['name' => $name, 'address' => mb_substr((string) input('address'), 0, 255) ?: null],
            'departments' => ['name' => $name],
            'shifts'      => [
                'name'              => $name,
                'start_time'        => preg_match('/^\d{2}:\d{2}$/', (string) input('start_time')) ? input('start_time') . ':00' : '08:00:00',
                'end_time'          => preg_match('/^\d{2}:\d{2}$/', (string) input('end_time')) ? input('end_time') . ':00' : '17:00:00',
                'tolerance_minutes' => min(120, max(0, (int) input('tolerance_minutes', 10))),
                'work_days'         => implode(',', array_values(array_intersect(array_map('intval', (array) ($_POST['work_days'] ?? [])), range(1, 7)))) ?: '1,2,3,4,5',
            ],
        };
    }
}
