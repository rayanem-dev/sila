<?php
declare(strict_types=1);
require_once __DIR__ . '/stock.php';
require_once __DIR__ . '/commandes.php';
require_once __DIR__ . '/credit.php';

function bl_de(int $commande): ?array {
    return row('SELECT * FROM ' . tb('bons_livraison') . " WHERE commande_id=? AND statut<>'annule' ORDER BY id DESC LIMIT 1", [$commande]);
}
function lignes_commande(int $commande): array {
    return rows('SELECT * FROM ' . tb('commande_lignes') . ' WHERE commande_id=? ORDER BY id', [$commande]);
}
/** Enregistre les quantités préparées (jamais plus que commandé). Retourne la clé du message. */
function preparer(int $commande, array $saisie, int $par): string {
    return en_exclusivite(function () use ($commande, $saisie, $par) {
        $c = row('SELECT statut FROM ' . tb('commandes') . ' WHERE id=?', [$commande]);
        if (!$c || !in_array($c['statut'], ['validee', 'en_preparation', 'prete'], true)) return 'deja_traitee';
        $lignes = []; $total = 0; $complet = true;
        foreach (lignes_commande($commande) as $l) {
            $v = trim((string)($saisie[$l['id']] ?? ''));
            $n = $v === '' ? '0' : decimal_in($v, 3);
            if ($n === null || mil($n) > mil($l['quantite'])) return 'quantite_trop';
            if ($v === '') $complet = false;
            $total += mil($n); $lignes[] = [$l['id'], $n];
        }
        $bl = bl_de($commande);
        if (!$bl) {
            q('INSERT INTO ' . tb('bons_livraison') . ' (uuid, commande_id, prepare_par) VALUES (?,?,?)', [uuid(), $commande, $par]);
            $id = (int)db()->lastInsertId();
        } else { $id = (int)$bl['id']; q('DELETE FROM ' . tb('bl_lignes') . ' WHERE bl_id=?', [$id]); }
        foreach ($lignes as [$lid, $n]) q('INSERT INTO ' . tb('bl_lignes') . ' (bl_id, commande_ligne_id, quantite) VALUES (?,?,?)', [$id, $lid, $n]);
        // « Prête » quand chaque ligne a été renseignée (un manquant se saisit 0) et qu'il y a quelque chose à livrer.
        q('UPDATE ' . tb('commandes') . ' SET statut=? WHERE id=?', [$complet && $total > 0 ? 'prete' : 'en_preparation', $commande]);
        return 'enregistre';
    });
}
/** Expédition : sortie de stock. Refusée si le stock physique ne suffit pas. */
function expedier(int $commande, int $par): string {
    return en_exclusivite(function () use ($commande, $par) {
        $bl = bl_de($commande);
        if (!$bl || val('SELECT statut FROM ' . tb('commandes') . ' WHERE id=?', [$commande]) !== 'prete') return 'deja_traitee';
        $lignes = rows('SELECT b.quantite, l.article_id FROM ' . tb('bl_lignes') . ' b JOIN ' . tb('commande_lignes') . ' l ON l.id=b.commande_ligne_id WHERE b.bl_id=?', [$bl['id']]);
        $stock = etat_stock(); $besoin = [];
        foreach ($lignes as $l) $besoin[(int)$l['article_id']] = ($besoin[(int)$l['article_id']] ?? 0) + mil($l['quantite']);
        foreach ($besoin as $art => $q) if ($q > mil($stock[$art]['physique'])) return 'stock_insuffisant';
        foreach ($lignes as $l) if (mil($l['quantite']) > 0) mouvement((int)$l['article_id'], '-' . $l['quantite'], 'expedition', $par, (int)$bl['id']);
        q('UPDATE ' . tb('bons_livraison') . " SET statut='expedie', expedie_le=NOW() WHERE id=?", [$bl['id']]);
        q('UPDATE ' . tb('commandes') . " SET statut='expediee' WHERE id=?", [$commande]);
        return 'enregistre';
    });
}
/** Confirmation de livraison : ce qui n'a pas été livré revient en stock. */
function confirmer_livraison(int $commande, array $saisie, string $receptionnaire, int $par): string {
    return en_exclusivite(function () use ($commande, $saisie, $receptionnaire, $par) {
        $bl = bl_de($commande);
        if (!$bl || $bl['statut'] !== 'expedie') return 'deja_traitee';
        $maj = []; $complet = true;
        foreach (rows('SELECT b.*, l.article_id, l.quantite AS commandee FROM ' . tb('bl_lignes') . ' b JOIN ' . tb('commande_lignes') . ' l ON l.id=b.commande_ligne_id WHERE b.bl_id=?', [$bl['id']]) as $l) {
            $v = trim((string)($saisie[$l['id']] ?? ''));
            $n = $v === '' ? null : decimal_in($v, 3);
            if ($n === null || mil($n) > mil($l['quantite'])) return 'quantite_trop';
            if (mil($n) < mil($l['commandee'])) $complet = false;
            $maj[] = [$l, $n];
        }
        foreach ($maj as [$l, $n]) {
            q('UPDATE ' . tb('bl_lignes') . ' SET quantite_livree=? WHERE id=?', [$n, $l['id']]);
            $retour = mil($l['quantite']) - mil($n);
            if ($retour > 0) mouvement((int)$l['article_id'], number_format($retour / 1000, 3, '.', ''), 'retour', $par, (int)$bl['id']);
        }
        q('UPDATE ' . tb('bons_livraison') . " SET statut='livre', livre_le=NOW(), receptionnaire=? WHERE id=?", [mb_substr($receptionnaire, 0, 120), $bl['id']]);
        q('UPDATE ' . tb('commandes') . ' SET statut=? WHERE id=?', [$complet ? 'livree' : 'livree_partielle', $commande]);
        debiter_livraison($commande, (int)$bl['id']);
        return 'enregistre';
    });
}
