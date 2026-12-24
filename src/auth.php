<?php
declare(strict_types=1);

const ROLES = ['gerant', 'depot', 'preparateur', 'commercial', 'comptable'];

/** Pages permises par rôle (le menu suit la même liste). */
const PAGES = [
    'editeur'    => ['societes'],
    'gerant'     => ['accueil', 'commandes', 'commande', 'nouvelle', 'visites', 'objectifs', 'preparations', 'preparation', 'bon', 'echeancier', 'comptes', 'compte', 'recu', 'stock', 'receptions', 'inventaire', 'echanges', 'catalogue', 'tarifs', 'detaillants', 'detaillant', 'utilisateurs', 'reglages', 'sauvegardes', 'voir'],
    'depot'      => ['voir', 'accueil', 'commandes', 'commande', 'preparations', 'preparation', 'bon', 'stock', 'receptions', 'inventaire', 'echanges'],
    'preparateur' => ['voir', 'accueil', 'preparations', 'preparation', 'bon'],
    'commercial' => ['voir', 'accueil', 'commandes', 'commande', 'nouvelle', 'visites', 'objectifs', 'bon', 'echeancier', 'comptes', 'compte', 'recu', 'detaillants'],
    'comptable'  => ['voir', 'accueil', 'commandes', 'commande', 'bon', 'echeancier', 'comptes', 'compte', 'recu', 'detaillants'],
    'detaillant' => ['voir', 'accueil', 'commandes', 'commande', 'nouvelle', 'bon', 'compte', 'recu'],
];

/** Personne connectée, relue en base à chaque requête (compte ou société désactivés = déconnexion). */
function moi(): ?array {
    static $moi = false;
    if ($moi !== false) return $moi;
    $moi = null;
    $type = $_SESSION['type'] ?? '';
    $id = (int)($_SESSION['uid'] ?? 0);
    if ($type === 'editeur') {
        $u = row('SELECT * FROM editeurs WHERE id=?', [$id]);
        if ($u) $moi = ['id' => $id, 'role' => 'editeur', 'nom' => $u['identifiant'], 'societe' => ''];
    } elseif ($type === 'equipe' || $type === 'detaillant') {
        $soc = row('SELECT * FROM societes WHERE id=? AND active=1', [(int)($_SESSION['societe'] ?? 0)]);
        if (!$soc) return null;
        if ($type === 'equipe') {
            $u = row('SELECT * FROM ' . tb('utilisateurs') . ' WHERE id=? AND actif=1', [$id]);
            if ($u && hash_equals((string)($_SESSION['empreinte'] ?? ''), hash('sha256', $u['mot_de_passe'])))
                $moi = ['id' => $id, 'role' => $u['role'], 'nom' => $u['nom']];
        } else {
            $u = row('SELECT * FROM ' . tb('detaillants') . ' WHERE id=? AND actif=1 AND jeton IS NOT NULL', [$id]);
            if ($u && hash_equals((string)($_SESSION['empreinte'] ?? ''), hash('sha256', $u['jeton'] . $u['code_hash'])))
                $moi = ['id' => $id, 'role' => 'detaillant', 'nom' => $u['nom']];
        }
        if ($moi) $moi += ['societe' => $soc['nom'], 'code' => $soc['code'], 'remise_max' => $soc['remise_max'], 'demo' => $soc['code'] === CODE_DEMO,
            'lecture_seule' => statut_licence($soc) === 'lecture_seule', 'limite_utilisateurs' => $soc['limite_utilisateurs']];
    }
    return $moi;
}

/** Freine les essais de mot de passe ou de code : 8 échecs en 15 minutes par compte visé, 30 par adresse. */
function essais_bloques(string $compte): bool {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $n = fn(string $k) => (int)val('SELECT COUNT(*) FROM essais_connexion WHERE cle=? AND le > NOW() - INTERVAL 15 MINUTE', [hash('sha256', $k)]);
    return $n('c:' . mb_strtolower($compte)) >= 8 || $n('ip:' . $ip) >= 30;
}
function essai_rate(string $compte): void {
    foreach (['c:' . mb_strtolower($compte), 'ip:' . ($_SERVER['REMOTE_ADDR'] ?? '')] as $k) q('INSERT INTO essais_connexion (cle) VALUES (?)', [hash('sha256', $k)]);
    q('DELETE FROM essais_connexion WHERE le < NOW() - INTERVAL 1 DAY');
}
function ouvrir_session(string $type, int $uid, int $societe, string $empreinte = ''): void {
    session_regenerate_id(true);
    $_SESSION = ['type' => $type, 'uid' => $uid, 'societe' => $societe, 'empreinte' => $empreinte];
}
