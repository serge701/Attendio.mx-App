<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;

/**
 * Mantiene a los empleados de la empresa al día en todos sus relojes:
 * altas, cambios de nombre y bajas se convierten en órdenes ADMS en cola.
 */
final class DeviceSync
{
    /** Nombre como lo acepta el reloj: sin acentos ni símbolos, máx. 24 caracteres. */
    public static function deviceName(string $name): string
    {
        $t = strtr($name, ['á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u','ü'=>'u','ñ'=>'n',
                           'Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U','Ü'=>'U','Ñ'=>'N']);
        $t = preg_replace('/[^A-Za-z0-9 .\-]/', '', $t) ?? '';
        return mb_substr(trim(preg_replace('/\s+/', ' ', $t) ?? ''), 0, 24);
    }

    /** Alta/actualización: no toca huellas ni rostros ya registrados. */
    public static function upsertCommand(array $emp): string
    {
        $name = self::deviceName(trim($emp['first_name'] . ' ' . ($emp['last_name'] ?? '')));
        $card = preg_replace('/\D/', '', (string) ($emp['card_number'] ?? '')) ?? '';
        return "DATA UPDATE USERINFO PIN={$emp['pin']}\tName={$name}\tPri=0\tPasswd=\tCard={$card}\tGrp=1\tTZ=0000000100000000\tVerify=0";
    }

    public static function deleteCommand(string $pin): string
    {
        return "DATA DELETE USERINFO PIN={$pin}";
    }

    /** IDs de los relojes asignados y habilitados de la empresa. */
    public static function companyDevices(int $companyId): array
    {
        return array_map('intval', array_column(
            Database::all('SELECT id FROM devices WHERE company_id = ? AND enabled = 1', [$companyId]), 'id'
        ));
    }

    public static function pushEmployee(array $emp): int
    {
        $ids = self::companyDevices((int) $emp['company_id']);
        $cmd = self::upsertCommand($emp);
        $by  = Auth::user()['name'] ?? 'sistema';
        foreach ($ids as $id) Adms::queue($id, $cmd, 'Alta/cambio · ' . $emp['pin'] . ' ' . $emp['first_name'], $by);
        return count($ids);
    }

    public static function removeEmployee(array $emp): int
    {
        $ids = self::companyDevices((int) $emp['company_id']);
        $by  = Auth::user()['name'] ?? 'sistema';
        foreach ($ids as $id) Adms::queue($id, self::deleteCommand((string) $emp['pin']), 'Baja · ' . $emp['pin'] . ' ' . $emp['first_name'], $by);
        return count($ids);
    }

    /** Manda todos los empleados activos a un reloj (instalación nueva o reemplazo). */
    public static function pushAll(int $deviceId, int $companyId): int
    {
        $by = Auth::user()['name'] ?? 'sistema';
        $emps = Database::all('SELECT * FROM employees WHERE company_id = ? AND active = 1 ORDER BY CAST(pin AS UNSIGNED), pin', [$companyId]);
        foreach ($emps as $e) Adms::queue($deviceId, self::upsertCommand($e), 'Alta/cambio · ' . $e['pin'] . ' ' . $e['first_name'], $by);
        return count($emps);
    }

    /** Siguiente PIN libre de la empresa. */
    public static function nextPin(int $companyId): string
    {
        $max = (int) Database::value("SELECT MAX(CAST(pin AS UNSIGNED)) FROM employees WHERE company_id = ? AND pin REGEXP '^[0-9]+$'", [$companyId]);
        return (string) ($max + 1);
    }
}
