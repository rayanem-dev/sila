<?php
require_once __DIR__ . '/../src/stock.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {   // casse ou perte
    $n = decimal_in(post('quantite'), 3); $art = (int)post('article');
    if ($n === null || mil($n) <= 0 || post('motif') === '') flash('champs_invalides', 'err');
    else {
        $r = en_exclusivite(function () use ($art, $n, $moi) {
            $s = etat_stock();
            if (!isset($s[$art]) || mil($n) > mil($s[$art]['physique'])) return 'stock_insuffisant';
            mouvement($art, "-$n", 'casse', $moi['id'], null, post('motif'));
            return 'enregistre';
        });
        flash($r, $r === 'enregistre' ? 'ok' : 'err');
    }
    redirect(url('stock'));
}
$stock = etat_stock();
$mvts = rows('SELECT m.*, a.designation FROM ' . tb('mouvements_stock') . ' m JOIN ' . tb('articles') . ' a ON a.id=m.article_id ORDER BY m.id DESC LIMIT 50');
?>
<h1><?= e(t('stock')) ?></h1>
<div class="bloc"><?php if (!$stock): ?><p><?= e(t('aucun')) ?></p><?php endif; foreach ($stock as $a): ?>
  <div class="ligne"><div><?= e($a['designation']) ?><small><?= e($a['reference']) ?> · <?= e($a['unite']) ?></small></div>
  <div><?= e(t('en_stock')) ?> <strong dir="ltr"><?= e(qte($a['physique'])) ?></strong> · <?= e(t('reserve')) ?> <span dir="ltr"><?= e(qte($a['reserve'])) ?></span> · <?= e(t('disponible')) ?> <strong dir="ltr"<?= mil($a['disponible']) < 0 ? ' class="manque"' : '' ?>><?= e(qte($a['disponible'])) ?></strong></div></div>
<?php endforeach ?></div>
<?php if ($stock): ?>
<form method="post" class="bloc grille"><?= csrf_field() ?>
  <label><?= e(t('designation')) ?><select name="article"><?php foreach ($stock as $id => $a): ?><option value="<?= $id ?>"><?= e($a['designation']) ?></option><?php endforeach ?></select></label>
  <label><?= e(t('quantite')) ?><input name="quantite" inputmode="decimal" required></label>
  <label><?= e(t('motif')) ?><input name="motif" maxlength="200" required></label>
  <button class="sec"><?= e(t('declarer_casse')) ?></button>
</form>
<?php endif ?>
<h2><?= e(t('mouvements')) ?></h2>
<div class="bloc"><?php if (!$mvts): ?><p><?= e(t('aucun')) ?></p><?php endif; foreach ($mvts as $m): ?>
  <div class="ligne"><div><?= e($m['designation']) ?><small><?= e(t('mv_' . $m['type'])) ?> · <span dir="ltr"><?= e(substr($m['le'], 0, 16)) ?></span><?= $m['motif'] !== '' ? ' · ' . e($m['motif']) : '' ?></small></div><strong dir="ltr"><?= ((float)$m['quantite'] > 0 ? '+' : '') . e(qte($m['quantite'])) ?></strong></div>
<?php endforeach ?></div>
