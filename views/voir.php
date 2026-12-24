<?php
// « Voir en tant que » : changer de profil, dans la démonstration seulement.
if (!$moi['demo']) redirect(url());
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = post('role'); $sid = (int)$_SESSION['societe'];
    if ($role === 'detaillant') {
        $d = row('SELECT * FROM ' . tb('detaillants') . ' WHERE jeton IS NOT NULL AND actif=1 ORDER BY id DESC LIMIT 1');
        if ($d) ouvrir_session('detaillant', (int)$d['id'], $sid, hash('sha256', $d['jeton'] . $d['code_hash']));
    } elseif (isset(COMPTES_DEMO[$role])) {
        $u = row('SELECT * FROM ' . tb('utilisateurs') . ' WHERE identifiant=?', [COMPTES_DEMO[$role]]);
        if ($u) ouvrir_session('equipe', (int)$u['id'], $sid, hash('sha256', $u['mot_de_passe']));
    }
}
redirect(url());
