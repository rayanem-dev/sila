<?php
$liste = rows('SELECT c.id, c.statut, c.date_souhaitee, d.nom FROM ' . tb('commandes') . ' c JOIN ' . tb('detaillants') . " d ON d.id=c.detaillant_id WHERE c.statut IN ('validee','en_preparation','prete','expediee') ORDER BY c.date_souhaitee IS NULL, c.date_souhaitee, c.id");
?>
<h1><?= e(t('preparations')) ?></h1>
<div class="bloc"><?php if (!$liste): ?><p><?= e(t('aucun')) ?></p><?php endif; foreach ($liste as $c): ?>
  <div class="ligne"><div><span dir="ltr">CMD-<?= sprintf('%04d', $c['id']) ?></span> · <?= e($c['nom']) ?><small><?= e(t('st_' . $c['statut'])) ?><?php if ($c['date_souhaitee']): ?> · <span dir="ltr"><?= e($c['date_souhaitee']) ?></span><?php endif ?></small></div>
  <a class="btn sec" href="<?= e(url($c['statut'] === 'expediee' ? 'bon' : 'preparation', ['id' => $c['id']])) ?>"><?= e(t($c['statut'] === 'expediee' ? 'bon_livraison' : 'preparer')) ?></a></div>
<?php endforeach ?></div>
