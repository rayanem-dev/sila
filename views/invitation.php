<?php
$jeton = get('j');
$i = preg_match('/^[a-f0-9]{48}$/', $jeton) ? row('SELECT i.*, s.nom, s.code FROM invitations i JOIN societes s ON s.id=i.societe_id WHERE i.jeton_hash=? AND i.expire_le > NOW() AND s.active=1', [hash('sha256', $jeton)]) : null;
if ($i && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (mb_strlen(post('mdp')) < 8) { flash('mdp_court', 'err'); redirect(url('invitation', ['j' => $jeton])); }
    q('UPDATE ' . tb('utilisateurs', (int)$i['societe_id']) . ' SET mot_de_passe=? WHERE id=?', [password_hash(post('mdp'), PASSWORD_DEFAULT), $i['utilisateur_id']]);
    q('DELETE FROM invitations WHERE jeton_hash=?', [$i['jeton_hash']]);
    flash('enregistre'); redirect(url('login'));
}
?>
<div class="seul">
<h1><?= e(t('choisir_mdp')) ?></h1>
<?php if (!$i): ?><p class="flash err"><?= e(t('lien_invalide')) ?></p>
<?php else: ?>
<p><?= e($i['nom']) ?> · <?= e(t('code_societe')) ?> <strong dir="ltr"><?= e($i['code']) ?></strong> · <?= e(t('identifiant')) ?> <strong dir="ltr">gerant</strong></p>
<form method="post" class="bloc"><?= csrf_field() ?>
  <label><?= e(t('mot_de_passe')) ?><input name="mdp" type="password" required minlength="8" autocomplete="new-password"></label>
  <button><?= e(t('enregistrer')) ?></button>
</form>
<?php endif ?>
</div>
