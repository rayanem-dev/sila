<?php
declare(strict_types=1);
// Démonstration : société fictive « demo » (identifiant demo, mot de passe demo), recréée au premier accès de chaque jour.
// Elle n'est liée nulle part dans l'application : la vitrine envoie l'adresse après inscription.

const CODE_DEMO = 'demo';
const COMPTES_DEMO = ['gerant' => 'demo', 'commercial' => 'demo-commercial', 'depot' => 'demo-depot', 'preparateur' => 'demo-preparateur', 'comptable' => 'demo-comptable'];

function demo_a_jour(): void {
    $lu = fn() => val("SELECT valeur FROM reglages_editeur WHERE cle='demo_jour'");
    if ($lu() === date('Y-m-d')) return;
    if (!val("SELECT GET_LOCK(CONCAT(DATABASE(), '_demo'), 30)")) return;
    try { if ($lu() !== date('Y-m-d')) { demo_refaire(); q("REPLACE INTO reglages_editeur (cle, valeur) VALUES ('demo_jour', ?)", [date('Y-m-d')]); } }
    finally { val("SELECT RELEASE_LOCK(CONCAT(DATABASE(), '_demo'))"); }
}
/** Données entièrement fictives ; les montants sont volontairement ronds pour qu'on voie qu'ils sont d'exemple. */
function demo_refaire(): void {
    $id = (int)val('SELECT id FROM societes WHERE code=?', [CODE_DEMO]);
    if (!$id) { q("INSERT INTO societes (code, nom, licence_type) VALUES (?, 'Grossiste Démonstration', 'gratuit')", [CODE_DEMO]); $id = (int)db()->lastInsertId(); }
    creer_tables_societe($id);
    q("UPDATE societes SET active=1, remise_max=5, licence_fin=NULL WHERE id=?", [$id]);
    $t = fn(string $n) => tb($n, $id);
    db()->beginTransaction();
    foreach (TABLES_SOCIETE as $n) db()->exec('DELETE FROM ' . $t($n));
    db()->exec('INSERT INTO ' . $t('depots') . " (id, nom) VALUES (1, 'Dépôt')");
    $u = 1; foreach (COMPTES_DEMO as $role => $ident) q('INSERT INTO ' . $t('utilisateurs') . ' (id, identifiant, nom, role, mot_de_passe) VALUES (?,?,?,?,?)', [$u++, $ident, ucfirst($role) . ' (démo)', $role, password_hash('demo', PASSWORD_DEFAULT)]);
    q('INSERT INTO ' . $t('tarifs') . " (id, nom) VALUES (1, 'Détail')");
    $articles = [['Eau minérale 1,5 L (exemple)', 'pack', 6, 200], ['Jus de fruits 1 L (exemple)', 'carton', 12, 1000], ['Biscuits (exemple)', 'carton', 24, 800], ['Huile 2 L (exemple)', 'carton', 6, 1500], ['Sucre 1 kg (exemple)', 'sac', 10, 900]];
    foreach ($articles as $i => [$nom, $unite, $coef, $prix]) {
        q('INSERT INTO ' . $t('articles') . ' (id, uuid, reference, designation, unite, coefficient) VALUES (?,?,?,?,?,?)', [$i + 1, uuid(), 'DEMO-' . ($i + 1), $nom, $unite, $coef]);
        q('INSERT INTO ' . $t('tarif_lignes') . ' (tarif_id, article_id, prix) VALUES (1,?,?)', [$i + 1, $prix]);
        q('INSERT INTO ' . $t('mouvements_stock') . " (article_id, quantite, type, motif, par, le) VALUES (?, ?, 'reception', '', 1, NOW() - INTERVAL 10 DAY)", [$i + 1, 40 + 10 * $i]);
    }
    foreach (['Épicerie Exemple', 'Supérette Modèle', 'Alimentation Fictive'] as $i => $nom) {
        q('INSERT INTO ' . $t('detaillants') . ' (id, uuid, nom, adresse, tarif_id, commercial_id, jeton, code_hash) VALUES (?,?,?,?,1,2,?,?)', [$i + 1, uuid(), $nom, 'Adresse fictive', bin2hex(random_bytes(24)), password_hash(bin2hex(random_bytes(6)), PASSWORD_DEFAULT)]);
        q('INSERT INTO ' . $t('credit') . ' (detaillant_id, plafond, delai_jours) VALUES (?,?,?)', [$i + 1, 50000, 15]);
    }
    // Une commande à valider, une à préparer, une livrée avec un règlement partiel.
    foreach ([[1, 'envoyee'], [2, 'validee'], [3, 'livree']] as $k => [$det, $statut]) {
        $c = $k + 1;
        q('INSERT INTO ' . $t('commandes') . ' (id, uuid, detaillant_id, saisie_par, statut, creee_le) VALUES (?,?,?,2,?, NOW() - INTERVAL ? DAY)', [$c, uuid(), $det, $statut, 3 - $k]);
        foreach ([[1, 5], [3, 2]] as [$art, $n]) { [$nom, $unite, $coef, $prix] = $articles[$art - 1];
            q('INSERT INTO ' . $t('commande_lignes') . ' (commande_id, article_id, designation, unite, coefficient, quantite, prix_unitaire) VALUES (?,?,?,?,?,?,?)', [$c, $art, $nom, $unite, $coef, $n, $prix]); }
    }
    q('INSERT INTO ' . $t('bons_livraison') . " (id, uuid, commande_id, statut, prepare_par, expedie_le, livre_le) VALUES (1, ?, 3, 'livre', 4, NOW(), NOW())", [uuid()]);
    foreach (rows('SELECT * FROM ' . $t('commande_lignes') . ' WHERE commande_id=3') as $l) {
        q('INSERT INTO ' . $t('bl_lignes') . ' (bl_id, commande_ligne_id, quantite, quantite_livree) VALUES (1,?,?,?)', [$l['id'], $l['quantite'], $l['quantite']]);
        q('INSERT INTO ' . $t('mouvements_stock') . " (article_id, quantite, type, origine_id, par) VALUES (?, ?, 'expedition', 1, 4)", [$l['article_id'], -1 * (float)$l['quantite']]);
    }
    q('INSERT INTO ' . $t('ecritures_client') . " (detaillant_id, type, montant, commande_id, echeance) VALUES (3, 'livraison', 2600, 3, CURDATE() + INTERVAL 15 DAY)");
    q('INSERT INTO ' . $t('reglements') . " (id, detaillant_id, montant, mode, par) VALUES (1, 3, 1000, 'especes', 2)");
    q('INSERT INTO ' . $t('ecritures_client') . " (detaillant_id, type, montant, reglement_id) VALUES (3, 'reglement', -1000, 1)");
    q('INSERT INTO ' . $t('visites') . " (detaillant_id, commercial_id, prevue, faite_le, resultat) VALUES (3, 2, CURDATE(), NOW(), 'encaissement')");
    q('INSERT INTO ' . $t('visites') . ' (detaillant_id, commercial_id, prevue) VALUES (1, 2, CURDATE()), (2, 2, CURDATE())');
    q('INSERT INTO ' . $t('objectifs') . ' (commercial_id, mois, visites, commandes) VALUES (2, ?, 20, 10)', [date('Y-m')]);
    db()->commit();
}
