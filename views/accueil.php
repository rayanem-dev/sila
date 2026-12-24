<?php
$filtre = ''; $p = [];
if ($moi['role'] === 'detaillant') { $filtre = ' AND c.detaillant_id=?'; $p = [$moi['id']]; }
if ($moi['role'] === 'commercial') { $filtre = ' AND d.commercial_id=?'; $p = [$moi['id']]; }
$n = fn(string $st) => (int)val('SELECT COUNT(*) FROM ' . tb('commandes') . ' c JOIN ' . tb('detaillants') . " d ON d.id=c.detaillant_id WHERE c.statut=?$filtre", array_merge([$st], $p));
?>
<h1><?= e(t('accueil')) ?></h1>
<div class="cartes">
  <a class="carte" href="<?= e(url('commandes', ['st' => 'envoyee'])) ?>"><b><?= $n('envoyee') ?></b><?= e(t('a_valider')) ?></a>
  <a class="carte" href="<?= e(url('commandes', ['st' => 'validee'])) ?>"><b><?= $n('validee') ?></b><?= e(t('validees')) ?></a>
</div>
<?php if (in_array('nouvelle', PAGES[$moi['role']], true)): ?><p><a class="btn" href="<?= e(url('nouvelle')) ?>"><?= e(t('nouvelle')) ?></a></p><?php endif ?>
