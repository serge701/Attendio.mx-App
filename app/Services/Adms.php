<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Database;

/**
 * Lógica del protocolo ADMS (PUSH) de ZKTeco, multi-empresa.
 *
 * Un reloj se identifica solo por su número de serie (SN):
 *   1. Se conecta por primera vez → queda registrado "sin asignar" (company_id NULL).
 *   2. El administrador de la plataforma lo asocia a una empresa (o lo dio de alta antes con su SN).
 *   3. Desde entonces sus checadas entran a esa empresa.
 * Mientras no esté asignado, o si la empresa está suspendida, se le contesta con error
 * a las checadas: el reloj las conserva y las reenvía cuando se le acepten. Nada se pierde.
 */
final class Adms
{
    /** Busca el reloj por SN; si no existe lo registra sin asignar. */
    public static function device(string $sn, ?string $ip): array
    {
        $d = self::find($sn);
        if (!$d) {
            Database::run('INSERT IGNORE INTO devices (sn, ip, last_seen_at) VALUES (?, ?, NOW())', [$sn, $ip]);
            $d = self::find($sn);
        }
        return $d;
    }

    private static function find(string $sn): ?array
    {
        return Database::one(
            'SELECT d.*, c.status AS company_status, c.timezone, c.name AS company_name
             FROM devices d LEFT JOIN companies c ON c.id = d.company_id WHERE d.sn = ?', [$sn]
        );
    }

    /** ¿Se aceptan sus checadas? */
    public static function accepts(array $d): bool
    {
        return $d['company_id'] && (int) $d['enabled'] === 1 && in_array($d['company_status'], ['trial', 'active'], true);
    }

    public static function touch(string $sn, ?string $ip, array $extra = []): void
    {
        $sets = ['last_seen_at = NOW()', 'ip = :ip'];
        $p    = ['sn' => $sn, 'ip' => $ip];
        $allowed = ['push_version' => 20, 'attlog_stamp' => 30, 'operlog_stamp' => 30, 'info_raw' => 255,
                    'firmware' => 60, 'user_count' => 0, 'fp_count' => 0, 'face_count' => 0, 'log_count' => 0, 'model' => 60];
        foreach ($allowed as $k => $len) {
            if (!isset($extra[$k]) || $extra[$k] === '') continue;
            $sets[] = "$k = :$k";
            $p[$k]  = $len === 0 ? (int) $extra[$k] : mb_substr((string) $extra[$k], 0, $len);
        }
        Database::run('UPDATE devices SET ' . implode(', ', $sets) . ' WHERE sn = :sn', $p);
    }

    /** INFO=Ver 8.0.4,usuarios,huellas,checadas,ip,algoritmo huella,algoritmo rostro,rostros req,rostros,... */
    public static function parseInfo(string $info): array
    {
        if ($info === '') return [];
        $f   = explode(',', $info);
        $out = ['info_raw' => $info];
        if (isset($f[0])) $out['firmware'] = trim($f[0]);
        if (isset($f[1]) && is_numeric($f[1])) $out['user_count'] = (int) $f[1];
        if (isset($f[2]) && is_numeric($f[2])) $out['fp_count'] = (int) $f[2];
        if (isset($f[3]) && is_numeric($f[3])) $out['log_count'] = (int) $f[3];
        if (isset($f[8]) && is_numeric($f[8])) $out['face_count'] = (int) $f[8];
        return $out;
    }

    /** Desfase en horas de la zona de la empresa (lo usa el reloj para su hora). */
    public static function tzOffset(?string $tz): int
    {
        try {
            $z = new \DateTimeZone($tz ?: Config::get('app.timezone'));
            return (int) round($z->getOffset(new \DateTime('now', $z)) / 3600);
        } catch (\Throwable) {
            return (int) round(((int) date('Z')) / 3600);
        }
    }

    // ── Checadas ─────────────────────────────────────────────────────

