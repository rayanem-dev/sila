<?php
require_once __DIR__ . '/../src/stock.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $comptes = quantites_saisies((array)($_POST['q'] ?? []), true);
    if ($comptes === null) flash('champs_invalides', 'err');
    elseif (!$comptes) flash('commande_vide', 'err');
    else {
        // L'écart est calculé au moment de l'enregistrement : un article non compté ne bouge pas.
        en_exclusivite(function () use ($comptes, $moi) {
            $s = etat_stock();
            foreach ($comptes as $art => $n) if (isset($s[$art])) {
                $ecart = mil($n) - mil($s[$art]['physique']);
                if ($ecart !== 0) mouvement($art, number_format($ecart / 1000, 3, '.', ''), 'inventaire', $moi['id']);
            }
        });
        flash('enregistre');
    }
    redirect(url('stock'));
}
?>
<h1><?= e(t('inventaire')) ?></h1>
<p class="discret"><?= e(t('inventaire_aide')) ?></p>
<form method="post" class="bloc"><?= csrf_field() ?>
  <?php $s = etat_stock(); if (!$s): ?><p><?= e(t('aucun')) ?></p><?php endif; foreach ($s as $id => $a): ?>
  <div class="ligne"><div><?= e($a['designation']) ?><small><?= e($a['unite']) ?> · <?= e(t('theorique')) ?> : <span dir="ltr"><?= e(qte($a['physique'])) ?></span></small></div><label><?= e(t('qte_comptee')) ?><input name="q[<?= $id ?>]" inputmode="decimal"></label></div>
  <?php endforeach ?>
  <p><button><?= e(t('enregistrer')) ?></button></p>
</form>
