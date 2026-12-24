<?php
require_once __DIR__ . '/../src/credit.php';
if ($moi['role'] === 'detaillant') redirect(url('compte'));
$liste = $moi['role'] === 'commercial' ? rows('SELECT id, nom FROM ' . tb('detaillants') . ' WHERE commercial_id=? ORDER BY nom', [$moi['id']]) : rows('SELECT id, nom FROM ' . tb('detaillants') . ' ORDER BY nom');
?>
<h1><?= e(t('comptes')) ?></h1>
<div class="bloc"><?php if (!$liste): ?><p><?= e(t('aucun')) ?></p><?php endif; foreach ($liste as $d): $solde = encours((int)$d['id']); $retard = echu((int)$d['id']); ?>
  <div class="ligne"><div><a href="<?= e(url('compte', ['id' => $d['id']])) ?>"><?= e($d['nom']) ?></a><?php if ($retard > 0): ?><small class="manque"><?= e(t('en_retard')) ?> : <?= e(montant(decimal2($retard))) ?></small><?php endif ?></div>
  <strong><?= e(montant(decimal2($solde))) ?></strong></div>
<?php endforeach ?></div>
