<?php
declare(strict_types=1);
// Échange signé entre applications : GET / POST /api/v1/inventaire (docs/FORMAT-INVENTAIRE.md de Jard, encore à l'état de projet).
require_once __DIR__ . '/inventaire_jard.php';

function signature_jd(string $cle, string $methode, string $chemin, string $heure, string $nonce, string $corps): string {
    return hash_hmac('sha256', implode("\n", [$methode, $chemin, $heure, $nonce, hash('sha256', $corps)]), $cle);
}
/** @return array{0:int,1:?array} */
function api_inventaire(string $methode, string $chemin, array $serveur, string $corps): array {
    $https = !empty($serveur['HTTPS']) || conf('jawla_admin_http');
    if (!$https) return [403, null];
    if (strlen($corps) > 2_000_000) return [413, null];
    $h = fn(string $n) => (string)($serveur["HTTP_X_JD_$n"] ?? '');
    $cle = preg_match('/^[a-f0-9]{16}$/', $h('KEY')) ? row('SELECT c.*, s.code, s.active, s.licence_fin, s.licence_type FROM cles_api c JOIN societes s ON s.id=c.societe_id WHERE c.cle_id=? AND c.active=1 AND s.active=1', [$h('KEY')]) : null;
    if (!$cle || abs(time() - (int)$h('TIME')) > 120 || !preg_match('/^[a-f0-9]{16,64}$/', $h('NONCE'))
        || !hash_equals(signature_jd($cle['secret'], $methode, $chemin, $h('TIME'), $h('NONCE'), $corps), strtolower($h('SIG')))) return [401, null];
    q('DELETE FROM api_nonces WHERE le < NOW() - INTERVAL 5 MINUTE');
    if (q('INSERT IGNORE INTO api_nonces (cle_id, nonce) VALUES (?,?)', [$cle['cle_id'], $h('NONCE')])->rowCount() === 0) return [401, null];   // rejeu
    $GLOBALS['societe_id'] = (int)$cle['societe_id'];
    if ($methode === 'GET') {
        $data = jard_export($cle['code']);
        parse_str((string)parse_url($chemin, PHP_URL_QUERY), $p);
        $depuis = max(0, (int)($p['depuis'] ?? 0));
        $page = array_slice($data['mouvements'], $depuis, 500);
        $data['mouvements'] = $page;
        return [200, $data + ['curseur' => (string)($depuis + count($page)), 'suite' => count($page) === 500]];
    }
    if ($methode !== 'POST') return [405, null];
    if (statut_licence($cle) === 'lecture_seule' || $cle['code'] === CODE_DEMO) return [403, ['ok' => false, 'err' => 'lecture_seule']];
    $idem = $h('IDEM');
    if (!preg_match('/^[a-f0-9]{16,64}$/', $idem)) return [400, ['ok' => false, 'err' => 'idem']];
    $deja = val('SELECT reponse FROM api_idem WHERE cle_id=? AND idem=?', [$cle['cle_id'], $idem]);
    if ($deja !== null) return [200, json_decode($deja, true)];
    $lu = str_starts_with(ltrim($corps), '{') ? jard_lire($corps) : null;
    if ($lu === null) return [400, ['ok' => false, 'err' => 'format']];
    $rep = ['ok' => true, 'resultats' => jard_importer($lu, $cle['code'])];
    q('INSERT IGNORE INTO api_idem (cle_id, idem, reponse) VALUES (?,?,?)', [$cle['cle_id'], $idem, json_encode($rep, JSON_UNESCAPED_UNICODE)]);
    return [200, $rep];
}
