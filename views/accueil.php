<?php
$filtre = ''; $p = [];
if ($moi['role'] === 'detaillant') { $filtre = ' AND c.detaillant_id=?'; $p = [$moi['id']]; }
if ($moi['role'] === 'commercial') { $filtre = ' AND d.commercial_id=?'; $p = [$moi['id']]; }
$n = fn(string $st) => (int)val('SELECT COUNT(*) FROM ' . tb('commandes') . ' c JOIN ' . tb('detaillants') . " d ON d.id=c.detaillant_id WHERE c.statut=?$filtre", array_merge([$st], $p));
?>
<h1><?= e(t('accueil')) ?></h1>
<div class="cartes">
<?php if (in_array('preparations', PAGES[$moi['role']], true)): ?>
  <a class="carte" href="<?= e(url('preparations')) ?>"><b><?= $n('validee') + $n('en_preparation') ?></b><?= e(t('a_preparer')) ?></a>
  <a class="carte" href="<?= e(url('preparations')) ?>"><b><?= $n('prete') ?></b><?= e(t('a_expedier')) ?></a>
  <a class="carte" href="<?= e(url('preparations')) ?>"><b><?= $n('expediee') ?></b><?= e(t('en_route')) ?></a>
<?php endif; if ($moi['role'] !== 'preparateur'): ?>
  <a class="carte" href="<?= e(url('commandes', ['st' => 'envoyee'])) ?>"><b><?= $n('envoyee') ?></b><?= e(t('a_valider')) ?></a>
  <a class="carte" href="<?= e(url('commandes', ['st' => 'validee'])) ?>"><b><?= $n('validee') ?></b><?= e(t('validees')) ?></a>
<?php endif; if (in_array('echeancier', PAGES[$moi['role']], true)):
    require_once __DIR__ . '/../src/credit.php';
    $retards = 0;
    foreach (rows('SELECT id FROM ' . tb('detaillants') . ($moi['role'] === 'commercial' ? ' WHERE commercial_id=?' : ''), $moi['role'] === 'commercial' ? [$moi['id']] : []) as $d) if (echu((int)$d['id']) > 0) $retards++; ?>
  <a class="carte" href="<?= e(url('echeancier')) ?>"><b><?= $retards ?></b><?= e(t('clients_en_retard')) ?></a>
<?php endif ?>
</div>
<?php if (in_array('nouvelle', PAGES[$moi['role']], true)): ?><p><a class="btn" href="<?= e(url('nouvelle')) ?>"><?= e(t('nouvelle')) ?></a></p><?php endif ?>
