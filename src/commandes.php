<?php
declare(strict_types=1);

/** Détaillant que la personne a le droit de servir, ou null. */
function detaillant_permis(array $moi, int $id): ?array {
    if ($moi['role'] === 'detaillant') $id = $moi['id'];
    $d = row('SELECT * FROM ' . tb('detaillants') . ' WHERE id=? AND actif=1', [$id]);
    if ($d && $moi['role'] === 'commercial' && (int)$d['commercial_id'] !== $moi['id']) return null;
    return $d;
}
/** Articles commandables : actifs et tarifés pour ce détaillant. */
function articles_tarifes(array $d): array {
    if (!$d['tarif_id']) return [];
    $out = [];
    foreach (rows('SELECT a.*, l.prix FROM ' . tb('articles') . ' a JOIN ' . tb('tarif_lignes') . ' l ON l.article_id=a.id WHERE l.tarif_id=? AND a.actif=1 ORDER BY a.categorie, a.designation', [$d['tarif_id']]) as $a) $out[(int)$a['id']] = $a;
    return $out;
}
/**
 * Enregistre une commande. Le prix vient toujours du tarif (jamais du formulaire) et reste figé dans la ligne.
 * Retourne l'identifiant, ou la clé du message d'erreur.
 */
function enregistrer_commande(array $moi, array $d, array $quantites, array $remises, string $date, string $note): int|string {
    $arts = articles_tarifes($d);
    $plafond = $moi['role'] === 'commercial' ? (float)$moi['remise_max'] : ($moi['role'] === 'gerant' ? 100.0 : 0.0);
    $lignes = [];
    foreach ($quantites as $art => $saisie) {
        $saisie = trim((string)$saisie);
        if ($saisie === '') continue;
        $n = decimal_in($saisie, 3);
        if ($n === null || !isset($arts[(int)$art])) return 'champs_invalides';
        if ((float)$n == 0) continue;
        $r = trim((string)($remises[$art] ?? '')) === '' ? '0' : decimal_in((string)$remises[$art]);
        if ($r === null) return 'champs_invalides';
        if ((float)$r > $plafond) return 'remise_trop';
        $a = $arts[(int)$art];
        $lignes[] = [(int)$art, $a['designation'], $a['unite'], $a['coefficient'], $n, $a['prix'], $r];
    }
    if (!$lignes) return 'commande_vide';
    $date = preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $date, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1]) ? $date : null;
    db()->beginTransaction();
    q('INSERT INTO ' . tb('commandes') . ' (uuid, detaillant_id, saisie_par, date_souhaitee, note) VALUES (?,?,?,?,?)',
        [uuid(), $d['id'], $moi['role'] === 'detaillant' ? null : $moi['id'], $date, mb_substr($note, 0, 300)]);
    $id = (int)db()->lastInsertId();
    foreach ($lignes as $l) q('INSERT INTO ' . tb('commande_lignes') . ' (commande_id, article_id, designation, unite, coefficient, quantite, prix_unitaire, remise) VALUES (?,?,?,?,?,?,?,?)', array_merge([$id], $l));
    db()->commit();
    return $id;
}
/** Commande visible par la personne connectée, avec son détaillant. */
function commande_visible(array $moi, int $id): ?array {
    $c = row('SELECT c.*, d.nom AS detaillant, d.commercial_id, u.nom AS auteur FROM ' . tb('commandes') . ' c JOIN ' . tb('detaillants') . ' d ON d.id=c.detaillant_id LEFT JOIN ' . tb('utilisateurs') . ' u ON u.id=c.saisie_par WHERE c.id=?', [$id]);
    if (!$c) return null;
    if ($moi['role'] === 'detaillant' && (int)$c['detaillant_id'] !== $moi['id']) return null;
    if ($moi['role'] === 'commercial' && (int)$c['commercial_id'] !== $moi['id']) return null;
    return $c;
}
/** Total calculé par la base en décimal exact. */
function sql_total(string $l = 'l'): string { return "SUM(ROUND($l.quantite * $l.prix_unitaire * (100 - $l.remise) / 100, 2))"; }
