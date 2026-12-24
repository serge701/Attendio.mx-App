<?php
declare(strict_types=1);

/**
 * Configuración base. Para producción crea config/config.local.php
 * devolviendo solo las claves que cambian (se fusiona encima de esta).
 */
return [
    'app' => [
        'name'     => 'Attendio',
        'tagline'  => 'Control de asistencia en la nube',
        'debug'    => true,
        'timezone' => 'America/Mexico_City',   // zona del servidor (las empresas tienen la suya)
        // Dirección pública que se captura en el reloj (Menú › Comunicación › Servidor en la nube / ADMS).
        // Vacío = se toma del host de la petición.
        'adms_host' => '',
        'adms_port' => 80,
    ],
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => '3306',
        'name'    => 'attendio',
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    'session' => [
        'name'     => 'attendio_session',
        'lifetime' => 60 * 60 * 10,
    ],
    // LFT: desde 2027-01-01 la jornada ordinaria máxima es de 46 h semanales (Decreto 01/05/2026)
    'labor' => [
        'max_weekly_hours' => 46,
        'clarification_days' => 15,   // días para que el trabajador solicite aclaraciones
    ],
    'adms' => [
        'online_seconds'    => 180,   // sin conexión por más de esto → fuera de línea
        'duplicate_seconds' => 60,    // dos checadas del mismo PIN en menos de esto → duplicada
        'max_traffic_rows'  => 20000,
    ],
];
