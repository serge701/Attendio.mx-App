<?php
declare(strict_types=1);

/**
 * Instalador de Attendio (solo línea de comandos).
 *
 *   php database/install.php           → crea la base, las tablas y el administrador (admin / admin123)
 *   php database/install.php --demo    → además, una empresa de demostración con empleados, reloj y checadas
 *   php database/install.php --fresh   → BORRA la base attendio y la crea de nuevo (solo desarrollo)
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Solo por línea de comandos.'); }

define('BASE_DIR', dirname(__DIR__));
spl_autoload_register(static function (string $c): void {
    if (str_starts_with($c, 'App\\') && is_file($f = BASE_DIR . '/app/' . str_replace('\\', '/', substr($c, 4)) . '.php')) require $f;
});
App\Core\Config::boot();
require BASE_DIR . '/app/Core/helpers.php';

$args = array_slice($argv, 1);
$cfg  = App\Core\Config::get('db');
$pdo  = new PDO("mysql:host={$cfg['host']};port={$cfg['port']};charset=utf8mb4", $cfg['user'], $cfg['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db   = $cfg['name'];

if (in_array('--fresh', $args, true)) {
    $pdo->exec("DROP DATABASE IF EXISTS `$db`");
    echo "· Base `$db` eliminada\n";
}
$exists = (bool) $pdo->query("SHOW DATABASES LIKE " . $pdo->quote($db))->fetchColumn();
if (!$exists) {   // en hosting compartido la base ya existe (se crea en cPanel)
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
}
$pdo->exec("USE `$db`");

$hasTables = $exists && (bool) $pdo->query("SHOW TABLES LIKE 'companies'")->fetchColumn();
if (!$hasTables) {
    $sql = file_get_contents(__DIR__ . '/schema.sql');
    foreach (array_filter(array_map('trim', preg_split('/;\s*$/m', $sql))) as $stmt) {
        if (preg_replace('/^\s*--.*$/m', '', $stmt) !== '' && trim(preg_replace('/^\s*--.*$/m', '', $stmt)) !== '') $pdo->exec($stmt);
    }
    echo "· Tablas creadas\n";
} else {
    echo "· Las tablas ya existían (usa --fresh para empezar de cero)\n";
}

$pdo->exec("SET time_zone = '" . date('P') . "'");
if (!$pdo->query("SELECT 1 FROM users WHERE username = 'admin'")->fetchColumn()) {
    $pdo->prepare("INSERT INTO users (company_id, name, username, email, password_hash, role) VALUES (NULL, 'Administrador Attendio', 'admin', NULL, ?, 'superadmin')")
        ->execute([password_hash('admin123', PASSWORD_DEFAULT)]);
    echo "· Administrador de plataforma creado: admin / admin123\n";
}

if (in_array('--demo', $args, true)) {
    if ($pdo->query("SELECT 1 FROM devices WHERE sn = 'DEMO7232460001'")->fetchColumn()) {
        echo "· La demostración ya estaba cargada\n";
    } else {
        seedDemo($pdo);
    }
}
echo "\nListo. Entra al sistema y cambia la contraseña de admin en Mi perfil.\n";

function seedDemo(PDO $pdo): void
{
    $tz = 'America/Mexico_City';
    $ins = static function (string $table, array $row) use ($pdo): int {
        $cols = array_keys($row);
        $pdo->prepare("INSERT INTO `$table` (`" . implode('`,`', $cols) . '`) VALUES (:' . implode(', :', $cols) . ')')->execute($row);
        return (int) $pdo->lastInsertId();
    };

    $cid = $ins('companies', [
        'name' => 'Panadería La Espiga', 'legal_name' => 'La Espiga Panificadora S.A. de C.V.', 'tax_id' => 'EPA190312AB1',
        'employer_registration' => 'Y5412345103', 'contact_name' => 'Laura Méndez', 'email' => 'contacto@laespiga.mx', 'phone' => '55 1234 5678',
        'address' => 'Av. Juárez 120, Centro, CDMX', 'timezone' => $tz, 'plan_id' => 2, 'status' => 'active', 'billing_day' => 5,
        'privacy_notice' => 'La Espiga Panificadora utiliza el rostro o la huella de sus trabajadores únicamente para registrar su jornada laboral. Los datos se resguardan en el reloj checador y no se comparten con terceros.',
    ]);
    $ins('users', ['company_id' => $cid, 'name' => 'Laura Méndez', 'username' => 'espiga', 'email' => 'laura@laespiga.mx',
        'password_hash' => password_hash('espiga123', PASSWORD_DEFAULT), 'role' => 'owner']);
    $b1 = $ins('branches', ['company_id' => $cid, 'name' => 'Matriz Centro', 'address' => 'Av. Juárez 120']);
    $b2 = $ins('branches', ['company_id' => $cid, 'name' => 'Sucursal Roma', 'address' => 'Álvaro Obregón 45']);
    $dp = [];
    foreach (['Producción', 'Mostrador', 'Reparto', 'Administración'] as $d) $dp[$d] = $ins('departments', ['company_id' => $cid, 'name' => $d]);
    $s1 = $ins('shifts', ['company_id' => $cid, 'name' => 'Matutino', 'start_time' => '06:00:00', 'end_time' => '14:00:00', 'tolerance_minutes' => 10, 'work_days' => '1,2,3,4,5,6', 'is_default' => 0]);
    $s2 = $ins('shifts', ['company_id' => $cid, 'name' => 'Oficina', 'start_time' => '09:00:00', 'end_time' => '18:00:00', 'tolerance_minutes' => 10, 'work_days' => '1,2,3,4,5', 'is_default' => 1]);
    $s3 = $ins('shifts', ['company_id' => $cid, 'name' => 'Vespertino', 'start_time' => '14:00:00', 'end_time' => '21:00:00', 'tolerance_minutes' => 10, 'work_days' => '2,3,4,5,6,7', 'is_default' => 0]);

    $dev1 = $ins('devices', ['company_id' => $cid, 'branch_id' => $b1, 'sn' => 'DEMO7232460001', 'alias' => 'Entrada Matriz', 'firmware' => 'Ver 8.0.4.7-20230712',
        'push_version' => '2.4.1', 'ip' => '187.190.10.25', 'last_seen_at' => date('Y-m-d H:i:s', time() - 25), 'user_count' => 10, 'fp_count' => 6, 'face_count' => 9, 'log_count' => 2140, 'assigned_at' => date('Y-m-d H:i:s', strtotime('-30 days'))]);
    $dev2 = $ins('devices', ['company_id' => $cid, 'branch_id' => $b2, 'sn' => 'DEMO7232460002', 'alias' => 'Sucursal Roma', 'firmware' => 'Ver 8.0.4.7-20230712',
        'push_version' => '2.4.1', 'ip' => '201.141.77.3', 'last_seen_at' => date('Y-m-d H:i:s', time() - 7200), 'user_count' => 4, 'fp_count' => 2, 'face_count' => 4, 'log_count' => 610, 'assigned_at' => date('Y-m-d H:i:s', strtotime('-20 days'))]);
    // Un reloj recién conectado, esperando empresa
    $ins('devices', ['sn' => 'CQZ7232460777', 'ip' => '189.203.5.90', 'firmware' => 'Ver 8.0.4.3', 'last_seen_at' => date('Y-m-d H:i:s', time() - 40)]);

    $people = [
        ['María', 'Rodríguez Pérez', 'Maestra panadera', 'Producción', $s1, $b1], ['José', 'López García', 'Panadero', 'Producción', $s1, $b1],
        ['Ana', 'Gómez Torres', 'Cajera', 'Mostrador', $s2, $b1], ['Luis', 'Hernández Ruiz', 'Repartidor', 'Reparto', $s1, $b1],
        ['Carmen', 'Martínez Soto', 'Pastelera', 'Producción', $s1, $b1], ['Jorge', 'Ramírez Cruz', 'Ayudante general', 'Producción', $s1, $b1],
        ['Sofía', 'Flores Díaz', 'Encargada de tienda', 'Mostrador', $s3, $b2], ['Ricardo', 'Morales Vega', 'Contador', 'Administración', $s2, $b1],
        ['Daniela', 'Castillo Reyes', 'Cajera', 'Mostrador', $s3, $b2], ['Pedro', 'Jiménez Ortiz', 'Repartidor', 'Reparto', $s1, $b2],
        ['Valeria', 'Navarro Luna', 'Mostrador', 'Mostrador', $s3, $b2], ['Fernando', 'Aguilar Mora', 'Panadero', 'Producción', $s1, $b1],
    ];
    $emps = [];
    foreach ($people as $i => [$fn, $ln, $pos, $dept, $shift, $branch]) {
        $pin = (string) ($i + 1);
        $curp = strtoupper(substr($ln, 0, 2) . substr(explode(' ', $ln)[1] ?? 'X', 0, 1) . substr($fn, 0, 1)) . sprintf('%02d%02d%02d', 85 + $i % 12, 1 + $i % 12, 1 + $i * 2) . ($i % 2 ? 'H' : 'M') . 'DFRRS' . 'A' . ($i % 10);
        $curp = strtr($curp, ['Í' => 'I', 'Á' => 'A', 'É' => 'E', 'Ó' => 'O', 'Ú' => 'U', 'Ñ' => 'N']);
        $id = $ins('employees', ['company_id' => $cid, 'pin' => $pin, 'first_name' => $fn, 'last_name' => $ln, 'curp' => $curp, 'position' => $pos,
            'department_id' => $dp[$dept], 'shift_id' => $shift, 'branch_id' => $branch, 'hire_date' => date('Y-m-d', strtotime('-' . (60 + $i * 37) . ' days')),
            'biometric_consent_at' => date('Y-m-d H:i:s', strtotime('-40 days')), 'work_mode' => $pos === 'Contador' ? 'hybrid' : 'onsite']);
        $emps[] = ['id' => $id, 'pin' => $pin, 'shift' => $shift, 'branch' => $branch, 'name' => "$fn $ln"];
        $dev = $branch === $b1 ? $dev1 : $dev2;
        $pdo->prepare('INSERT INTO device_users (device_id, pin, name, privilege, has_fp, has_face) VALUES (?, ?, ?, 0, ?, ?)')
            ->execute([$dev, $pin, substr("$fn $ln", 0, 24), $i % 2, $i === 9 ? 0 : 1]);
    }
    // Un número que checa en el reloj pero no está dado de alta
    $pdo->prepare('INSERT INTO device_users (device_id, pin, name, privilege, has_face) VALUES (?, ?, ?, 0, 1)')->execute([$dev1, '25', 'Roberto Suplente']);

    $shifts = [];
    foreach ($pdo->query("SELECT * FROM shifts WHERE company_id = $cid") as $s) $shifts[$s['id']] = $s;

    // Checadas de los últimos 21 días
    $now = new DateTimeImmutable('now', new DateTimeZone($tz));
    $nowStr = $now->format('Y-m-d H:i:s');
    $punch = $pdo->prepare('INSERT IGNORE INTO punches (company_id, device_id, employee_id, pin, punched_at, verify_type, raw_line, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    mt_srand(42);
    for ($d = 21; $d >= 0; $d--) {
        $date = $now->modify("-$d days")->format('Y-m-d');
        $dow = (int) date('N', strtotime($date));
        foreach ($emps as $k => $e) {
            $s = $shifts[$e['shift']];
            if (!in_array($dow, array_map('intval', explode(',', $s['work_days'])), true)) continue;
            if (mt_rand(1, 100) <= 4) continue;                         // falta
            $start = strtotime("$date {$s['start_time']}");
            $end = strtotime("$date {$s['end_time']}");
            $late = mt_rand(1, 100) <= ($k === 3 ? 35 : 10) ? mt_rand(11, 40) : -mt_rand(0, 14);
            $times = [$start + $late * 60 + mt_rand(0, 59)];
            if ($end - $start >= 8 * 3600) {                             // salida a comer
                $lunch = $start + 4 * 3600 + mt_rand(0, 3600);
                $times[] = $lunch;
                $times[] = $lunch + mt_rand(30, 60) * 60;
            }
            $out = $end + mt_rand(-10, 45) * 60;
            if (mt_rand(1, 100) > 3) $times[] = $out;                    // a veces olvida checar salida
            $dev = $e['branch'] === $b1 ? $dev1 : $dev2;
            foreach ($times as $t) {
                $at = date('Y-m-d H:i:s', $t);
                if ($at > $nowStr) continue;
                $verify = $k === 9 ? 1 : (mt_rand(1, 10) > 2 ? 15 : 1);
                $punch->execute([$cid, $dev, $e['id'], $e['pin'], $at, $verify, "{$e['pin']}\t$at\t0\t$verify\t0\t0\t0", $at]);
            }
        }
        if ($d < 6 && $dow <= 6) {                                       // el suplente sin alta
            $at = "$date 06:" . sprintf('%02d', mt_rand(0, 20)) . ':00';
            if ($at <= $nowStr) $punch->execute([$cid, $dev1, null, '25', $at, 15, "25\t$at\t0\t15", $at]);
        }
    }
    // Incidencias
    $ins('incidents', ['company_id' => $cid, 'employee_id' => $emps[4]['id'], 'type' => 'vacation', 'date_from' => $now->modify('-9 days')->format('Y-m-d'),
        'date_to' => $now->modify('-5 days')->format('Y-m-d'), 'note' => 'Vacaciones 2026', 'created_by' => 'Laura Méndez']);
    $pdo->prepare('DELETE FROM punches WHERE employee_id = ? AND punched_at BETWEEN ? AND ?')
        ->execute([$emps[4]['id'], $now->modify('-9 days')->format('Y-m-d') . ' 00:00:00', $now->modify('-5 days')->format('Y-m-d') . ' 23:59:59']);
    $ins('incidents', ['company_id' => $cid, 'employee_id' => $emps[1]['id'], 'type' => 'sick', 'date_from' => $now->modify('-3 days')->format('Y-m-d'),
        'date_to' => $now->modify('-3 days')->format('Y-m-d'), 'note' => 'Incapacidad IMSS folio 88123', 'created_by' => 'Laura Méndez']);

    // Segunda empresa en prueba y cobranza
    $c2 = $ins('companies', ['name' => 'Taller Mecánico Hermanos Ruiz', 'contact_name' => 'Arturo Ruiz', 'email' => 'aruiz@tallerruiz.mx', 'timezone' => 'America/Monterrey',
        'plan_id' => 1, 'status' => 'trial', 'trial_ends_at' => $now->modify('+5 days')->format('Y-m-d')]);
    $ins('users', ['company_id' => $c2, 'name' => 'Arturo Ruiz', 'username' => 'tallerruiz', 'password_hash' => password_hash('ruiz1234', PASSWORD_DEFAULT), 'role' => 'owner']);
    $ins('branches', ['company_id' => $c2, 'name' => 'Matriz']);
    $ins('departments', ['company_id' => $c2, 'name' => 'General']);
    $ins('shifts', ['company_id' => $c2, 'name' => 'Horario general', 'is_default' => 1]);
    $prev = $now->modify('first day of last month')->format('Y-m');
    $ins('invoices', ['company_id' => $cid, 'period' => $prev, 'plan_name' => 'Profesional', 'amount' => 899, 'status' => 'paid', 'due_date' => $prev . '-10', 'paid_at' => $prev . '-08 12:00:00', 'payment_ref' => 'SPEI 7781']);
    $ins('invoices', ['company_id' => $cid, 'period' => $now->format('Y-m'), 'plan_name' => 'Profesional', 'amount' => 899, 'status' => 'pending', 'due_date' => $now->format('Y-m') . '-10']);

    echo "· Demostración cargada: «Panadería La Espiga» (usuario espiga / espiga123), 12 empleados, 2 relojes y 3 semanas de checadas\n";
    echo "· Empresa en prueba: «Taller Mecánico Hermanos Ruiz» (tallerruiz / ruiz1234) y un reloj sin asignar (CQZ7232460777)\n";
}