    /**
     * Guarda las líneas de ATTLOG: "PIN\tAAAA-MM-DD HH:MM:SS\testado\tverificación\t…".
     * Devuelve [recibidas, nuevas].
     */
    public static function storePunches(array $d, string $body): array
    {
        $db   = Database::conn();
        $cid  = (int) $d['company_id'];
        $dup  = (int) Config::get('adms.duplicate_seconds', 60);
        $emps = Database::all('SELECT pin, id FROM employees WHERE company_id = ?', [$cid]);
        $map  = array_column($emps, 'id', 'pin');

        $ins = $db->prepare(
            'INSERT IGNORE INTO punches (company_id, device_id, employee_id, pin, punched_at, state, verify_type, is_ignored, note, raw_line)
             VALUES (:c, :d, :e, :pin, :at, :st, :v, :ign, :note, :raw)'
        );
        $near = $db->prepare(
            'SELECT punched_at FROM punches WHERE company_id = :c AND pin = :pin AND is_ignored = 0
               AND punched_at BETWEEN :a AND :b LIMIT 1'
        );

        $received = 0;
        $new      = 0;
        foreach (preg_split('/\r\n|\r|\n/', $body) as $line) {
            if (trim($line) === '') continue;
            $f   = explode("\t", $line);
            $pin = trim($f[0] ?? '');
            $at  = trim($f[1] ?? '');
            if (ctype_digit($at)) $at = date('Y-m-d H:i:s', (int) $at);
            if ($pin === '' || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}(:\d{2})?$/', $at)) continue;
            if (strlen($at) === 16) $at .= ':00';
            $received++;

            $ts = strtotime($at);
            $near->execute(['c' => $cid, 'pin' => $pin, 'a' => date('Y-m-d H:i:s', $ts - $dup), 'b' => date('Y-m-d H:i:s', $ts + $dup)]);
            $prev = $near->fetchColumn();
            $isDup = $prev !== false && $prev !== $at;

            $ins->execute([
                'c' => $cid, 'd' => (int) $d['id'], 'e' => $map[$pin] ?? null, 'pin' => mb_substr($pin, 0, 20), 'at' => $at,
                'st' => is_numeric($f[2] ?? null) ? (int) $f[2] : null,
                'v'  => is_numeric($f[3] ?? null) ? (int) $f[3] : null,
                'ign' => $isDup ? 1 : 0,
                'note' => $isDup ? 'Duplicada (misma persona en menos de ' . $dup . ' s)' : null,
                'raw' => mb_substr($line, 0, 255),
            ]);
            $new += $ins->rowCount();
        }
        return [$received, $new];
    }

    // ── Usuarios dentro del reloj (OPERLOG / USERINFO / BIODATA) ─────

    /** Registra usuarios y biometría que el reloj reporta. Devuelve cuántas líneas leyó. */
    public static function storeUserData(array $d, string $body, string $table): int
    {
        $n = 0;
        foreach (preg_split('/\r\n|\r|\n/', $body) as $line) {
            $line = trim($line);
            if ($line === '') continue;
            $n++;
            $kind = strtoupper(strtok($line, " \t") ?: '');
            if (!in_array($kind, ['USER', 'FP', 'FACE', 'BIODATA', 'BIOPHOTO', 'USERPIC'], true)) {
                // En table=USERINFO algunas versiones mandan "PIN=1\tName=…" sin prefijo
                if ($table === 'USERINFO' && str_starts_with(strtoupper($line), 'PIN=')) $kind = 'USER';
                else continue;
            } else {
                $line = ltrim(substr($line, strlen($kind)));
            }
            $kv = [];
            foreach (explode("\t", $line) as $pair) {
                $pos = strpos($pair, '=');
                if ($pos !== false) $kv[strtoupper(trim(substr($pair, 0, $pos)))] = substr($pair, $pos + 1);
            }
            $pin = trim((string) ($kv['PIN'] ?? ''));
            if ($pin === '') continue;

            $row = ['device_id' => (int) $d['id'], 'pin' => mb_substr($pin, 0, 20)];
            $upd = [];
            switch ($kind) {
                case 'USER':
                    $row['name'] = mb_substr((string) ($kv['NAME'] ?? ''), 0, 60);
                    $row['privilege'] = is_numeric($kv['PRI'] ?? null) ? (int) $kv['PRI'] : null;
                    $row['card'] = mb_substr((string) ($kv['CARD'] ?? ''), 0, 30) ?: null;
                    $upd = ['name', 'privilege', 'card'];
                    break;
                case 'FP':   $row['has_fp'] = 1; $upd = ['has_fp']; break;
                case 'FACE': case 'BIOPHOTO': case 'USERPIC': $row['has_face'] = 1; $upd = ['has_face']; break;
                case 'BIODATA':
                    $type = (int) ($kv['TYPE'] ?? 0);
                    $col  = match (true) { $type === 1 => 'has_fp', in_array($type, [2, 9], true) => 'has_face', $type === 8 => 'has_palm', default => null };
                    if (!$col) continue 2;
                    $row[$col] = 1; $upd = [$col];
                    break;
            }
            $cols = array_keys($row);
            $sql  = 'INSERT INTO device_users (`' . implode('`,`', $cols) . '`) VALUES (:' . implode(', :', $cols) . ') ON DUPLICATE KEY UPDATE '
                  . implode(', ', array_map(static fn($c) => "`$c` = VALUES(`$c`)", $upd));
            Database::run($sql, $row);
        }
        return $n;
    }

