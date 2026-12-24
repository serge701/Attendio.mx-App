<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database as DB;
use App\Services\Attendance;
use App\Services\DeviceSync;

class EmployeeController extends Controller
{
    public function index(array $p): void
    {
        $company = Auth::requireCompany();
        $cid = (int) $company['id'];
        $tab = (string) input('tab', 'active');
        if (!in_array($tab, ['active', 'inactive', 'device'], true)) $tab = 'active';

        $rows = [];
        $unregistered = [];
        if ($tab === 'device') {
            // Números que existen en los relojes o que checan, sin empleado en Attendio
            $unregistered = DB::all(
                "SELECT x.pin, MAX(x.name) name, MAX(x.last_punch) last_punch, SUM(x.punches) punches FROM (
                    SELECT du.pin, du.name, NULL last_punch, 0 punches FROM device_users du JOIN devices d ON d.id = du.device_id WHERE d.company_id = :c
                    UNION ALL
                    SELECT p.pin, NULL, MAX(p.punched_at), COUNT(*) FROM punches p WHERE p.company_id = :c2 AND p.employee_id IS NULL GROUP BY p.pin
                 ) x WHERE NOT EXISTS (SELECT 1 FROM employees e WHERE e.company_id = :c3 AND e.pin = x.pin)
                 GROUP BY x.pin ORDER BY CAST(x.pin AS UNSIGNED), x.pin", ['c' => $cid, 'c2' => $cid, 'c3' => $cid]
            );
        } else {
            $rows = DB::all(
                "SELECT e.*, b.name branch_name, d.name department_name, s.name shift_name,
                        (SELECT MAX(du.has_face) FROM device_users du JOIN devices dv ON dv.id = du.device_id WHERE dv.company_id = e.company_id AND du.pin = e.pin) has_face,
                        (SELECT MAX(du.has_fp) FROM device_users du JOIN devices dv ON dv.id = du.device_id WHERE dv.company_id = e.company_id AND du.pin = e.pin) has_fp,
                        (SELECT COUNT(*) FROM device_users du JOIN devices dv ON dv.id = du.device_id WHERE dv.company_id = e.company_id AND du.pin = e.pin) on_devices,
                        (SELECT MAX(p.punched_at) FROM punches p WHERE p.employee_id = e.id) last_punch
                 FROM employees e
                 LEFT JOIN branches b ON b.id = e.branch_id
                 LEFT JOIN departments d ON d.id = e.department_id
                 LEFT JOIN shifts s ON s.id = e.shift_id
                 WHERE e.company_id = ? AND e.active = ? ORDER BY e.first_name, e.last_name", [$cid, $tab === 'active' ? 1 : 0]
            );
        }

