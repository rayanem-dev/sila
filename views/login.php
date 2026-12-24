<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = mb_strtolower(post('societe')); $ident = post('identifiant'); $mdp = post('mdp');
    $compte = "$code/$ident";
    // Le compte public de démonstration ne peut pas être bloqué par les essais d'un autre visiteur.
    if (essais_bloques($compte) && !($code === CODE_DEMO && $mdp === 'demo')) { flash('trop_essais', 'err'); redirect(url('login')); }
    if ($code === '') {
        $u = row('SELECT * FROM editeurs WHERE identifiant=?', [$ident]);
        if ($u && password_verify($mdp, $u['mot_de_passe'])) { ouvrir_session('editeur', (int)$u['id'], 0); redirect(url('societes')); }
    } else {
        if ($code === CODE_DEMO) demo_a_jour();
        $s = row('SELECT id FROM societes WHERE code=? AND active=1', [$code]);
        $u = $s ? row('SELECT * FROM ' . tb('utilisateurs', (int)$s['id']) . ' WHERE identifiant=? AND actif=1', [$ident]) : null;
        if ($u && password_verify($mdp, $u['mot_de_passe'])) { q('UPDATE societes SET derniere_connexion=NOW() WHERE id=?', [(int)$s['id']]); ouvrir_session('equipe', (int)$u['id'], (int)$s['id'], hash('sha256', $u['mot_de_passe'])); redirect(url()); }
    }
    essai_rate($compte); flash('identifiants_faux', 'err'); redirect(url('login'));
}
?>
<div class="seul">
<h1><?= e(t('connexion')) ?></h1><p class="discret"><?= e(t('app_sous_titre')) ?></p>
<form method="post" class="bloc"><?= csrf_field() ?>
  <label><?= e(t('code_societe')) ?><input name="societe" autocomplete="organization" autocapitalize="none" maxlength="30"></label>
  <label><?= e(t('identifiant')) ?><input name="identifiant" autocomplete="username" autocapitalize="none" required maxlength="60"></label>
  <label><?= e(t('mot_de_passe')) ?><input name="mdp" type="password" autocomplete="current-password" required></label>
  <button><?= e(t('se_connecter')) ?></button>
  <p class="discret"><?= e(t('code_vide_editeur')) ?></p>
</form>
<p><a href="https://jawladev.com/#sila/essai"><?= e(t('essayer')) ?></a></p>
</div>
