<?php
declare(strict_types=1);
if (str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/jawla-admin/v1/')) { require __DIR__ . '/jawla-admin.php'; exit; }
if (str_contains((string)($_SERVER['REQUEST_URI'] ?? ''), '/api/v1/inventaire')) { require __DIR__ . '/api.php'; exit; }
require __DIR__ . '/_chemins.php';
require SILA_RACINE . '/src/bootstrap.php';
check_csrf();

$page = get('p') ?: 'accueil';
if ($page === 'logout') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') { $_SESSION = []; session_regenerate_id(true); }
    redirect(url('login'));
}
$moi = moi();
if (in_array($page, ['login', 'acces', 'invitation'], true)) {
    if ($moi && $page === 'login') redirect(url($moi['role'] === 'editeur' ? 'societes' : 'accueil'));
} elseif (!$moi) {
    redirect(url('login'));
} elseif ($moi['role'] === 'editeur' && $page === 'accueil') {
    redirect(url('societes'));
} elseif (!in_array($page, PAGES[$moi['role']] ?? [], true)) {
    http_response_code(403); exit('403');
}
// Licence terminée : consultation seule. Démonstration : rien qui modifie les comptes, les fichiers ou les sauvegardes.
if ($moi && $_SERVER['REQUEST_METHOD'] === 'POST' && $moi['role'] !== 'editeur' && !in_array($page, ['login', 'acces', 'invitation'], true)) {
    if ($moi['lecture_seule'] && $page !== 'sauvegardes') { flash('licence_terminee', 'err'); redirect(url($page)); }
    if ($moi['demo'] && in_array($page, ['utilisateurs', 'reglages', 'echanges', 'sauvegardes'], true)) { flash('demo_bloque', 'err'); redirect(url($page)); }
}
ob_start();
require SILA_RACINE . "/views/$page.php";   // $page vient d'une liste fermée (contrôle ci-dessus)
$contenu = ob_get_clean();
require SILA_RACINE . '/views/layout.php';
