<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Services\Adms;

/**
 * Endpoint ADMS (protocolo PUSH de ZKTeco). Lo llama el reloj, sin sesión:
 *   GET  /iclock/cdata?SN=..&options=all   → se presenta; respondemos su configuración
 *   POST /iclock/cdata?SN=..&table=ATTLOG  → checadas
 *   POST /iclock/cdata?SN=..&table=OPERLOG → usuarios / huellas / rostros dados de alta en el reloj
 *   GET  /iclock/getrequest?SN=..          → ¿hay órdenes? ("OK" = ninguna)
 *   POST /iclock/devicecmd?SN=..           → resultado de las órdenes
 */
class IclockController extends Controller
{
    private ?string $sn;
    private string $body;

    public function __construct()
    {
        $sn         = (string) ($_GET['SN'] ?? $_GET['sn'] ?? '');
        $this->sn   = preg_match('/^[A-Za-z0-9_-]{1,64}$/', $sn) ? $sn : null;
        $this->body = (string) file_get_contents('php://input');
    }

    public function cdataGet(array $p): void
    {
        if (!$this->sn) { $this->reply('ERROR: falta SN', 400); return; }
        $d = Adms::device($this->sn, $this->ip());
        Adms::touch($this->sn, $this->ip(), ['push_version' => $_GET['pushver'] ?? '']);

        $stamp   = $d['attlog_stamp'] ?: '0';
        $opStamp = $d['operlog_stamp'] ?: '0';
        $this->reply(implode("\n", [
            'GET OPTION FROM: ' . $this->sn,
            'ATTLOGStamp=' . $stamp,
            'OPERLOGStamp=' . $opStamp,
            'ATTPHOTOStamp=None',
            'Stamp=' . $stamp,
            'OpStamp=' . $opStamp,
            'PhotoStamp=0',
            'ErrorDelay=30',
            'Delay=10',
            'TransTimes=00:00;14:05',
            'TransInterval=1',
            'TransFlag=TransData AttLog OpLog EnrollUser ChgUser EnrollFP ChgFP FACE UserPic',
            'TimeZone=' . Adms::tzOffset($d['timezone'] ?? null),
            'Realtime=1',
            'Encrypt=None',
            'ServerVer=2.4.1',
        ]) . "\n");
    }

    public function cdataPost(array $p): void
    {
        if (!$this->sn) { $this->reply('ERROR: falta SN', 400); return; }
        $d     = Adms::device($this->sn, $this->ip());
        $table = strtoupper((string) ($_GET['table'] ?? ''));
        $stamp = (string) ($_GET['Stamp'] ?? $_GET['stamp'] ?? '');

        if (!Adms::accepts($d)) {
            Adms::touch($this->sn, $this->ip());
            // Sin "OK" el reloj conserva la información y la reintenta más tarde
            $why = !$d['company_id'] ? 'dispositivo sin asignar' : 'servicio no disponible';
            $this->reply('ERROR: ' . $why, 403);
            return;
        }

        switch ($table) {
            case 'ATTLOG':
                [$received] = Adms::storePunches($d, $this->body);
                Adms::touch($this->sn, $this->ip(), ['attlog_stamp' => $stamp]);
                $this->reply('OK: ' . $received . "\n");
                return;
            case 'OPERLOG':
            case 'USERINFO':
            case 'BIODATA':
            case 'FINGERTMP':
                $n = Adms::storeUserData($d, $this->body, $table);
                Adms::touch($this->sn, $this->ip(), $table === 'OPERLOG' ? ['operlog_stamp' => $stamp] : []);
                $this->reply('OK: ' . $n . "\n");
                return;
            default:
                // ATTPHOTO, options, etc.: se aceptan y se ignoran
                Adms::touch($this->sn, $this->ip());
                $this->reply("OK\n");
        }
    }

    public function getrequest(array $p): void
    {
        if (!$this->sn) { $this->reply('ERROR: falta SN', 400); return; }
        $d = Adms::device($this->sn, $this->ip());
        Adms::touch($this->sn, $this->ip(), Adms::parseInfo((string) ($_GET['INFO'] ?? $_GET['info'] ?? '')));
        $cmds = Adms::accepts($d) ? Adms::takeCommands((int) $d['id']) : '';
        $this->reply($cmds !== '' ? $cmds : "OK\n");
    }

    public function devicecmd(array $p): void
    {
        if (!$this->sn) { $this->reply('ERROR: falta SN', 400); return; }
        $d = Adms::device($this->sn, $this->ip());
        Adms::touch($this->sn, $this->ip());
        Adms::confirmCommands((int) $d['id'], $this->body);
        $this->reply("OK\n");
    }

    /** /iclock/ping, /iclock/registry, etc. */
    public function other(array $p): void
    {
        if ($this->sn) {
            Adms::device($this->sn, $this->ip());
            Adms::touch($this->sn, $this->ip());
        }
        $this->reply("OK\n");
    }

    private function reply(string $text, int $code = 200): void
    {
        try {
            Adms::logTraffic($this->sn, $_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '',
                $this->body, $text, $code, $this->ip());
        } catch (\Throwable $e) {
            error_log('ADMS log: ' . $e->getMessage());
        }
        http_response_code($code);
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: no-store');
        header('Content-Length: ' . strlen($text));
        echo $text;
    }

    private function ip(): ?string
    {
        return $_SERVER['REMOTE_ADDR'] ?? null;
    }
}
