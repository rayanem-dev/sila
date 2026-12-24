<?php
declare(strict_types=1);
// Le stock n'est jamais écrit directement : il est la somme des mouvements. Réservé = commandes validées pas encore parties.

const STATUTS_RESERVES = "'validee','en_preparation','prete'";

/** Quantités en millièmes entiers, pour comparer sans virgule flottante. */
function mil($v): int { return (int)round((float)$v * 1000); }

function etat_stock(): array {
    $out = [];
    foreach (rows('SELECT a.id, a.reference, a.designation, a.unite, a.actif,
        COALESCE((SELECT SUM(m.quantite) FROM ' . tb('mouvements_stock') . ' m WHERE m.article_id=a.id), 0) AS physique,
        COALESCE((SELECT SUM(l.quantite) FROM ' . tb('commande_lignes') . ' l JOIN ' . tb('commandes') . ' c ON c.id=l.commande_id WHERE l.article_id=a.id AND c.statut IN (' . STATUTS_RESERVES . ')), 0) AS reserve
        FROM ' . tb('articles') . ' a ORDER BY a.designation') as $a) {
        $a['disponible'] = number_format((mil($a['physique']) - mil($a['reserve'])) / 1000, 3, '.', '');
        $out[(int)$a['id']] = $a;
    }
    return $out;
}
function mouvement(int $article, string $quantite, string $type, int $par, ?int $origine = null, string $motif = ''): void {
    q('INSERT INTO ' . tb('mouvements_stock') . ' (article_id, quantite, type, origine_id, motif, par) VALUES (?,?,?,?,?,?)', [$article, $quantite, $type, $origine, mb_substr($motif, 0, 200), $par]);
}
/** Une seule écriture de stock à la fois par société (évite de sortir deux fois la même marchandise). */
function en_exclusivite(callable $f): mixed {
    db()->beginTransaction();
    try {
        q('SELECT id FROM ' . tb('depots') . ' WHERE id=1 FOR UPDATE');
        $r = $f();
        db()->commit();
        return $r;
    } catch (Throwable $e) { db()->rollBack(); throw $e; }
}
/** Quantités saisies par article : [id => chaîne] ; null si une saisie est illisible. Les champs vides sont ignorés. */
function quantites_saisies(array $saisie, bool $zero = false): ?array {
    $out = [];
    foreach ($saisie as $id => $v) {
        $v = trim((string)$v);
        if ($v === '') continue;
        $n = decimal_in($v, 3);
        if ($n === null) return null;
        if ($zero || mil($n) > 0) $out[(int)$id] = $n;
    }
    return $out;
}
