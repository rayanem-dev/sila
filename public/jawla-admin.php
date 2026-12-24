<?php
// API d'administration de la console JawlaDev : /jawla-admin/v1/… (repris de la brique « sauvegardes »).
declare(strict_types=1);
require __DIR__ . '/_chemins.php';
define('SILA_API', true);
header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff'); header('Content-Type: application/json; charset=utf-8');
try {
    require SILA_RACINE . '/src/bootstrap.php';
    brancher_sauvegardes();
    require SILA_RACINE . '/src/JawlaAdmin.php';
    $chemin = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    if (preg_match('#/jawla-admin/v1/telechargement/([a-f0-9]{32})$#', $chemin, $mt)) {   // lien à usage unique, quelques minutes
        $https = !empty($_SERVER['HTTPS']) || conf('jawla_admin_http');
        $f = $https ? Sauvegardes::fichierParJeton($mt[1]) : null;
        if (!$f) { http_response_code(404); exit; }
        header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="' . $f['nom'] . '"'); header('Content-Length: ' . strlen($f['octets']));
        echo $f['octets']; exit;
    }
    [$code, $corps] = JawlaAdmin::repondre((string)($_SERVER['REQUEST_METHOD'] ?? ''), $chemin, $_SERVER, (string)file_get_contents('php://input'), JawlaAdmin::cle());
} catch (Throwable $e) { error_log('jawla-admin : ' . $e->getMessage()); $code = 503; $corps = null; }
http_response_code($code);
if ($corps !== null) echo $corps;
