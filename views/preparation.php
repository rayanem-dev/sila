<?php
require_once __DIR__ . '/../src/livraison.php';
$c = row('SELECT c.id, c.statut, c.note, d.nom FROM ' . tb('commandes') . ' c JOIN ' . tb('detaillants') . ' d ON d.id=c.detaillant_id WHERE c.id=?', [(int)get('id')]);
if (!$c || !in_array($c['statut'], ['validee', 'en_preparation', 'prete'], true)) redirect(url('preparations'));
$ici = url('preparation', ['id' => $c['id']]);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $r = post('action') === 'expedier' ? expedier((int)$c['id'], $moi['id']) : preparer((int)$c['id'], (array)($_POST['q'] ?? []), $moi['id']);
    flash($r, $r === 'enregistre' ? 'ok' : 'err');
    redirect(post('action') === 'expedier' && $r === 'enregistre' ? url('bon', ['id' => $c['id']]) : $ici);
}
$bl = bl_de((int)$c['id']); $prep = [];
if ($bl) foreach (rows('SELECT * FROM ' . tb('bl_lignes') . ' WHERE bl_id=?', [$bl['id']]) as $l) $prep[$l['commande_ligne_id']] = qte($l['quantite']);
$stock = etat_stock();
?>
<h1><?= e(t('preparer')) ?> <span dir="ltr">CMD-<?= sprintf('%04d', $c['id']) ?></span></h1>
<p><?= e($c['nom']) ?> · <?= e(t('st_' . $c['statut'])) ?><?= $c['note'] !== '' ? ' · ' . e($c['note']) : '' ?></p>
<form method="post" class="bloc"><?= csrf_field() ?>
<?php foreach (lignes_commande((int)$c['id']) as $l): ?>
  <div class="ligne"><div><?= e($l['designation']) ?><small><?= e(t('demande')) ?> : <?= e(qte($l['quantite'])) ?> <?= e($l['unite']) ?> · <?= e(t('en_stock')) ?> : <span dir="ltr"><?= e(qte($stock[(int)$l['article_id']]['physique'])) ?></span></small></div>
  <label><?= e(t('prepare')) ?><input name="q[<?= (int)$l['id'] ?>]" inputmode="decimal" value="<?= e($prep[$l['id']] ?? '') ?>"></label></div>
<?php endforeach ?>
  <p><button name="action" value="preparer"><?= e(t('enregistrer')) ?></button></p>
</form>
<?php if ($c['statut'] === 'prete'): ?>
<form method="post" class="bloc"><?= csrf_field() ?><button name="action" value="expedier"><?= e(t('expedier')) ?></button></form>
<?php endif ?>
