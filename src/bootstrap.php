<?php
declare(strict_types=1);

/** Version publiée : identique à public/version.json (contrôlé par tests/parcours.js). */
const APP_VERSION = '2026.12.26.1';

defined('SILA_RACINE') || define('SILA_RACINE', dirname(__DIR__));
$cfgFile = getenv('SILA_CONFIG') ?: SILA_RACINE . '/config.php';
$GLOBALS['cfg'] = is_file($cfgFile) ? require $cfgFile : null;
if (!$GLOBALS['cfg']) { http_response_code(503); exit('Sila : config.php manquant (copier config.sample.php).'); }
date_default_timezone_set($GLOBALS['cfg']['timezone'] ?? 'Africa/Algiers');

/** Code court d'une panne, pour le diagnostic de mise en ligne. Jamais le message : il peut contenir l'utilisateur ou l'hôte. */
function code_erreur(Throwable $e): string {
    if (!$e instanceof PDOException) return 'php : ' . get_class($e) . ' @ ' . basename($e->getFile()) . ':' . $e->getLine();
    if (str_contains($e->getMessage(), 'could not find driver')) return 'php_pilote_mysql_absent';
    $n = (int)($e->errorInfo[1] ?? $e->getCode());
    $codes = [2002 => 'base_hote_injoignable', 2005 => 'base_hote_inconnu', 2006 => 'base_hote_injoignable', 1045 => 'base_acces_refuse', 1698 => 'base_acces_refuse', 1049 => 'base_inconnue', 1044 => 'base_droits', 1142 => 'base_droits', 1227 => 'base_droits'];
    return ($codes[$n] ?? 'base_sql') . " ($n)";
}

set_exception_handler(function (Throwable $e): void {
    error_log('Sila: ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
    if (!headers_sent()) { http_response_code(500); header('Content-Type: text/html; charset=utf-8'); }
    while (ob_get_level() > 0) ob_end_clean();
    echo '<!doctype html><meta charset="utf-8"><p>Erreur interne · Internal error · خطأ داخلي</p>';
});

if (PHP_SAPI !== 'cli' && !defined('SILA_API')) {
    session_name('sila');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
    session_start();
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; connect-src 'self' https://naim.jawladev.com; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
    header('Referrer-Policy: same-origin');   // le lien d'accès d'un détaillant ne doit pas fuiter
    header('X-Content-Type-Options: nosniff');
}

function conf(string $k, $defaut = null) { return $k === 'data_dir' ? ($GLOBALS['cfg'][$k] ?? SILA_RACINE . '/data') : ($GLOBALS['cfg'][$k] ?? $defaut); }

require __DIR__ . '/lang.php';
require __DIR__ . '/db.php';

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $p = 'accueil', array $a = []): string { return 'index.php?' . http_build_query(['p' => $p] + $a); }
function redirect(string $to): never { header('Location: ' . $to); exit; }
function post(string $k): string { $v = $_POST[$k] ?? ''; return is_string($v) ? trim($v) : ''; }
function get(string $k): string { $v = $_GET[$k] ?? ''; return is_string($v) ? trim($v) : ''; }
function flash(string $cle, string $type = 'ok', string $extra = ''): void { $_SESSION['flash'][] = [$type, $cle, $extra]; }
function csrf_field(): string {
    $_SESSION['csrf'] ??= bin2hex(random_bytes(24));
    return '<input type="hidden" name="_csrf" value="' . e($_SESSION['csrf']) . '">';
}
function check_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals((string)($_SESSION['csrf'] ?? "\0"), post('_csrf'))) { http_response_code(419); exit(t('session_expiree')); }
}
/** Nombre décimal saisi (virgule ou point) rendu en chaîne exacte ; null si vide, négatif ou illisible. */
function decimal_in(string $v, int $dec = 2): ?string {
    $v = str_replace([' ', "\u{00A0}", ','], ['', '', '.'], trim($v));
    return preg_match('/^\d{1,9}(\.\d{1,' . $dec . '})?$/', $v) ? $v : null;
}
/** Affichage d'un montant à partir de la chaîne décimale de la base (sans calcul en virgule flottante côté métier). */
function montant($v): string { return $v === null ? '—' : "\u{2066}" . number_format((float)$v, 2, ',', ' ') . " DA\u{2069}"; }
function qte($v): string { return rtrim(rtrim((string)$v, '0'), '.'); }
function uuid(): string {
    $b = random_bytes(16); $b[6] = chr(ord($b[6]) & 15 | 64); $b[8] = chr(ord($b[8]) & 63 | 128);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($b), 4));
}

require __DIR__ . '/auth.php';
require __DIR__ . '/Sauvegardes.php';
require __DIR__ . '/sauvegardes_sila.php';
require __DIR__ . '/console.php';
require __DIR__ . '/demo.php';
