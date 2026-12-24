<?php
declare(strict_types=1);
// Compte client : l'encours est la somme des écritures (positif = le détaillant doit). Rien ne s'efface.
require_once __DIR__ . '/commandes.php';

const MODES_REGLEMENT = ['especes', 'cheque', 'virement'];

function centimes($v): int { return (int)round((float)$v * 100); }
function decimal2(int $c): string { return number_format($c / 100, 2, '.', ''); }

function encours(int $det): int { return centimes(val('SELECT COALESCE(SUM(montant),0) FROM ' . tb('ecritures_client') . ' WHERE detaillant_id=?', [$det])); }
/** Part échue : les règlements soldent d'abord les livraisons les plus anciennes. */
function echu(int $det): int {
    $du = centimes(val('SELECT COALESCE(SUM(montant),0) FROM ' . tb('ecritures_client') . " WHERE detaillant_id=? AND type='livraison' AND echeance < ?", [$det, date('Y-m-d')]));
    $paye = -centimes(val('SELECT COALESCE(SUM(montant),0) FROM ' . tb('ecritures_client') . " WHERE detaillant_id=? AND type<>'livraison'", [$det]));
    return max(0, $du - $paye);
}
/** Livraisons pas encore soldées, la plus proche échéance d'abord (les règlements soldent les plus anciennes). */
function echeances(int $det): array {
    $paye = -centimes(val('SELECT COALESCE(SUM(montant),0) FROM ' . tb('ecritures_client') . " WHERE detaillant_id=? AND type<>'livraison'", [$det]));
    $out = [];
    foreach (rows('SELECT * FROM ' . tb('ecritures_client') . " WHERE detaillant_id=? AND type='livraison' ORDER BY echeance IS NULL, echeance, id", [$det]) as $l) {
        $m = centimes($l['montant']); $solde = min($m, max(0, $paye)); $paye -= $solde;
        if ($m > $solde) $out[] = ['commande_id' => (int)$l['commande_id'], 'echeance' => $l['echeance'], 'reste' => $m - $solde];
    }
    return $out;
}
/** Commandes acceptées mais pas encore livrées (elles comptent dans le plafond). */
function engage(int $det, int $sauf = 0): int {
    return centimes(val('SELECT COALESCE(' . sql_total() . ',0) FROM ' . tb('commande_lignes') . ' l JOIN ' . tb('commandes') . " c ON c.id=l.commande_id WHERE c.detaillant_id=? AND c.id<>? AND c.statut IN ('validee','en_preparation','prete','expediee')", [$det, $sauf]));
}
/** Dépassement du plafond (en centimes) si cette commande était acceptée ; 0 sans plafond. */
function depassement(array $c): int {
    $plafond = val('SELECT plafond FROM ' . tb('credit') . ' WHERE detaillant_id=?', [$c['detaillant_id']]);
    if ($plafond === null) return 0;
    $total = centimes(val('SELECT ' . sql_total() . ' FROM ' . tb('commande_lignes') . ' l WHERE l.commande_id=?', [$c['id']]));
    return max(0, encours((int)$c['detaillant_id']) + engage((int)$c['detaillant_id'], (int)$c['id']) + $total - centimes($plafond));
}
/** À la livraison confirmée : débit des quantités réellement livrées, aux prix figés. */
function debiter_livraison(int $commande, int $bl): void {
    $c = row('SELECT detaillant_id FROM ' . tb('commandes') . ' WHERE id=?', [$commande]);
    $montant = val('SELECT COALESCE(SUM(ROUND(b.quantite_livree * l.prix_unitaire * (100 - l.remise) / 100, 2)),0) FROM ' . tb('bl_lignes') . ' b JOIN ' . tb('commande_lignes') . ' l ON l.id=b.commande_ligne_id WHERE b.bl_id=?', [$bl]);
    if (centimes($montant) === 0) return;
    $delai = val('SELECT delai_jours FROM ' . tb('credit') . ' WHERE detaillant_id=?', [$c['detaillant_id']]);
    q('INSERT INTO ' . tb('ecritures_client') . " (detaillant_id, type, montant, commande_id, echeance) VALUES (?, 'livraison', ?, ?, ?)",
        [$c['detaillant_id'], $montant, $commande, $delai === null ? null : date('Y-m-d', strtotime('+' . (int)$delai . ' days'))]);
}
/** Enregistre un règlement, ou la contre-passation d'un règlement (montant opposé, une seule fois). */
function regler(int $det, int $centimes, string $mode, string $reference, int $par, ?int $contre = null): int {
    db()->beginTransaction();
    q('INSERT INTO ' . tb('reglements') . ' (detaillant_id, montant, mode, reference, contre, par) VALUES (?,?,?,?,?,?)', [$det, decimal2($centimes), $mode, mb_substr($reference, 0, 60), $contre, $par]);
    $id = (int)db()->lastInsertId();
    q('INSERT INTO ' . tb('ecritures_client') . ' (detaillant_id, type, montant, reglement_id) VALUES (?,?,?,?)', [$det, $contre ? 'contrepassation' : 'reglement', decimal2(-$centimes), $id]);
    db()->commit();
    return $id;
}
