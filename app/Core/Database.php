<?php
declare(strict_types=1);

namespace App\Core;

use PDO;

final class Database
{
    private static ?PDO $pdo = null;

    public static function conn(): PDO
    {
        if (self::$pdo === null) {
            $c   = Config::get('db');
            $dsn = "mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset={$c['charset']}";
            try {
                self::$pdo = new PDO($dsn, $c['user'], $c['pass'], [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
                // NOW()/CURDATE() con la misma zona que PHP
                self::$pdo->exec("SET time_zone = '" . date('P') . "'");
            } catch (\PDOException $e) {
                throw new \RuntimeException('No se pudo conectar a MySQL (' . $e->getMessage() . '). ¿Corriste database/install.php?');
            }
        }
        return self::$pdo;
    }

    public static function all(string $sql, array $p = []): array
    {
        $st = self::conn()->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    public static function one(string $sql, array $p = []): ?array
    {
        $st = self::conn()->prepare($sql);
        $st->execute($p);
        $r = $st->fetch();
        return $r === false ? null : $r;
    }

    public static function value(string $sql, array $p = []): mixed
    {
        $st = self::conn()->prepare($sql);
        $st->execute($p);
        $v = $st->fetchColumn();
        return $v === false ? null : $v;
    }

    public static function run(string $sql, array $p = []): int
    {
        $st = self::conn()->prepare($sql);
        $st->execute($p);
        return $st->rowCount();
    }

    public static function insert(string $table, array $data): int
    {
        $cols = array_keys($data);
        $sql  = "INSERT INTO `$table` (`" . implode('`,`', $cols) . "`) VALUES (:" . implode(', :', $cols) . ')';
        self::conn()->prepare($sql)->execute($data);
        return (int) self::conn()->lastInsertId();
    }

    public static function update(string $table, array $data, string $where, array $wp = []): int
    {
        $sets = implode(', ', array_map(static fn($k) => "`$k` = :set_$k", array_keys($data)));
        $p    = [];
        foreach ($data as $k => $v) $p["set_$k"] = $v;
        $st = self::conn()->prepare("UPDATE `$table` SET $sets WHERE $where");
        $st->execute($p + $wp);
        return $st->rowCount();
    }
}
