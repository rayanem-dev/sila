<?php
declare(strict_types=1);
require __DIR__ . '/../src/bootstrap.php';
check_csrf();

$page = get('p') ?: 'accueil';
if ($page === 'logout') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') { $_SESSION = []; session_regenerate_id(true); }
    redirect(url('login'));
}
$moi = moi();
if ($page === 'login' || $page === 'acces') {
    if ($moi && $page === 'login') redirect(url($moi['role'] === 'editeur' ? 'societes' : 'accueil'));
} elseif (!$moi) {
    redirect(url('login'));
} elseif ($moi['role'] === 'editeur' && $page === 'accueil') {
    redirect(url('societes'));
} elseif (!in_array($page, PAGES[$moi['role']] ?? [], true)) {
    http_response_code(403); exit('403');
}
ob_start();
require __DIR__ . "/../views/$page.php";   // $page vient d'une liste fermée (contrôle ci-dessus)
$contenu = ob_get_clean();
require __DIR__ . '/../views/layout.php';