        $this->render('app/employees/index', [
            'title'    => 'Empleados',
            'pretitle' => 'Personal',
            'tab'      => $tab,
            'rows'     => $rows,
            'unregistered' => $unregistered,
            'company'  => $company,
            'counts'   => DB::one('SELECT SUM(active = 1) active, SUM(active = 0) inactive FROM employees WHERE company_id = ?', [$cid]),
            'deviceCount' => (int) DB::value('SELECT COUNT(*) FROM devices WHERE company_id = ?', [$cid]),
        ]);
    }

    public function create(array $p): void
    {
        $company = Auth::requireCompany('manage');
        $this->form($company, null);
    }

    public function edit(array $p): void
    {
        $company = Auth::requireCompany('manage');
        $this->form($company, $this->find((int) $p['id'], (int) $company['id']));
    }

    private function form(array $company, ?array $emp): void
    {
        $cid = (int) $company['id'];
        $this->render('app/employees/form', [
            'title'       => $emp ? 'Editar empleado' : 'Nuevo empleado',
            'pretitle'    => 'Empleados',
            'emp'         => $emp,
            'nextPin'     => DeviceSync::nextPin($cid),
            'branches'    => DB::all('SELECT id, name FROM branches WHERE company_id = ? ORDER BY name', [$cid]),
            'departments' => DB::all('SELECT id, name FROM departments WHERE company_id = ? ORDER BY name', [$cid]),
            'shifts'      => DB::all('SELECT * FROM shifts WHERE company_id = ? ORDER BY is_default DESC, name', [$cid]),
            'prefill'     => ['pin' => (string) input('pin'), 'first_name' => (string) input('name')],
        ]);
    }

    public function store(array $p): void
    {
        $company = Auth::requireCompany('manage');
        Csrf::verify();
        $cid  = (int) $company['id'];
        $data = $this->validated($cid, null);
        if (!$this->withinPlan($company)) redirect('employees');

        $data['company_id'] = $cid;
        $id = DB::insert('employees', $data);
        $this->linkPunches($cid, $data['pin'], $id);
        $n = DeviceSync::pushEmployee($data);
        clear_old();
        log_activity('employee.create', "Alta de empleado {$data['pin']} · {$data['first_name']}");
        flash('success', "Empleado dado de alta con el número <strong>{$data['pin']}</strong>."
            . ($n ? " Ya va en camino a {$n} reloj(es): registra su rostro o huella con ese número." : ''));
        redirect(input('another') ? 'employees/new' : 'employees/' . $id);
    }

    public function update(array $p): void
    {
        $company = Auth::requireCompany('manage');
        Csrf::verify();
        $cid  = (int) $company['id'];
        $emp  = $this->find((int) $p['id'], $cid);
        $data = $this->validated($cid, $emp);
        DB::update('employees', $data, 'id = :id', ['id' => $emp['id']]);
        clear_old();

        $msg = 'Cambios guardados.';
        if ($emp['active']) {
            if ($data['pin'] !== $emp['pin']) {
                DeviceSync::removeEmployee($emp);
                DB::run('UPDATE punches SET employee_id = NULL WHERE employee_id = ? AND pin = ?', [$emp['id'], $emp['pin']]);
                $this->linkPunches($cid, $data['pin'], (int) $emp['id']);
                $msg .= ' Cambió el número: hay que volver a registrar su rostro o huella en el reloj.';
            }
            $nameChanged = $data['first_name'] !== $emp['first_name'] || $data['last_name'] !== $emp['last_name'] || $data['card_number'] !== $emp['card_number'];
            if ($nameChanged || $data['pin'] !== $emp['pin']) DeviceSync::pushEmployee($data + ['company_id' => $cid]);
        }
        log_activity('employee.update', "Empleado {$data['pin']} actualizado");
        flash('success', $msg);
        redirect('employees/' . $emp['id']);
    }

    public function show(array $p): void
    {
        $company = Auth::requireCompany();
        $cid = (int) $company['id'];
        $emp = DB::one(
            'SELECT e.*, b.name branch_name, d.name department_name, s.name shift_name, s.start_time, s.end_time, s.work_days, s.tolerance_minutes
             FROM employees e LEFT JOIN branches b ON b.id = e.branch_id LEFT JOIN departments d ON d.id = e.department_id
             LEFT JOIN shifts s ON s.id = e.shift_id WHERE e.id = ? AND e.company_id = ?', [(int) $p['id'], $cid]
        );
        if (!$emp) { http_response_code(404); view('errors/404'); return; }

        $month = (string) input('month', company_now($company)->format('Y-m'));
        if (!preg_match('/^\d{4}-\d{2}$/', $month)) $month = company_now($company)->format('Y-m');
        $from = $month . '-01';
        $to   = date('Y-m-t', strtotime($from));
        $att  = Attendance::compute($company, $from, $to, ['employee_id' => $emp['id'], 'include_inactive' => true]);

        $this->render('app/employees/show', [
            'title'    => trim($emp['first_name'] . ' ' . $emp['last_name']),
            'pretitle' => 'Empleado #' . $emp['pin'],
            'emp'      => $emp,
            'month'    => $month,
            'days'     => $att['days'][$emp['id']] ?? [],
            'sum'      => $att['summary'][$emp['id']] ?? [],
            'biometrics' => DB::all(
                'SELECT du.*, COALESCE(d.alias, d.sn) device_name FROM device_users du JOIN devices d ON d.id = du.device_id
                 WHERE d.company_id = ? AND du.pin = ?', [$cid, $emp['pin']]
            ),
            'devices'  => DB::all('SELECT id, COALESCE(alias, sn) name FROM devices WHERE company_id = ?', [$cid]),
        ]);
    }

    public function toggle(array $p): void
    {
        $company = Auth::requireCompany('manage');
        Csrf::verify();
        $emp = $this->find((int) $p['id'], (int) $company['id']);
        if ($emp['active']) {
            DB::run('UPDATE employees SET active = 0, termination_date = COALESCE(termination_date, CURDATE()) WHERE id = ?', [$emp['id']]);
            $n = DeviceSync::removeEmployee($emp);
            log_activity('employee.deactivate', "Baja de empleado {$emp['pin']} · {$emp['first_name']}");
            flash('success', 'Empleado dado de baja.' . ($n ? ' Se quitará de los relojes (con su rostro y huella).' : '') . ' Su historial de asistencia se conserva.');
        } else {
            if (!$this->withinPlan($company)) back('employees');
            DB::run('UPDATE employees SET active = 1, termination_date = NULL WHERE id = ?', [$emp['id']]);
            $n = DeviceSync::pushEmployee($emp);
            log_activity('employee.activate', "Reactivación de empleado {$emp['pin']}");
            flash('success', 'Empleado reactivado.' . ($n ? ' Se volvió a enviar a los relojes: registra otra vez su rostro o huella.' : ''));
        }
        back('employees');
    }

    public function resync(array $p): void
    {
        $company = Auth::requireCompany('manage');
        Csrf::verify();
        $emp = $this->find((int) $p['id'], (int) $company['id']);
        $n = $emp['active'] ? DeviceSync::pushEmployee($emp) : 0;
        flash($n ? 'success' : 'warning', $n ? "Datos enviados de nuevo a {$n} reloj(es)." : 'No hay relojes a los que enviar o el empleado está inactivo.');
        redirect('employees/' . $emp['id']);
    }

    /** Da de alta, de golpe, los números que ya existen en el reloj. */
    public function importFromDevice(array $p): void
    {
        $company = Auth::requireCompany('manage');
        Csrf::verify();
        $cid  = (int) $company['id'];
        $pins = array_filter(array_map('strval', (array) ($_POST['pins'] ?? [])), static fn($x) => preg_match('/^[A-Za-z0-9]{1,20}$/', $x));
        $names = (array) ($_POST['names'] ?? []);
        $shift = DB::value('SELECT id FROM shifts WHERE company_id = ? AND is_default = 1 LIMIT 1', [$cid]);
        $branch = DB::value('SELECT id FROM branches WHERE company_id = ? ORDER BY id LIMIT 1', [$cid]);
        $used = (int) DB::value('SELECT COUNT(*) FROM employees WHERE company_id = ? AND active = 1', [$cid]);
        $max  = (int) ($company['max_employees'] ?? PHP_INT_MAX);
        $n = 0;
        foreach ($pins as $pin) {
            if ($used + $n >= $max) { flash('warning', "Se alcanzó el límite de {$max} empleados del plan."); break; }
            if (DB::value('SELECT 1 FROM employees WHERE company_id = ? AND pin = ?', [$cid, $pin])) continue;
            $name = trim((string) ($names[$pin] ?? '')) ?: 'Empleado ' . $pin;
            $parts = preg_split('/\s+/', $name, 2) ?: [$name];
            $id = DB::insert('employees', ['company_id' => $cid, 'pin' => $pin, 'first_name' => mb_substr($parts[0], 0, 80),
                'last_name' => isset($parts[1]) ? mb_substr($parts[1], 0, 80) : null, 'shift_id' => $shift ?: null, 'branch_id' => $branch ?: null]);
            $this->linkPunches($cid, $pin, $id);
            $n++;
        }
        log_activity('employee.import', "{$n} empleados importados desde el reloj");
        flash('success', "{$n} empleado(s) dados de alta desde el reloj. Sus checadas anteriores ya quedaron ligadas. Revisa sus nombres y horarios.");
        redirect('employees');
    }

    public function export(array $p): void
    {
        $company = Auth::requireCompany();
        $rows = DB::all(
            'SELECT e.pin, e.first_name, e.last_name, e.curp, e.position, b.name branch, d.name department, s.name shift, e.email, e.phone, e.hire_date, e.active
             FROM employees e LEFT JOIN branches b ON b.id = e.branch_id LEFT JOIN departments d ON d.id = e.department_id
             LEFT JOIN shifts s ON s.id = e.shift_id WHERE e.company_id = ? ORDER BY CAST(e.pin AS UNSIGNED)', [$company['id']]
        );
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="empleados.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Número', 'Nombre', 'Apellidos', 'CURP', 'Puesto', 'Sucursal', 'Departamento', 'Horario', 'Correo', 'Teléfono', 'Ingreso', 'Activo']);
        foreach ($rows as $r) { $r['active'] = $r['active'] ? 'Sí' : 'No'; fputcsv($out, array_values($r)); }
        fclose($out);
    }

    // ─────────────────────────────────────────────────────────────────

    private function validated(int $cid, ?array $emp): array
    {
        keep_old();
        $back = $emp ? 'employees/' . $emp['id'] . '/edit' : 'employees/new';
        $pin  = (string) input('pin');
        $errors = [];
        if (!preg_match('/^[0-9]{1,9}$/', $pin)) $errors[] = 'El número de checador debe ser numérico (hasta 9 dígitos).';
        elseif (DB::value('SELECT 1 FROM employees WHERE company_id = ? AND pin = ? AND id <> ?', [$cid, $pin, $emp['id'] ?? 0])) $errors[] = "El número {$pin} ya lo tiene otro empleado.";
        if (input('first_name') === '') $errors[] = 'El nombre es obligatorio.';
        $curp = strtoupper((string) input('curp'));
        if ($curp !== '' && !preg_match('/^[A-Z]{4}\d{6}[HMX][A-Z]{5}[A-Z0-9]\d$/', $curp)) $errors[] = 'La CURP no tiene un formato válido (18 caracteres).';
        if ($errors) { flash('error', implode('<br>', array_map('e', $errors))); redirect($back); }

        $own = static fn(string $table, $id) => $id && DB::value("SELECT 1 FROM `$table` WHERE id = ? AND company_id = ?", [(int) $id, $cid]) ? (int) $id : null;
        return [
            'pin'           => $pin,
            'first_name'    => mb_substr((string) input('first_name'), 0, 80),
            'last_name'     => mb_substr((string) input('last_name'), 0, 80) ?: null,
            'curp'          => $curp ?: null,
            'position'      => mb_substr((string) input('position'), 0, 80) ?: null,
            'work_mode'     => in_array(input('work_mode'), ['onsite', 'remote', 'hybrid'], true) ? input('work_mode') : 'onsite',
            'biometric_consent_at' => input('biometric_consent') ? ($emp['biometric_consent_at'] ?? date('Y-m-d H:i:s')) : null,
            'branch_id'     => $own('branches', input('branch_id')),
            'department_id' => $own('departments', input('department_id')),
            'shift_id'      => $own('shifts', input('shift_id')),
            'email'         => filter_var(input('email'), FILTER_VALIDATE_EMAIL) ?: null,
            'phone'         => mb_substr((string) input('phone'), 0, 30) ?: null,
            'hire_date'     => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) input('hire_date')) ? input('hire_date') : null,
            'card_number'   => preg_replace('/\D/', '', (string) input('card_number')) ?: null,
        ];
    }

    /** Liga checadas que llegaron antes de dar de alta al empleado. */
    private function linkPunches(int $cid, string $pin, int $empId): void
    {
        DB::run('UPDATE punches SET employee_id = ? WHERE company_id = ? AND pin = ? AND employee_id IS NULL', [$empId, $cid, $pin]);
    }

    private function withinPlan(array $company): bool
    {
        $used = (int) DB::value('SELECT COUNT(*) FROM employees WHERE company_id = ? AND active = 1', [$company['id']]);
        if ($company['max_employees'] !== null && $used >= (int) $company['max_employees']) {
            flash('error', "Tu plan {$company['plan_name']} permite {$company['max_employees']} empleados activos y ya tienes {$used}. Contacta a Attendio para ampliar tu plan.");
            return false;
        }
        return true;
    }

    private function find(int $id, int $cid): array
    {
        $e = DB::one('SELECT * FROM employees WHERE id = ? AND company_id = ?', [$id, $cid]);
        if (!$e) { http_response_code(404); view('errors/404'); exit; }
        return $e;
    }
}
