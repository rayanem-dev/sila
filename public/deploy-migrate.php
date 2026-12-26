<?php
declare(strict_types=1);
// Appelé par le déploiement : ?avant=1 sauvegarde tous les espaces (ancienne version), sinon met les tables à niveau.
require __DIR__ . '/_chemins.php';
require SILA_RACINE . '/src/bootstrap.php';
header('Content-Type: application/json'); header('Cache-Control: no-store');
$cle = (string)conf('deploy_token', '');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || strlen($cle) < 32 || !hash_equals($cle, (string)($_SERVER['HTTP_X_DEPLOY_TOKEN'] ?? ''))) { http_response_code(403); exit('{"ok":false}'); }
// À partir d'ici l'appelant est authentifié : on peut lui dire la nature de la panne (code court, sans secret).
set_exception_handler(function (Throwable $e): void {
    error_log('Sila: ' . $e->getMessage());
    http_response_code(500); echo json_encode(['ok' => false, 'erreur' => code_erreur($e)]);
});
if (get('avant') === '1') {
    brancher_sauvegardes();
    $n = 0; foreach (array_keys(Sauvegardes::espaces()) as $c) { Sauvegardes::creer((string)$c, 'manuelle', 'déploiement'); $n++; }
    exit(json_encode(['ok' => true, 'sauvegardes' => $n]));
}
mettre_a_niveau();
echo '{"ok":true}';
