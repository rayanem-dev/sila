<?php
declare(strict_types=1);
// Terrain : visites, objectifs (saisis par le gérant) et réassort suggéré.
require_once __DIR__ . '/commandes.php';

const RESULTATS_VISITE = ['commande', 'encaissement', 'sans_suite'];

/** Position envoyée par le bouton (facultative) : [lat, lng, précision] ou [null, null, null]. */
function position_saisie(): array {
    $lat = post('lat'); $lng = post('lng');
    if (!is_numeric($lat) || !is_numeric($lng) || abs((float)$lat) > 90 || abs((float)$lng) > 180) return [null, null, null];
    return [number_format((float)$lat, 6, '.', ''), number_format((float)$lng, 6, '.', ''), min(100000, max(0, (int)post('precision')))];
}
/** Ce qu'un commercial a réalisé dans le mois « AAAA-MM ». */
function realise(int $commercial, string $mois): array {
    $p = [$commercial, $mois];
    $cmd = tb('commandes') . " c WHERE c.saisie_par=? AND DATE_FORMAT(c.creee_le,'%Y-%m')=? AND c.statut NOT IN ('refusee','annulee')";
    return [
        'visites' => (int)val('SELECT COUNT(*) FROM ' . tb('visites') . " WHERE commercial_id=? AND DATE_FORMAT(faite_le,'%Y-%m')=?", $p),
        'commandes' => (int)val("SELECT COUNT(*) FROM $cmd", $p),
        'ca' => val('SELECT COALESCE(' . sql_total() . ',0) FROM ' . tb('commande_lignes') . ' l JOIN ' . $cmd . ' AND l.commande_id=c.id', $p),
        // un règlement contre-passé ne compte pas
        'encaissements' => val('SELECT COALESCE(SUM(r.montant),0) FROM ' . tb('reglements') . " r WHERE r.par=? AND DATE_FORMAT(r.le,'%Y-%m')=? AND r.contre IS NULL AND NOT EXISTS (SELECT 1 FROM " . tb('reglements') . ' x WHERE x.contre=r.id)', $p),
    ];
}
/**
 * Réassort : sur les 6 dernières commandes acceptées (2 au moins), les articles présents dans la moitié ou plus,
 * à la quantité moyenne arrondie au-dessus. Rien n'est envoyé : la saisie est seulement préremplie.
 */
function reassort(int $detaillant): array {
    $ids = array_column(rows('SELECT id FROM ' . tb('commandes') . " WHERE detaillant_id=? AND statut NOT IN ('envoyee','refusee','annulee') ORDER BY id DESC LIMIT 6", [$detaillant]), 'id');
    if (count($ids) < 2) return [];
    $out = [];
    foreach (rows('SELECT article_id, COUNT(DISTINCT commande_id) AS n, SUM(quantite) AS q FROM ' . tb('commande_lignes') . ' WHERE commande_id IN (' . implode(',', array_map('intval', $ids)) . ') GROUP BY article_id') as $l)
        if ($l['n'] * 2 >= count($ids)) $out[(int)$l['article_id']] = (string)(int)ceil($l['q'] / $l['n'] - 0.0001);
    return $out;
}
