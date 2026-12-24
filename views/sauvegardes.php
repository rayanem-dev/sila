<?php
// Le client voit, crée, télécharge et restaure les sauvegardes de SON espace seulement. Aucun effacement.
brancher_sauvegardes();
$espace = strtoupper($moi['code']);
if ($moi['demo']) { echo '<h1>' . e(t('sauvegardes')) . '</h1><p class="flash err">' . e(t('demo_bloque')) . '</p>'; return; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (post('action') === 'creer') { Sauvegardes::creer($espace, 'manuelle', $moi['nom']); flash('enregistre'); }
        elseif (post('action') === 'telecharger') {
            $f = Sauvegardes::fichier(post('id'), $espace);
            while (ob_get_level()) ob_end_clean();
            header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="' . $f['nom'] . '"');
            echo base64_decode($f['base64']); exit;
        } elseif (post('action') === 'restaurer') {
            if (Sauvegardes::trouver(post('id'))['espace'] !== $espace) throw new SauvegardesErreur('refus');
            Sauvegardes::restaurer(post('id'), $espace, post('confirme'), $moi['nom']); flash('restauree');
        }
    } catch (SauvegardesErreur $e) { error_log('Sauvegarde : ' . $e->getMessage()); flash($e->errCode === 'CONFIRMATION' ? 'confirmation_fausse' : 'sauvegarde_echec', 'err'); }
    redirect(url('sauvegardes'));
}
$liste = Sauvegardes::lister($espace);
?>
<h1><?= e(t('sauvegardes')) ?></h1>
<form method="post" class="bloc"><?= csrf_field() ?><button name="action" value="creer"><?= e(t('sauvegarder')) ?></button></form>
<div class="bloc"><?php if (!$liste): ?><p><?= e(t('aucun')) ?></p><?php endif; foreach ($liste as $m): ?>
  <div class="ligne"><div><span dir="ltr"><?= e(date('Y-m-d H:i', strtotime($m['date']))) ?></span><small><?= e(t('sv_' . $m['type'])) ?> · <span dir="ltr"><?= (int)ceil($m['taille'] / 1024) ?> Ko</span></small></div>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($m['id']) ?>"><button class="sec" name="action" value="telecharger"><?= e(t('telecharger')) ?></button></form></div>
<?php endforeach ?></div>
<?php if ($liste): ?>
<form method="post" class="bloc grille"><?= csrf_field() ?><input type="hidden" name="action" value="restaurer">
  <label><?= e(t('sauvegarde_choisie')) ?><select name="id"><?php foreach ($liste as $m): ?><option value="<?= e($m['id']) ?>"><?= e(date('Y-m-d H:i', strtotime($m['date']))) ?></option><?php endforeach ?></select></label>
  <label><?= e(t('retaper_code')) ?> <strong dir="ltr"><?= e($moi['code']) ?></strong><input name="confirme" required autocomplete="off"></label>
  <button class="sec"><?= e(t('restaurer')) ?></button>
</form>
<?php endif ?>
