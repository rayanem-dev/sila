<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $r = decimal_in(post('remise_max'));
    if ($r === null || (float)$r > 100) flash('champs_invalides', 'err');
    else { q('UPDATE societes SET remise_max=? WHERE id=?', [$r, (int)$_SESSION['societe']]); flash('enregistre'); }
    redirect(url('reglages'));
}
?>
<h1><?= e(t('reglages')) ?></h1>
<form method="post" class="bloc seul"><?= csrf_field() ?>
  <p class="discret"><?= e(t('code_societe')) ?> : <strong dir="ltr"><?= e($moi['code']) ?></strong></p>
  <label><?= e(t('remise_max')) ?><input name="remise_max" inputmode="decimal" value="<?= e(qte($moi['remise_max'])) ?>" required></label>
  <button><?= e(t('enregistrer')) ?></button>
</form>
