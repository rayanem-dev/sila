<?php
declare(strict_types=1);
require __DIR__ . '/_chemins.php';
define('SILA_API', true);
header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff'); header('Content-Type: application/json; charset=utf-8');
try {
    require SILA_RACINE . '/src/bootstrap.php';
    require SILA_RACINE . '/src/api_inventaire.php';
    [$code, $rep] = api_inventaire((string)($_SERVER['REQUEST_METHOD'] ?? ''), (string)($_SERVER['REQUEST_URI'] ?? ''), $_SERVER, (string)file_get_contents('php://input', false, null, 0, 2_000_001));
} catch (Throwable $e) { error_log('api inventaire : ' . $e->getMessage()); $code = 503; $rep = null; }
http_response_code($code);
if ($rep !== null) echo json_encode($rep, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
