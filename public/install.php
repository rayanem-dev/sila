<?php
declare(strict_types=1);
// Première installation : crée les tables de l'éditeur et son compte. Refuse dès qu'un compte existe.
require __DIR__ . '/_chemins.php';
require SILA_RACINE . '/src/bootstrap.php';
header('Content-Type: text/html; charset=utf-8');
try {
    creer_tables_editeur();
    $installe = val('SELECT COUNT(*) FROM editeurs') > 0;
} catch (Throwable $e) {
    // Panne avant l'installation : le code n'est montré qu'à qui donne la clé d'installation.
    error_log('Sila: ' . $e->getMessage());
    http_response_code(500);
    $msg = 'Installation impossible. Saisissez la clé d’installation pour voir le code de la panne.';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        $cle = (string)($GLOBALS['cfg']['install_key'] ?? '');
        $msg = strlen($cle) >= 16 && hash_equals($cle, post('cle')) ? 'Code de la panne : ' . code_erreur($e) : 'Clé d’installation refusée.';
    }
    exit('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sila — installation</title><link rel="stylesheet" href="assets/app.css"><main><h1>Installation de Sila</h1><p>' . e($msg) . '</p><form method="post" class="bloc">' . csrf_field() . '<label>Clé d’installation<input name="cle" type="password" required></label><button>Voir le code</button></form></main>');
}
if ($installe) { http_response_code(403); exit('Déjà installé.'); }
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $cle = (string)($GLOBALS['cfg']['install_key'] ?? '');
    if (strlen($cle) < 16 || !hash_equals($cle, post('cle'))) $msg = 'Clé d’installation refusée.';
    elseif (mb_strlen(post('identifiant')) < 3 || mb_strlen(post('mdp')) < 8) $msg = 'Identifiant : 3 caractères ; mot de passe : 8 caractères au minimum.';
    else { q('INSERT INTO editeurs (identifiant, mot_de_passe) VALUES (?, ?)', [post('identifiant'), password_hash(post('mdp'), PASSWORD_DEFAULT)]); redirect(url('login')); }
}
?><!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sila — installation</title>
<link rel="stylesheet" href="assets/app.css"><main><h1>Installation de Sila</h1><p><?= e($msg) ?></p>
<form method="post" class="bloc"><?= csrf_field() ?>
<label>Clé d’installation<input name="cle" type="password" required></label><label>Identifiant éditeur<input name="identifiant" required></label>
<label>Mot de passe<input name="mdp" type="password" required minlength="8"></label><button>Installer</button></form></main>