    // ── Cola de órdenes ──────────────────────────────────────────────

    public static function queue(int $deviceId, string $command, string $description, string $by = ''): int
    {
        return Database::insert('device_commands', [
            'device_id' => $deviceId, 'command' => $command,
            'description' => mb_substr($description, 0, 160), 'created_by' => mb_substr($by, 0, 120),
        ]);
    }

    /** Órdenes pendientes en formato "C:<id>:<orden>"; las marca como enviadas. */
    public static function takeCommands(int $deviceId, int $max = 40): string
    {
        $rows = Database::all("SELECT id, command FROM device_commands WHERE device_id = ? AND status = 'pending' ORDER BY id LIMIT " . max(1, $max), [$deviceId]);
        $out = '';
        $ids = [];
        foreach ($rows as $c) {
            $line = 'C:' . $c['id'] . ':' . $c['command'] . "\n";
            if (strlen($out) + strlen($line) > 40000) break;
            $out  .= $line;
            $ids[] = (int) $c['id'];
        }
        if ($ids) Database::run("UPDATE device_commands SET status = 'sent', sent_at = NOW() WHERE id IN (" . implode(',', $ids) . ')');
        return $out;
    }

    /** Respuestas "ID=5&Return=0&CMD=DATA" (una por línea o en varias líneas). */
    public static function confirmCommands(int $deviceId, string $body): int
    {
        if (!str_contains($body, '&') && preg_match('/^ID=/m', $body)) {
            $body = preg_replace('/\r?\n(?!ID=)/', '&', $body) ?? $body;
        }
        $n = 0;
        foreach (preg_split('/\r\n|\r|\n/', $body) as $line) {
            if (!str_contains($line, 'ID=')) continue;
            parse_str($line, $p);
            if (!isset($p['ID']) || !is_numeric($p['ID'])) continue;
            $ret = (int) ($p['Return'] ?? 0);
            Database::run(
                'UPDATE device_commands SET status = :s, response = :r, responded_at = NOW() WHERE id = :id AND device_id = :d',
                ['s' => $ret >= 0 ? 'ok' : 'error', 'r' => mb_substr($line, 0, 255), 'id' => (int) $p['ID'], 'd' => $deviceId]
            );
            $n++;
        }
        return $n;
    }

    // ── Bitácora de tráfico ──────────────────────────────────────────

    public static function logTraffic(?string $sn, string $method, string $path, string $body, string $resp, int $code, ?string $ip): void
    {
        Database::run(
            'INSERT INTO device_traffic (sn, method, path, body, response, http_code, ip) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$sn, $method, mb_substr($path, 0, 255), mb_substr($body, 0, 4000), mb_substr($resp, 0, 2000), $code, $ip]
        );
        if (random_int(1, 100) === 1) {
            $keep = (int) Config::get('adms.max_traffic_rows', 20000);
            Database::conn()->exec("DELETE FROM device_traffic WHERE id < (SELECT m FROM (SELECT MAX(id) - $keep AS m FROM device_traffic) x)");
        }
    }
}
